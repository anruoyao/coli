<?php

namespace Tests\Feature\Commissions;

use App\Enums\User\UserStatus;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\Currency;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class CommissionPublishingOptionsTest extends TestCase
{
    use CreatesUsers;
    use DatabaseTransactions {
        beginDatabaseTransaction as private startTestTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        $connection = DB::connection();
        $this->assertSame('testing', $connection->getDatabaseName());
        $this->assertContains($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1']);
        $this->startTestTransaction();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
    }

    public function test_publishing_options_require_authentication(): void
    {
        $this->getJson('/api/commissions/publishing-options')->assertUnauthorized();
    }

    public function test_publishing_options_follow_active_currency_records_and_the_users_wallet(): void
    {
        $this->freezeTime();
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $user->wallet()->create([
            'wallet_number' => 'CM-'.Str::uuid(),
            'balance' => '0.00',
            'currency' => 'XTS',
        ]);
        $walletCurrency = $this->currency('XTS', true);
        $otherCurrency = $this->currency('XUA', true);
        $inactiveCurrency = $this->currency('XSU', false);

        $this->actingAs($user, 'sanctum')->getJson('/api/commissions/publishing-options')->assertOk()
            ->assertJsonPath('data.wallet_currency', 'XTS')
            ->assertJsonPath('data.earliest_deadline', today()->toDateString())
            ->assertJsonFragment(['alpha_3_code' => 'XTS', 'name' => $walletCurrency->name])
            ->assertJsonFragment(['alpha_3_code' => 'XUA', 'name' => $otherCurrency->name])
            ->assertJsonMissing(['alpha_3_code' => 'XSU']);

        $walletCurrency->update(['status' => false]);
        $inactiveCurrency->update(['status' => true]);

        $this->getJson('/api/commissions/publishing-options')->assertOk()
            ->assertJsonPath('data.wallet_currency', 'XTS')
            ->assertJsonMissing(['alpha_3_code' => 'XTS'])
            ->assertJsonFragment(['alpha_3_code' => 'XSU', 'name' => $inactiveCurrency->name]);
    }

    private function currency(string $code, bool $active): Currency
    {
        return Currency::updateOrCreate(['alpha_3_code' => $code], [
            'name' => 'Commission currency '.$code,
            'symbol' => $code,
            'symbol_native' => $code,
            'status' => $active,
        ]);
    }
}
