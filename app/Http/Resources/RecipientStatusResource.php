<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class RecipientStatusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->uuid, // User UUID
            'name'         => $this->name,
            'email'        => $this->email,
            'status'       => $this->pivot?->status ?? 'pending',
            'attempts'     => (int) ($this->pivot?->attempts ?? 0),
            'processed_at' => Carbon::parse($this->pivot?->processed_at)->diffForHumans(),
            'error'        => $this->pivot?->error,
        ];
    }
}
