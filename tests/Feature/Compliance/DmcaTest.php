<?php

namespace Tests\Feature\Compliance;

use App\Enums\Compliance\DmcaStatus;
use App\Enums\Post\PostStatus;
use App\Enums\Post\PostType;
use App\Enums\User\UserRole;
use App\Enums\User\UserStatus;
use App\Models\DmcaRequest;
use App\Notifications\System\Compliance\DmcaNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class DmcaTest extends TestCase
{
    use CreatesUsers, DatabaseTransactions;

    public function test_public_complaint_can_be_accepted_and_restored_with_an_audit_trail(): void
    {
        Notification::fake();
        config(['admin.email' => 'dmca@example.com', 'security.app_key.enabled' => false]);
        $admin = $this->makeUser(['status' => UserStatus::ACTIVE, 'role' => UserRole::ROOT]);
        $author = $this->makeUser(['status' => UserStatus::ACTIVE, 'publications_count' => 1]);
        $post = $author->posts()->create(['type' => PostType::TEXT, 'status' => PostStatus::ACTIVE, 'content' => 'Copyright test publication']);

        $this->get('/dmca')->assertOk()->assertSee('name="good_faith"', false);
        $this->post('/dmca', [
            'reporter_name' => 'Rights holder',
            'reporter_email' => 'rights@example.com',
            'target_url' => $post->url,
            'description' => 'The publication reproduces my work.',
            'good_faith' => 1,
        ])->assertRedirect(route('dmca.show'));
        $complaint = DmcaRequest::where('post_id', $post->id)->sole();
        $this->assertSame(DmcaStatus::PENDING, $complaint->status);
        Notification::assertSentTo($admin, DmcaNotification::class);
        Notification::assertSentOnDemand(DmcaNotification::class);

        $this->actingAs($author)->get(route('admin.dmca.show', $complaint))->assertRedirect(route('admin.auth.login'));
        $this->actingAs($admin)->get(route('admin.dmca.index', ['status' => 'pending']))->assertOk()->assertSee('Rights holder');
        $this->get(route('admin.dmca.show', $complaint))->assertOk()->assertSee('rights@example.com');
        $decision = route('admin.dmca.decide', $complaint);
        $this->post($decision, ['action' => 'accept', 'resolution' => 'Reviewed evidence.'])->assertRedirect(route('admin.dmca.show', $complaint));
        $this->assertSame(DmcaStatus::TAKEDOWN, $complaint->fresh()->status);
        $this->assertSame($admin->id, $complaint->fresh()->handled_by);
        $this->assertSame(PostStatus::DMCA_REMOVED, $post->fresh()->status);
        $this->assertSame(0, $author->fresh()->publications_count);
        $this->getJson('/api/timeline/post/'.$post->hash_id)->assertNotFound();
        Notification::assertSentTo($author, DmcaNotification::class,
            fn (DmcaNotification $notification) => $notification->removedPostId === $post->id);

        $this->post($decision, ['action' => 'note', 'resolution' => 'Evidence reviewed again.'])->assertRedirect();
        $this->post($decision, ['action' => 'restore', 'resolution' => 'Permission verified.'])->assertRedirect();
        $this->assertSame(DmcaStatus::RESTORED, $complaint->fresh()->status);
        $this->assertSame(PostStatus::ACTIVE, $post->fresh()->status);
        $this->assertSame(1, $author->fresh()->publications_count);
        $this->postJson($decision, ['action' => 'restore', 'resolution' => 'Duplicate request'])->assertUnprocessable();

        foreach (['submitted', 'accepted', 'takedown', 'note', 'restored'] as $action) {
            $this->assertDatabaseHas('admin_config_change_logs', [
                'config_key' => 'dmca', 'subject_type' => 'dmca_request', 'subject_id' => $complaint->id, 'action' => $action,
            ]);
        }
    }

    public function test_accepting_an_unlinked_complaint_records_the_decision_and_public_submissions_are_throttled(): void
    {
        Notification::fake();
        $data = [
            'reporter_name' => 'Rights holder',
            'reporter_email' => 'rights@example.com',
            'target_url' => 'https://example.com/content/'.uniqid(),
            'description' => 'Please review this unlinked complaint.',
            'good_faith' => 1,
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/dmca', $data)->assertRedirect(route('dmca.show'));
        }
        $this->post('/dmca', $data)->assertTooManyRequests();

        $admin = $this->makeUser(['status' => UserStatus::ACTIVE, 'role' => UserRole::ROOT]);
        $complaint = DmcaRequest::where('target_url', $data['target_url'])->latest('id')->firstOrFail();
        $this->assertNull($complaint->post_id);
        $this->actingAs($admin)->post(route('admin.dmca.decide', $complaint), [
            'action' => 'accept', 'resolution' => 'Claim accepted for manual handling.',
        ])->assertRedirect(route('admin.dmca.show', $complaint));
        $this->assertSame(DmcaStatus::ACCEPTED, $complaint->fresh()->status);
    }

}
