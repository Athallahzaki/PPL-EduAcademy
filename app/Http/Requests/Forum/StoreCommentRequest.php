<?php

namespace App\Http\Requests\Forum;

use App\Models\Comment;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class StoreCommentRequest extends CommentRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->whereNull('deleted_at')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $parentId = $this->input('parent_id');
            if ($parentId) {
                $thread = $this->route('thread');
                $parentComment = Comment::find($parentId);

                if ($parentComment && $thread && $parentComment->thread_id !== $thread->id) {
                    $validator->errors()->add('parent_id', 'The replied comment must belong to the same discussion topic.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'parent_id.exists' => 'The comment you are replying to could not be found.',
        ];
    }
}
