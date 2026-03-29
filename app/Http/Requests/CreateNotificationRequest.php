<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_public'     => 'nullable|boolean',
            'recipient_id'  => 'nullable|required_without_all:is_public,recipient_ids',
            'recipient_ids' => 'nullable|array',
            'recipient_ids.*' => 'exists:users,uuid',
            'content'       => 'required_without:message|string|max:5000',
            'message'       => 'nullable|string|max:5000',
            'channel'       => 'required_without:type|string|in:email,sms,push',
            'type'          => 'nullable|string|in:email,sms,push,system',
            'metadata'      => 'nullable|array',
            'scheduled_at'  => 'nullable|date|after:now'
        ];
    }
}
