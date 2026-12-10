<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;

class GradeSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('grade', $this->route('submission'));
    }

    public function rules(): array
    {
        $assignment = $this->route('assignment');
        $maxScore = $assignment ? $assignment->max_score : 100;

        return [
            'score' => ['required', 'integer', 'min:0', "max:{$maxScore}"],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
