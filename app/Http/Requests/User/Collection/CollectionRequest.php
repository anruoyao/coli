<?php

namespace App\Http\Requests\User\Collection;

use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

abstract class CollectionRequest extends FormRequest
{
    use SupportsApiResponses;

    protected function failedValidation(Validator $validator): void
    {
        $this->throwValidationError($validator);
    }
}
