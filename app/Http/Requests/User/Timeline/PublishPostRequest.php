<?php

namespace App\Http\Requests\User\Timeline;

use App\Enums\Post\ContentRating;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublishPostRequest extends FormRequest
{
    use SupportsApiResponses;

    public function rules(): array
    {
        return [
            'content_rating' => ['sometimes', 'string', Rule::in(array_column(ContentRating::cases(), 'value'))],
            'ai_generated' => ['sometimes', 'boolean'],
            'marks' => ['sometimes', 'array'],
            'marks.is_sensitive' => ['sometimes', 'boolean'],
            'marks.is_ai_generated' => ['sometimes', 'boolean'],
            'marks.content_rating' => ['sometimes', 'string', Rule::in(array_column(ContentRating::cases(), 'value'))],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->throwValidationError($validator);
    }
}
