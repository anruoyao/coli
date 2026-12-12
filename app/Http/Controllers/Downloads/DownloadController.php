<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Downloads;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

use App\Models\Media;
use App\Models\Post;
use App\Enums\Post\PostStatus;
use App\Http\Middleware\EnsureAgeVerified;

class DownloadController extends Controller
{
    public function downloadDocument(Request $request)
    {
        $postMedia = Media::with('post')->where('mediaable_type', (new Post())->getMorphClass())
            ->findOrFail($request->route('mediaId'));
        $post = $postMedia->post;
        abort_unless($postMedia->type->isDocument() && ($post?->status === PostStatus::ACTIVE
            || ($post?->status === PostStatus::DRAFT && $post->user_id === $request->user()?->id)), 404);
        if ($gate = EnsureAgeVerified::requireForPost($request, $post)) {
            return $gate;
        }
        $filePath = $postMedia->source_path;
        $disk = $postMedia->disk;

        if (! Storage::disk($disk)->exists($filePath)) {
            abort(404);
        }

        $metadata = $postMedia->metadata;
        $metadata['downloads'] = ($metadata['downloads'] ?? 0) + 1;

        $fileName = $metadata['file_name'] ?? basename($filePath);

        $postMedia->update([
            'metadata' => $metadata
        ]);

        return Storage::disk($disk)->download($filePath, $fileName);
    }
}
