<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MeetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['voice', 'video'])],
            // Sent by the browser with its time zone, so it means the same moment everywhere
            'scheduled_at' => ['required', 'date', 'after:-5 minutes', 'before:+1 year'],
            'duration_minutes' => ['required', 'integer', 'between:15,240'],
            'participants' => ['required', 'array', 'min:1', 'max:'.(config('calls.max_meeting_participants') - 1)],
            'participants.*' => ['integer', 'distinct', Rule::notIn([$this->user()->id]), Rule::exists('users', 'id')->where('status', 1)],
        ];
    }

    public function messages(): array
    {
        return [
            'scheduled_at.required' => 'Choose the date and time.',
            'scheduled_at.after' => 'Choose a time in the future.',
            'participants.required' => 'Choose at least one person.',
            'participants.max' => 'A meeting can have up to '.config('calls.max_meeting_participants').' people, including you.',
        ];
    }
}
