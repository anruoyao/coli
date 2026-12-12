<?php

namespace App\Http\Requests\User\Timeline;

use App\Database\Configs\Table;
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
            'collections' => ['sometimes', 'array', 'list', 'max:10'],
            'collections.*' => ['bail', 'required', 'integer', Rule::exists(Table::COLLECTIONS, 'id')
                ->where('user_id', $this->user()->id)->withoutTrashed()],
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
