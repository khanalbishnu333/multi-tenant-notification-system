<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Notification;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use App\Jobs\ProcessNotificationJob;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Str;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Cache::flush();
        Queue::fake();
    }

    /**
     * Test sending to a single recipient by UUID.
     */
    public function test_it_can_create_notification_for_single_recipient()
    {
        $tenant = Tenant::create(['name' => 'Test Tenant']);
        $sender = User::factory()->create(['tenant_id' => $tenant->id]);
        $recipient = User::factory()->create(['tenant_id' => $tenant->id]);

        Sanctum::actingAs($sender);

        $response = $this->postJson('/api/notifications', [
            'recipient_ids' => [$recipient->uuid],
            'content' => 'Hello single recipient',
            'channel' => 'email'
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('notifications', [
            'sender_id' => $sender->id,
            'is_public' => false,
            'content'   => 'Hello single recipient',
        ]);

        // Check pivot table
        $notification = Notification::latest()->first();
        $this->assertDatabaseHas('notification_recipients', [
            'notification_id' => $notification->id,
            'user_id' => $recipient->id
        ]);

        Queue::assertPushed(ProcessNotificationJob::class);
    }

    /**
     * Test tenant-wide broadcast.
     */
    public function test_it_can_broadcast_to_all_users()
    {
        $tenant = Tenant::create(['name' => 'Broadcast Tenant']);
        $admin = User::factory()->create(['tenant_id' => $tenant->id]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/notifications', [
            'is_public' => true,
            'content'   => 'Broadcast Message',
            'channel'   => 'push'
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('notifications', [
            'tenant_id' => $tenant->id,
            'is_public' => true,
            'content'   => 'Broadcast Message'
        ]);

        Queue::assertPushed(ProcessNotificationJob::class, 1);
    }

    /**
     * Test sending to multiple specific UUIDs.
     */
    public function test_it_can_create_notification_for_multiple_recipients()
    {
        $tenant = Tenant::create(['name' => 'Multi Tenant']);
        $sender = User::factory()->create(['tenant_id' => $tenant->id]);
        $recipients = User::factory()->count(3)->create(['tenant_id' => $tenant->id]);

        Sanctum::actingAs($sender);

        $response = $this->postJson('/api/notifications', [
            'recipient_ids' => $recipients->pluck('uuid')->toArray(),
            'content'       => 'Hello multiple recipients',
            'channel'       => 'push'
        ]);

        $response->assertStatus(201);

        $notification = Notification::latest()->first();
        $this->assertEquals(3, $notification->recipientUsers()->count());
    }

    /**
     * Test the recipients list API.
     */
    public function test_it_can_fetch_recipients_list_with_status()
    {
        $tenant = Tenant::create(['name' => 'Test Tenant']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $recipient = User::factory()->create(['tenant_id' => $tenant->id]);

        $notification = Notification::create([
            'uuid'      => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'sender_id' => $user->id,
            'content'   => 'Test list',
            'channel'   => 'email',
            'status'    => \App\Enums\NotificationStatus::PENDING
        ]);

        $notification->recipientUsers()->attach($recipient->id, ['status' => 'sent']);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/notifications/{$notification->uuid}/recipients");

        $response->assertStatus(200)
            ->assertJsonPath('data.0.id', (string) $recipient->uuid)
            ->assertJsonPath('data.0.status', 'sent');
    }

    /**
     * Verify Rate Limiting.
     */
    public function test_it_enforces_rate_limit()
    {
        $this->freezeTime();
        $tenant = Tenant::create(['name' => 'Test Tenant']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        Sanctum::actingAs($user);

        // Ensure we starting clean
        \Illuminate\Support\Facades\RateLimiter::clear("notif_limit:{$tenant->id}:user:{$user->id}");

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/notifications', [
                'is_public' => true,
                'content'   => "Message $i",
                'channel'   => 'email'
            ])->assertStatus(201);
        }

        $response = $this->postJson('/api/notifications', [
            'is_public' => true,
            'content'   => 'Exceed limit',
            'channel'   => 'email'
        ]);

        $response->assertStatus(429);
    }

    /**
     * Verify Tenant Isolation in Global Summary.
     */
    public function test_it_can_get_summary_with_tenant_isolation()
    {
        $tenantA = Tenant::create(['name' => 'Tenant A']);
        $tenantB = Tenant::create(['name' => 'Tenant B']);

        $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
        $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

        Notification::create([
            'tenant_id' => $tenantA->id,
            'sender_id' => $userA->id,
            'content'   => 'A1',
            'status'    => \App\Enums\NotificationStatus::SENT,
            'channel'   => \App\Enums\NotificationType::EMAIL
        ]);
        Notification::create([
            'tenant_id' => $tenantB->id,
            'sender_id' => $userB->id,
            'content'   => 'B1',
            'status'    => \App\Enums\NotificationStatus::SENT,
            'channel'   => \App\Enums\NotificationType::EMAIL
        ]);

        Sanctum::actingAs($userA);
        $response = $this->getJson('/api/notifications/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.sent', 1);

        Sanctum::actingAs($userB);
        $response = $this->getJson('/api/notifications/summary');
        $response->assertStatus(200)
            ->assertJsonPath('data.sent', 1);
    }
}
