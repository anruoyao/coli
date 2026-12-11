<?php

namespace App\Traits\Http\Controllers\Api\User\Timeline;

use App\Rules\X\XRule;
use App\Enums\Post\PostType;
use App\Models\Post;
use Illuminate\Support\Facades\Validator;

trait ValidatesPostData
{
    private function validatePostData(Post $post, array $data) {
        $validator = Validator::make($data, [
            'content' => [
                XRule::requiredOrNullable(($post->type->isTextified() || $post->type->isPoll())),
                XRule::join('max', config('post.validation.content.max')),
                XRule::join('min', config('post.validation.content.min'))
            ]
        ], messages: [
            'content.required' => match ($post->type) {
                PostType::TEXT => __('post.validation.add_post_text'),
                PostType::POLL => __('post.validation.add_poll_text'),
                default => null
            }
        ]);

        if ($validator->fails()) {
            $this->throwValidationError($validator);
        }
    }
}
