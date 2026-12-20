<?php

namespace App\Http\Requests\Forum;

abstract class CommentRequest extends ForumFormRequest
{
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'min:3', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required' => 'Comment cannot be empty.',
            'comment.min' => 'Comment must be at least 3 characters.',
            'comment.max' => 'Comment must not exceed 5000 characters.',
        ];
    }
}
