<?php

namespace Tests\Feature\Commissions;

use App\Enums\User\UserStatus;
use App\Http\Middleware\UserOnlineMiddleware;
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
        $this->assertTrue(app()->environment('testing'));
        $connectionName = DB::getDefaultConnection();
        $connectionConfig = config('database.connections.'.$connectionName);
        $this->assertIsArray($connectionConfig);
        $this->assertSame('testing', $connectionConfig['database'] ?? null);
        $host = (string) ($connectionConfig['host'] ?? '');
        $resolvedHost = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        $this->assertTrue(filter_var($resolvedHost, FILTER_VALIDATE_IP) !== false);
        $isLoopback = strtolower($resolvedHost) === '::1'
            || (filter_var($resolvedHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && str_starts_with($resolvedHost, '127.'));
        $this->assertTrue($isLoopback, 'Commission tests may only use a resolved local loopback database host.');
        $this->assertSame('testing', DB::connection($connectionName)->getDatabaseName());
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

    public function test_publishing_options_keep_new_requests_cny_only_for_legacy_foreign_currency_wallets(): void
    {
        $this->freezeTime();
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $user->wallet()->create([
            'wallet_number' => 'CM-'.Str::uuid(),
            'balance' => '0.00',
            'currency' => 'USD',
        ]);

        $this->actingAs($user, 'sanctum')->getJson('/api/commissions/publishing-options')->assertOk()
            ->assertJsonPath('data.wallet_currency', 'USD')
            ->assertJsonPath('data.earliest_deadline', today()->toDateString())
            ->assertJsonPath('data.currencies', [['alpha_3_code' => 'CNY', 'name' => '人民币']]);
    }
}
