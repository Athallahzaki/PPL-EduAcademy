<?php

namespace App\Http\Requests\Instructor;

use App\Enums\SubmissionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('course'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'instructions' => ['required', 'string', 'min:10', 'max:5000'],
            'submission_type' => ['required', Rule::enum(SubmissionType::class)],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $assignment = $this->route('assignment');

            if ($assignment && $assignment->hasSubmissions()) {
                // Submission type cannot be changed once submissions exist (A-10)
                if ($this->input('submission_type') !== $assignment->submission_type->value) {
                    $validator->errors()->add(
                        'submission_type',
                        'Submission type cannot be changed because students have already submitted work.'
                    );
                }

                // Max score cannot be lower than highest awarded score (A-10)
                $highestAwarded = $assignment->submissions()->max('score');
                if ($highestAwarded !== null && (int) $this->input('max_score') < $highestAwarded) {
                    $validator->errors()->add(
                        'max_score',
                        "The maximum score cannot be set lower than {$highestAwarded}, which is the highest score already awarded."
                    );
                }
            }
        });
    }
}
