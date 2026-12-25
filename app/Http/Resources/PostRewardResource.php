<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostRewardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => $this->post?->title ?? '作品奖励',
            'amount_minor' => (int) $this->amount_minor,
            'currency' => 'CNY',
            'reason' => $this->reason,
            'status' => $this->status,
            'post' => $this->post ? ['title' => $this->post->title, 'url' => $this->post->url] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
