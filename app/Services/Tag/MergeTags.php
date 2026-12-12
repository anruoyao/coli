<?php

namespace App\Services\Tag;

use App\Models\Post;
use App\Models\Tag;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MergeTags
{
    public function execute(int $sourceId, int $targetId): Tag
    {
        if ($sourceId === $targetId) {
            throw ValidationException::withMessages(['target_id' => [__('api/tag.merge_self')]]);
        }

        return DB::transaction(function () use ($sourceId, $targetId) {
            $postIds = DB::table('post_tag')->whereIn('tag_id', [$sourceId, $targetId])->pluck('post_id');
            Post::whereKey($postIds)->orderBy('id')->lockForUpdate()->get();
            $tags = Tag::whereKey([$sourceId, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $tags->get($sourceId);
            $target = $tags->get($targetId);
            abort_unless($source && $target, 404);

            foreach (['post_tag' => 'post_id', 'tag_follows' => 'user_id'] as $table => $key) {
                DB::table($table)->insertOrIgnoreUsing(
                    [$key, 'tag_id', 'created_at', 'updated_at'],
                    DB::table($table)->where('tag_id', $sourceId)
                        ->select($key)->selectRaw('? as tag_id', [$targetId])->addSelect('created_at', 'updated_at')
                );
                DB::table($table)->where('tag_id', $sourceId)->delete();
            }
            DB::table('tag_aliases')->where('tag_id', $sourceId)->update(['tag_id' => $targetId, 'updated_at' => now()]);
            DB::table('tag_aliases')->insert([
                'name' => $source->name, 'slug' => $source->slug, 'tag_id' => $targetId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $target->update([
                'posts_count' => DB::table('post_tag')->where('tag_id', $targetId)->lockForUpdate()->pluck('post_id')->count(),
                'followers_count' => DB::table('tag_follows')->where('tag_id', $targetId)->lockForUpdate()->pluck('user_id')->count(),
                'is_featured' => $source->is_featured || $target->is_featured,
            ]);
            AdminAudit::record('tags', 'merged', 'tag', $sourceId, [
                'source' => $source->only(['id', 'name', 'slug']),
                'target_id' => $targetId,
                'posts_count' => $target->posts_count,
                'followers_count' => $target->followers_count,
            ]);
            $source->delete();

            return $target;
        }, 3);
    }
}
