<?php

use App\Models\Post;
use App\Services\Tag\TagService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Post::whereIn('status', ['active', 'processing_video'])->excludeAds()
            ->where(fn ($posts) => $posts->whereLike('content', '%#%')->orWhereLike('content', '%＃%'))
            ->chunkById(100, function ($posts) {
                foreach ($posts as $post) {
                    app(TagService::class)->syncPost($post, enforceLimit: false);
                }
            });
    }

    public function down(): void
    {
        throw new LogicException('The post tag backfill migration is forward-only.');
    }
};
