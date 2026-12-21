<?php

namespace App\Http\Requests\Admin;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class EventFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $venueType = $this->input('venue_type', 'platform');

        if ($venueType === 'venue') {
            $this->merge([
                'venue_type' => 'venue',
                'meeting_url' => null,
            ]);
        } else {
            $this->merge([
                'venue_type' => 'platform',
                'location' => $this->filled('location') ? $this->input('location') : 'Online Platform',
            ]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $input = $this->input('start_time');

        $startUnchanged = $event && is_string($input) && strtotime($input) !== false
            && date('Y-m-d H:i', strtotime($input)) === $event->start_time->format('Y-m-d H:i');
        
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => [
                'required',
                'string',
                'max:65535',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $alnumCount = strlen(preg_replace('/[^A-Za-z0-9]/', '', (string) $value) ?? '');

                    if ($alnumCount < 20) {
                        $fail('The event description must contain at least 20 letters or numbers (excluding spaces).');
                    }
                },
            ],
            'speaker' => ['nullable', 'string', 'max:255'],
            'venue_type' => ['required', Rule::in(['venue', 'platform'])],
            'location' => [
                Rule::requiredIf(fn () => $this->input('venue_type') === 'venue'),
                'nullable',
                'string',
                'max:255',
            ],
            'meeting_url' => [
                Rule::requiredIf(fn () => $this->input('venue_type') === 'platform'),
                'nullable',
                'url:http,https',
                'max:500',
            ],
            'quota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'start_time' => array_filter([
                'required',
                'date',
                $startUnchanged ? null : 'after_or_equal:tomorrow',
            ]),
            'end_time' => ['required', 'date', 'after:start_time'],
            'status' => ['required', Rule::enum(EventStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'The event description is required and cannot be empty.',
            'description.min' => 'The event description must be at least 20 characters.',
            'location.required' => 'Please enter the venue name or address.',
            'meeting_url.required' => 'Please enter a valid meeting link for an online platform event.',
            'meeting_url.url' => 'The meeting link must be a valid URL starting with http:// or https://.',
            'start_time.after_or_equal' => 'The event start date must be after today (at least tomorrow).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'event title',
            'description' => 'event description',
            'speaker' => 'speaker name',
            'venue_type' => 'venue or platform type',
            'location' => 'venue name / address',
            'meeting_url' => 'meeting link',
            'quota' => 'participant quota',
            'start_time' => 'start date and time',
            'end_time' => 'end date and time',
            'status' => 'event status',
        ];
    }
}
