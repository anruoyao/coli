<?php

namespace App\Http\Resources\Search;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SearchResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->resource['type'],
            'id' => $this->resource['id'],
            'title' => $this->resource['title'],
            'summary' => $this->resource['summary'],
            'snippet' => $this->resource['snippet'],
            'url' => $this->resource['url'],
            'score' => round($this->resource['score'], 6),
            'engagement' => $this->resource['engagement'],
            'created_at' => $this->resource['created_at']?->toIso8601String(),
            ...$this->resource['extra'],
        ];
    }
}
