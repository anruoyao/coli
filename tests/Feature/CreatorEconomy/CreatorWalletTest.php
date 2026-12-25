<?php

namespace Tests\Feature\CreatorEconomy;

use App\Enums\User\UserRole;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\AdminConfigChangeLog;
use App\Models\CreatorWithdrawal;
use App\Models\User;
use App\Http\Middleware\UserOnlineMiddleware;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreatorWalletTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginIsolatedTransaction;
    }

    private static int $sequence = 0;

    public function beginDatabaseTransaction(): void
    {
        $this->assertIsolatedTestingDatabase();
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('testing', DB::connection()->getDatabaseName());
        $this->beginIsolatedTransaction();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Http::preventStrayRequests();
        Storage::fake('local');
        config([
            'security.app_key.enabled' => false,
            'logging.log_requests' => false,
            'creator_wallet.enabled' => true,
            'creator_wallet.minimum_minor' => 1000,
            'creator_wallet.maximum_minor' => 5000000,
            'creator_wallet.fee_percent' => 0,
            'admin_operations.dual_review' => false,
        ]);
    }

    public function test_only_authors_can_access_creator_wallet_and_all_methods_require_their_verification_fields(): void
    {
        $author = $this->makeUser('wallet_author');
        $reader = $this->makeUser('wallet_reader', UserType::READER);

        $this->actingAs($author, 'sanctum')->getJson('/api/v1/creator/wallet')->assertOk();
        $this->actingAs($reader, 'sanctum')->getJson('/api/v1/creator/wallet')->assertForbidden();
        $this->postJson('/api/v1/creator/wallet/withdrawals', [])->assertForbidden();

        $cases = [
            [
                'method' => 'wechat_qr',
                'missing' => ['wechat_account', 'qr_code'],
                'valid' => [
                    'wechat_account' => 'creator-wechat-42',
                    'qr_code' => UploadedFile::fake()->image('wechat.png', 256, 256),
                ],
                'stored' => ['wechat_account' => 'creator-wechat-42'],
                'has_qr' => true,
            ],
            [
                'method' => 'alipay_qr',
                'missing' => ['qr_code'],
                'valid' => ['qr_code' => UploadedFile::fake()->image('alipay.png', 256, 256)],
                'stored' => [],
                'has_qr' => true,
            ],
            [
                'method' => 'alipay_account',
                'missing' => ['alipay_account', 'alipay_real_name'],
                'valid' => [
                    'alipay_account' => 'creator@example.com',
                    'alipay_real_name' => 'Creator Name',
                    // An irrelevant QR upload must not be stored for account-based payments.
                    'qr_code' => UploadedFile::fake()->image('ignored.png', 256, 256),
                ],
                'stored' => ['alipay_account' => 'creator@example.com', 'alipay_real_name' => 'Creator Name'],
                'has_qr' => false,
            ],
        ];

        foreach ($cases as $index => $case) {
            $creator = $this->makeUser('method_creator_'.$index);
            $base = ['amount' => '10.00', 'method' => $case['method']];
            $this->actingAs($creator, 'sanctum')
                ->postJson('/api/v1/creator/wallet/withdrawals', $base)
                ->assertUnprocessable()
                ->assertJsonValidationErrors($case['missing']);

            $response = $this->post('/api/v1/creator/wallet/withdrawals', $base + $case['valid'])
                ->assertCreated()
                ->assertJsonMissingPath('data.qr_code_path')
                ->assertJsonMissingPath('data.wechat_account')
                ->assertJsonMissingPath('data.alipay_account')
                ->assertJsonMissingPath('data.alipay_real_name');

            $withdrawal = CreatorWithdrawal::query()->findOrFail($response->json('data.id'));
            foreach ($case['stored'] as $field => $expected) {
                $this->assertSame($expected, $withdrawal->{$field});
            }
            if ($case['has_qr']) {
                $this->assertStringStartsWith('creator-withdrawals/'.$creator->id.'/', $withdrawal->qr_code_path);
                Storage::disk('local')->assertExists($withdrawal->qr_code_path);
            } else {
                $this->assertNull($withdrawal->qr_code_path);
            }
        }
    }

    public function test_pending_withdrawal_reserves_exact_cents_and_blocks_a_duplicate_submission(): void
    {
        $creator = $this->makeUser('wallet_reservation', UserType::AUTHOR, '20.00');
        $payload = [
            'amount' => '10.07',
            'method' => 'alipay_account',
            'alipay_account' => 'creator@example.com',
            'alipay_real_name' => 'Creator Name',
        ];

        $response = $this->actingAs($creator, 'sanctum')
            ->postJson('/api/v1/creator/wallet/withdrawals', $payload)
            ->assertCreated()
            ->assertJsonPath('data.amount', '10.07')
            ->assertJsonPath('data.to_pay', '10.07')
            ->assertJsonPath('data.status', 'pending');

        $withdrawal = CreatorWithdrawal::query()->findOrFail($response->json('data.id'));
        $this->assertSame('9.93', $creator->wallet->fresh()->getRawOriginal('balance'));
        $transaction = $creator->wallet->transactions()->sole();
        $this->assertSame('10.07', $transaction->getRawOriginal('amount'));
        $this->assertSame('pending', $transaction->getRawOriginal('status'));
        $this->assertSame('outgoing', $transaction->getRawOriginal('direction'));
        $this->assertSame($withdrawal->id, $transaction->metadata['creator_withdrawal_id']);

        $this->postJson('/api/v1/creator/wallet/withdrawals', $payload)
            ->assertUnprocessable();
        $this->assertSame(1, CreatorWithdrawal::query()->where('user_id', $creator->id)->count());
        $this->assertSame(1, $creator->wallet->transactions()->count());
        $this->assertSame('9.93', $creator->wallet->fresh()->getRawOriginal('balance'));
    }

    public function test_rejection_restores_the_reserved_balance_once_and_records_an_admin_audit(): void
    {
        $creator = $this->makeUser('wallet_reject', UserType::AUTHOR, '20.00');
        $withdrawal = $this->createAccountWithdrawal($creator, '10.07');
        $admin = $this->makeUser('wallet_reject_admin', UserType::AUTHOR, '0.00', ['role' => UserRole::ROOT->value]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.cashouts.creators.reject', $withdrawal->id), ['reason' => 'Recipient details do not match'])
            ->assertRedirect(route('admin.cashouts.creators.show', $withdrawal->id));

        $withdrawal->refresh();
        $this->assertSame('rejected', $withdrawal->status);
        $this->assertSame('Recipient details do not match', $withdrawal->rejection_reason);
        $this->assertSame($admin->id, $withdrawal->reviewed_by);
        $this->assertSame('20.00', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame('failed', $withdrawal->walletTransaction->getRawOriginal('status'));
        $this->assertSame(1, AdminConfigChangeLog::query()->where('admin_id', $admin->id)
            ->where('config_key', 'creator_cashouts')->where('action', 'reject')
            ->where('subject_type', 'creator_withdrawal')->where('subject_id', $withdrawal->id)->count());

        $this->post(route('admin.cashouts.creators.reject', $withdrawal->id), ['reason' => 'Try to refund again'])
            ->assertStatus(409);
        $this->assertSame('20.00', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(1, AdminConfigChangeLog::query()->where('admin_id', $admin->id)
            ->where('config_key', 'creator_cashouts')->where('action', 'reject')->where('subject_id', $withdrawal->id)->count());
    }

    public function test_manual_payment_requires_verification_and_reference_and_is_audited_once(): void
    {
        $creator = $this->makeUser('wallet_paid', UserType::AUTHOR, '20.00');
        $withdrawal = $this->createAccountWithdrawal($creator, '10.07');
        $admin = $this->makeUser('wallet_paid_admin', UserType::AUTHOR, '0.00', ['role' => UserRole::ROOT->value]);
        $url = route('admin.cashouts.creators.paid', $withdrawal->id);

        $this->actingAs($admin, 'web')->post($url, ['payment_reference' => 'BANK-2026-0042'])
            ->assertSessionHasErrors('recipient_verified');
        $this->post($url, ['recipient_verified' => '1'])
            ->assertSessionHasErrors('payment_reference');

        $payload = ['recipient_verified' => '1', 'payment_reference' => 'BANK-2026-0042'];
        $this->post($url, $payload)->assertRedirect(route('admin.cashouts.creators.show', $withdrawal->id));
        $withdrawal->refresh();
        $this->assertSame('paid', $withdrawal->status);
        $this->assertSame('BANK-2026-0042', $withdrawal->payment_reference);
        $this->assertTrue($withdrawal->recipient_verified);
        $this->assertNotNull($withdrawal->paid_at);
        $this->assertSame($admin->id, $withdrawal->reviewed_by);
        $this->assertSame('completed', $withdrawal->walletTransaction->getRawOriginal('status'));
        $this->assertSame('9.93', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(1, AdminConfigChangeLog::query()->where('admin_id', $admin->id)
            ->where('config_key', 'creator_cashouts')->where('action', 'paid')
            ->where('subject_type', 'creator_withdrawal')->where('subject_id', $withdrawal->id)->count());

        $this->post($url, $payload)->assertStatus(409);
        $this->assertSame('9.93', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(1, AdminConfigChangeLog::query()->where('admin_id', $admin->id)
            ->where('config_key', 'creator_cashouts')->where('action', 'paid')->where('subject_id', $withdrawal->id)->count());
    }

    public function test_dual_review_keeps_reservation_pending_until_a_different_admin_approves(): void
    {
        config(['admin_operations.dual_review' => true]);
        $creator = $this->makeUser('wallet_dual_review', UserType::AUTHOR, '20.00');
        $withdrawal = $this->createAccountWithdrawal($creator, '10.07');
        $requester = $this->makeUser('wallet_dual_requester', UserType::AUTHOR, '0.00', ['role' => UserRole::ROOT->value]);
        $reviewer = $this->makeUser('wallet_dual_reviewer', UserType::AUTHOR, '0.00', ['role' => UserRole::ROOT->value]);

        $this->actingAs($requester, 'web')
            ->post(route('admin.cashouts.creators.paid', $withdrawal->id), [
                'recipient_verified' => '1', 'payment_reference' => 'BANK-DUAL-0042',
            ])
            ->assertRedirect(route('admin.cashouts.creators.show', $withdrawal->id));

        $reviewId = (int) DB::table('admin_reviews')->where('action', 'creator_withdrawal')->value('id');
        $this->assertGreaterThan(0, $reviewId);
        $this->assertSame('pending', $withdrawal->refresh()->status);
        $this->assertSame('pending', $withdrawal->walletTransaction->getRawOriginal('status'));
        $this->assertSame('9.93', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->actingAs($requester, 'web')->get(route('admin.cashouts.creators.show', $withdrawal->id))
            ->assertOk()->assertSee('此提现决定正在等待另一位管理员复核。')
            ->assertSee(route('admin.reviews.index'), false)
            ->assertDontSee('确认人工付款完成')->assertDontSee('拒绝并退回余额');

        $resolveUrl = route('admin.reviews.resolve', $reviewId);
        $this->post($resolveUrl, ['decision' => 'approve', 'reason' => 'Self review'])->assertForbidden();
        $this->assertSame('pending', $withdrawal->refresh()->status);

        $this->actingAs($reviewer, 'web')
            ->post($resolveUrl, ['decision' => 'approve', 'reason' => 'Payment evidence checked'])
            ->assertRedirect();
        $withdrawal->refresh();
        $this->assertSame('paid', $withdrawal->status);
        $this->assertSame('BANK-DUAL-0042', $withdrawal->payment_reference);
        $this->assertSame('completed', $withdrawal->walletTransaction->getRawOriginal('status'));
        $this->assertSame('9.93', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertDatabaseHas('admin_reviews', [
            'id' => $reviewId, 'state' => 'approved', 'requester_id' => $requester->id, 'reviewer_id' => $reviewer->id,
        ]);
    }

    public function test_admin_cashout_blades_render_and_creator_qr_is_finance_view_protected(): void
    {
        $creator = $this->makeUser('wallet_admin_views', UserType::AUTHOR, '20.00');
        $response = $this->actingAs($creator, 'sanctum')->post('/api/v1/creator/wallet/withdrawals', [
            'amount' => '10.00',
            'method' => 'wechat_qr',
            'wechat_account' => 'creator-wechat-private',
            'qr_code' => UploadedFile::fake()->image('private-qr.png', 256, 256),
        ])->assertCreated();
        $withdrawal = CreatorWithdrawal::query()->findOrFail($response->json('data.id'));
        $admin = $this->makeUser('wallet_views_admin', UserType::AUTHOR, '0.00', ['role' => UserRole::ROOT->value]);

        $qrUrl = route('admin.cashouts.creators.qr', $withdrawal->id);
        $financeViewer = $this->makeUser('wallet_views_moderator', UserType::AUTHOR, '0.00', ['role' => UserRole::MODERATOR->value]);
        $this->actingAs($financeViewer, 'web')->get($qrUrl)->assertForbidden();

        $this->actingAs($admin, 'web')->get(route('admin.cashouts.index'))
            ->assertOk()->assertSee('作者提现审核')->assertSee(route('admin.cashouts.creators.index'), false);
        $this->get(route('admin.cashouts.creators.index'))
            ->assertOk()->assertSee('作者提现审核')->assertSee($creator->username);
        $this->get(route('admin.cashouts.creators.show', $withdrawal->id))
            ->assertOk()->assertSee('收款二维码（仅财务可见）')
            ->assertSee('我已核实收款账号 / 二维码归属，并已在外部渠道人工完成付款。');
        $qrResponse = $this->get($qrUrl)->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $qrResponse->headers->get('Cache-Control');
        foreach (['private', 'no-store', 'no-cache', 'must-revalidate', 'max-age=0'] as $directive) {
            $this->assertStringContainsString($directive, $cacheControl);
        }
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    private function createAccountWithdrawal(User $creator, string $amount): CreatorWithdrawal
    {
        $response = $this->actingAs($creator, 'sanctum')->postJson('/api/v1/creator/wallet/withdrawals', [
            'amount' => $amount,
            'method' => 'alipay_account',
            'alipay_account' => 'creator@example.com',
            'alipay_real_name' => 'Creator Name',
        ])->assertCreated();

        return CreatorWithdrawal::query()->findOrFail($response->json('data.id'));
    }

    private function makeUser(
        string $prefix,
        UserType $type = UserType::AUTHOR,
        string $balance = '100.00',
        array $overrides = [],
    ): User {
        $suffix = $prefix.'_'.(++self::$sequence).'_'.Str::lower(Str::random(5));
        $user = User::create(array_merge([
            'first_name' => 'Creator',
            'last_name' => 'Wallet',
            'username' => $suffix,
            'email' => $suffix.'@example.com',
            'password' => bcrypt('secret-password'),
            'language' => 'zh',
            'type' => $type->value,
            'status' => UserStatus::ACTIVE->value,
            'tips' => [],
        ], $overrides));
        $user->wallet()->create([
            'wallet_number' => 'CW-'.Str::uuid(),
            'balance' => $balance,
            'currency' => 'CNY',
        ]);

        return $user;
    }

    private function assertIsolatedTestingDatabase(): void
    {
        $connection = (array) config('database.connections.'.config('database.default'), []);
        $driver = $connection['driver'] ?? null;
        $host = $connection['host'] ?? null;
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || filled($connection['unix_socket'] ?? null)
            || ($driver === 'sqlite' && is_string($connection['database'] ?? null));

        $this->assertTrue(app()->environment('testing'), 'Creator wallet tests require the testing application environment.');
        $this->assertSame('testing', $connection['database'] ?? null, 'Refusing to run against a non-testing database.');
        $this->assertTrue($local, 'Creator wallet tests require a local database connection.');
    }
}
