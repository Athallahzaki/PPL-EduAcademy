<?php

namespace App\Http\Requests\Forum;

use Illuminate\Foundation\Http\FormRequest;

abstract class ForumFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true;
    }
}
