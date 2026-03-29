<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Http\Requests\CreateNotificationRequest;
use App\DTOs\NotificationDTO;
use App\Models\User;
use App\Models\Notification;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\NotificationEventResource;
use App\Http\Resources\RecipientStatusResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(
        protected \App\Services\NotificationService $notificationService,
        protected \App\Repositories\Contracts\NotificationRepositoryInterface $repository,
    ) {}

    public function store(CreateNotificationRequest $request)
    {
        $admin = $request->user();

        $data = $request->validated();
        $tenantId = $admin->tenant_id;

        if (isset($data['is_public']) && $data['is_public'] == true) {
            $data['recipient_ids'] = [];
        } elseif (isset($data['recipient_ids']) && is_array($data['recipient_ids'])) {
            $userIds = User::whereIn('uuid', $data['recipient_ids'])
                ->where('tenant_id', $tenantId)
                ->pluck('id')
                ->toArray();

            $data['recipient_ids'] = $userIds;
        }


        $dto = NotificationDTO::fromRequest(array_merge($data, [
            'sender_id' => $admin->id
        ]));

        $notification = $this->notificationService->create($dto, $tenantId);

        return response()->json([
            'status'  => 'success',
            'message' => "Notification queued successfully",
            'data'    => [
                'notification' => NotificationResource::make($notification),
            ]
        ], 201);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = $this->notificationService->getRecent($user->tenant_id, $request->all());

        return response()->json([
            'status' => 'success',
            'data'   => NotificationResource::collection($notifications)->response()->getData(true)
        ]);
    }

    public function summary(Request $request)
    {
        $user = $request->user();

        $summary = $this->notificationService->getSummary($user->tenant_id);

        return response()->json([
            'status' => 'success',
            'data'   => $summary
        ]);
    }


    public function timeline(string $id)
    {
        $user = Auth::user();

        // Verify the notification belongs to the tenant
        $notification = $this->notificationService->findById($id, $user->tenant_id);
        if (!$notification) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }
        $events = $this->notificationService->getTimeline($id);

        return response()->json([
            'status' => 'success',
            'data'   => NotificationEventResource::collection($events)
        ]);
    }

    public function recipients(string $id)
    {
        $user = Auth::user();
        $notification = $this->notificationService->findById($id, $user->tenant_id);

        return response()->json([
            'status' => 'success',
            'data'   => RecipientStatusResource::collection($notification->recipientUsers)
        ]);
    }
}
