<?php

namespace Tests\Feature\Security;

use App\Enums\User\UserStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class BlockMutationTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    private const ENDPOINT = '/api/relations/block/user';

    public function test_explicit_state_can_be_retried_in_either_direction(): void
    {
        $pair = $this->signInBlocker();

        foreach ([true, true, false, false] as $blocking) {
            $this->postJson(self::ENDPOINT, ['blocked_id' => $pair['blocked_id'], 'blocking' => $blocking])
                ->assertOk()
                ->assertJsonPath('data.relationship.block.blocking', $blocking);

            if ($blocking) {
                $this->assertDatabaseHas('blocks', $pair);
                $this->assertDatabaseHas('mutes', ['muter_id' => $pair['blocker_id'], 'muted_id' => $pair['blocked_id']]);
            } else {
                $this->assertDatabaseMissing('blocks', $pair);
                $this->assertDatabaseMissing('mutes', ['muter_id' => $pair['blocker_id'], 'muted_id' => $pair['blocked_id']]);
            }
        }
    }

    public function test_invalid_state_does_not_mutate_and_omitted_state_still_toggles(): void
    {
        $pair = $this->signInBlocker();
        $payload = ['blocked_id' => $pair['blocked_id']];

        $this->postJson(self::ENDPOINT, $payload + ['blocking' => 'invalid'])->assertUnprocessable();
        $this->assertDatabaseMissing('blocks', $pair);

        $this->postJson(self::ENDPOINT, $payload)->assertOk()->assertJsonPath('data.relationship.block.blocking', true);
        $this->assertDatabaseHas('blocks', $pair);

        $this->postJson(self::ENDPOINT, $payload)->assertOk()->assertJsonPath('data.relationship.block.blocking', false);
        $this->assertDatabaseMissing('blocks', $pair);
    }

    /** @return array{blocker_id: int, blocked_id: int} */
    private function signInBlocker(): array
    {
        config(['security.app_key.enabled' => false]);

        $blocker = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $blocked = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $this->actingAs($blocker);

        return ['blocker_id' => $blocker->id, 'blocked_id' => $blocked->id];
    }
}
