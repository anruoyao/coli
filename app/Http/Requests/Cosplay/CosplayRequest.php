<?php

namespace App\Http\Requests\Cosplay;

use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

abstract class CosplayRequest extends FormRequest
{
    use SupportsApiResponses;

    protected function failedValidation(Validator $validator): void
    {
        $this->throwValidationError($validator);
    }
}
