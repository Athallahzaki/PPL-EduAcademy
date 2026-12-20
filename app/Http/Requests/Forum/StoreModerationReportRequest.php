<?php

namespace App\Http\Requests\Forum;

class StoreModerationReportRequest extends ForumFormRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Please provide a reason for reporting this post.',
            'reason.min' => 'The report reason must be at least 5 characters.',
            'reason.max' => 'The report reason must not exceed 1000 characters.',
        ];
    }
}
