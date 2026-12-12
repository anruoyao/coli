<?php

namespace App\Http\Requests\User\Timeline;

use App\Database\Configs\Table;
use App\Enums\Cosplay\EntryStatus;
use App\Enums\User\UserStatus;
use App\Enums\Post\ContentRating;
use App\Http\Requests\Cosplay\CosplayRequest;
use Illuminate\Validation\Rule;

class PublishPostRequest extends CosplayRequest
{
    public function rules(): array
    {
        return [
            'content_rating' => ['sometimes', 'string', Rule::in(array_column(ContentRating::cases(), 'value'))],
            'ai_generated' => ['sometimes', 'boolean'],
            'marks' => ['sometimes', 'array'],
            'marks.is_sensitive' => ['sometimes', 'boolean'],
            'marks.is_ai_generated' => ['sometimes', 'boolean'],
            'marks.content_rating' => ['sometimes', 'string', Rule::in(array_column(ContentRating::cases(), 'value'))],
            'cosplay' => ['sometimes', 'nullable', 'array:character_id,series_id,costume_version,event_name,shooting_date,location,credits'],
            'cosplay.character_id' => ['nullable', 'integer', Rule::exists(Table::CHARACTERS, 'id')->where('status', EntryStatus::ACTIVE->value)->withoutTrashed()],
            'cosplay.series_id' => ['nullable', 'integer', Rule::exists(Table::SERIES, 'id')->where('status', EntryStatus::ACTIVE->value)->withoutTrashed()],
            'cosplay.costume_version' => ['nullable', 'string', 'max:255'],
            'cosplay.event_name' => ['nullable', 'string', 'max:255'],
            'cosplay.shooting_date' => ['nullable', 'date_format:Y-m-d'],
            'cosplay.location' => ['nullable', 'string', 'max:255'],
            'cosplay.credits' => ['nullable', 'array', 'list', 'max:50'],
            'cosplay.credits.*' => ['required', 'array:role,name,user_id'],
            'cosplay.credits.*.role' => ['required', 'string', 'max:64', Rule::exists(Table::CREDIT_ROLES, 'key')],
            'cosplay.credits.*.name' => ['required_without:cosplay.credits.*.user_id', 'nullable', 'string', 'max:255'],
            'cosplay.credits.*.user_id' => ['nullable', 'integer', Rule::exists(Table::USERS, 'id')->where('status', UserStatus::ACTIVE->value)],
        ];
    }
}
