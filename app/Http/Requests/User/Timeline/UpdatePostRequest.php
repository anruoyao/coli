<?php

namespace App\Http\Requests\User\Timeline;

use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    use SupportsApiResponses;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('post'));
    }

    public function rules(): array
    {
        return ['content' => ['sometimes', 'nullable', 'string']];
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->throwValidationError($validator);
    }
}
