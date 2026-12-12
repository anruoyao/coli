<?php

namespace Tests\Feature\Notify;

use App\Enums\User\UserStatus;
use App\Models\PostDraft;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class OfflineDraftConflictTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false]);
    }

    public function test_older_offline_draft_does_not_overwrite_the_newer_server_version(): void
    {
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        Sanctum::actingAs($user);
        $newer = now()->subMinute();
        $draft = PostDraft::create([
            'user_id' => $user->id,
            'key' => (string) $user->id,
            'payload' => ['content' => 'newer server version'],
            'updated_at' => $newer,
            'client_updated_at' => $newer,
            'client_updated_at_precise' => $newer->utc()->format('Y-m-d\\TH:i:s.u\\Z'),
        ]);

        $this->putJson('/api/v1/post/drafts/'.$user->id, [
            'payload' => ['content' => 'stale offline version'],
            'client_updated_at' => now()->subMinutes(2)->toIso8601String(),
        ])->assertOk()->assertJsonPath('data.conflict', true);

        $this->assertSame('newer server version', $draft->fresh()->payload['content']);
    }
}
