<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Config\ForbiddenWords;
use App\Models\AdminConfigChangeLog;
use App\Models\Censor;
use App\Models\User;
use App\Services\Censor\ForbiddenWordIndexStore;
use App\Settings\ForbiddenWordSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\UsesForbiddenWordArtifacts;
use Tests\TestCase;

class ForbiddenWordsAdminTest extends TestCase
{
    use DatabaseTransactions, UsesForbiddenWordArtifacts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateForbiddenWordArtifacts();
        config(['moderation.forbidden_words.cache_store' => 'array']);
        Cache::store('array')->flush();
        ForbiddenWordIndexStore::clearLocalCache();
    }

    public function test_moderator_without_rule_permission_cannot_open_the_screen(): void
    {
        $this->actingAs($this->makeUser('moderator'));

        Livewire::test(ForbiddenWords::class)->assertForbidden();
    }

    public function test_root_can_manage_rules_and_settings_with_audit_and_ready_index(): void
    {
        $this->actingAs($this->makeUser('root'));

        $component = Livewire::test(ForbiddenWords::class)
            ->call('startCreate')
            ->set('word', 'admin-rule-original')
            ->set('scope', Censor::SCOPE_POSTS)
            ->set('level', 'banned')
            ->call('saveRule')
            ->assertHasNoErrors();

        $rule = Censor::query()->where('word', 'admin-rule-original')->firstOrFail();
        $this->assertTrue(app(ForbiddenWordIndexStore::class)->isReady());
        $this->assertTrue(app(ForbiddenWordIndexStore::class)->activeMatcher()['matcher']->match('admin-rule-original')->matched());

        $component->call('startEditing', $rule->id)
            ->set('word', 'admin-rule-updated')
            ->set('scope', Censor::SCOPE_ALL)
            ->call('saveRule')
            ->assertHasNoErrors();

        $this->assertSame('admin-rule-updated', $rule->refresh()->word);
        $this->assertSame(Censor::SCOPE_ALL, $rule->scope);
        $this->assertTrue(app(ForbiddenWordIndexStore::class)->activeMatcher()['matcher']->match('admin-rule-updated')->matched());

        $component->set('enabled', true)
            ->set('mode', 'observe')
            ->call('saveSettings')
            ->assertHasNoErrors();
        $settings = app(ForbiddenWordSettings::class);
        $this->assertTrue($settings->enabled);
        $this->assertSame('observe', $settings->mode);

        $component->call('deleteRule', $rule->id)->assertHasNoErrors();
        $this->assertDatabaseMissing('censors', ['id' => $rule->id]);
        $this->assertFalse(app(ForbiddenWordIndexStore::class)->activeMatcher()['matcher']->match('admin-rule-updated')->matched());

        $audits = AdminConfigChangeLog::query()
            ->where('config_key', 'forbidden_words')
            ->orderBy('id')
            ->get();
        $this->assertSame(
            ['rule_created', 'rule_updated', 'settings_updated', 'rule_deleted'],
            $audits->pluck('action')->all(),
        );
        $this->assertSame('admin-rule-original', $audits[0]->changes['word']);
        $this->assertSame('admin-rule-updated', $audits[1]->changes['after']['word']);
    }

    private function makeUser(string $role): User
    {
        $suffix = Str::lower(Str::random(12));

        return User::create([
            'first_name' => 'Moderation',
            'last_name' => 'Admin Tester',
            'username' => 'forbidden_admin_'.$suffix,
            'email' => 'forbidden_admin_'.$suffix.'@example.com',
            'password' => bcrypt('test-password'),
            'status' => 'active',
            'role' => $role,
            'tips' => [],
        ]);
    }
}
