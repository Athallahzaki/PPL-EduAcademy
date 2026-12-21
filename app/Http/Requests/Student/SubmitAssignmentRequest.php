<?php

namespace App\Http\Requests\Student;

use App\Enums\SubmissionType;
use Illuminate\Foundation\Http\FormRequest;

class SubmitAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submit', $this->route('assignment'));
    }

    public function rules(): array
    {
        return [
            'file' => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png',
                'extensions:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png',
                'max:5120',
            ],
            'answer_text' => [
                'nullable',
                'string',
                'max:20000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'The file could not be uploaded. Make sure it is smaller than 5 MB.',
            'file.mimes' => 'The file must be a file of type: pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip, jpg, jpeg, png.',
            'file.extensions' => 'The file must be a file of type: pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip, jpg, jpeg, png.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $assignment = $this->route('assignment');
            if (!$assignment) {
                return;
            }

            $submission = $assignment->submissions()->where('student_id', $this->user()->id)->first();
            $hasExistingFile = $submission && $submission->hasFile();
            $hasNewFile = $this->hasFile('file');
            $hasAnswerText = filled($this->input('answer_text'));

            if ($assignment->submission_type === SubmissionType::File) {
                if (!$hasNewFile && !$hasExistingFile) {
                    $validator->errors()->add('file', 'A file upload is required for this assignment.');
                }
            } elseif ($assignment->submission_type === SubmissionType::Text) {
                if (!$hasAnswerText) {
                    $validator->errors()->add('answer_text', 'A written text answer is required for this assignment.');
                }
                
                if ($hasNewFile) {
                    $validator->errors()->add('file', 'This assignment accepts text answers only.');
                }
            } elseif ($assignment->submission_type === SubmissionType::Both) {
                if (!$hasNewFile && !$hasExistingFile && !$hasAnswerText) {
                    $validator->errors()->add('file', 'Please provide either a file upload or a written text answer.');
                }
            }
        });
    }
}
