<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULTS = ['products', 'job_listings', 'wallets', 'wallet_transactions', 'cashouts'];

    public function up(): void
    {
        foreach (self::DEFAULTS as $table) {
            Schema::table($table, fn (Blueprint $schema) => $schema->string('currency')->default('CNY')->change());
        }

        $now = now();
        DB::table('currencies')->updateOrInsert(['alpha_3_code' => 'CNY'], [
            'name' => '人民币', 'symbol' => '¥', 'symbol_native' => '¥', 'status' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach (['heart' => ['Heart', '❤️', 100, 10], 'star' => ['Star', '⭐', 500, 20], 'crown' => ['Crown', '👑', 1000, 30]] as $key => [$name, $icon, $price, $sort]) {
            // A historical gift id may be referenced by paid or in-flight orders. Do not rewrite it.
            $original = DB::table('gift_catalog')->where('key', $key)->value('currency');
            if ($original !== 'CNY') {
                DB::table('gift_catalog')->insertOrIgnore([
                    'key' => $original === null ? $key : $key.'_cny', 'name' => $name, 'icon' => $icon,
                    'price_cents' => $price, 'currency' => 'CNY', 'status' => 'active', 'sort' => $sort,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Only wallets with neither money nor a possible accounting obligation can be initialized in CNY.
        // Treat historical participation as an obligation conservatively, including pending author-side checkouts.
        $unused = DB::table('wallets')->where('currency', '!=', 'CNY')->where('balance', 0);
        foreach ([
            'wallet_transactions' => ['wallet_id' => 'id'],
            'payments' => ['user_id' => 'user_id'],
            'payment_intents' => ['user_id' => 'user_id'],
            'cashouts' => ['user_id' => 'user_id'],
            'membership_plans' => ['user_id' => 'user_id'],
            'memberships' => ['user_id' => 'user_id', 'creator_id' => 'user_id'],
            'gift_transactions' => ['from_user_id' => 'user_id', 'to_user_id' => 'user_id'],
            'commission_offers' => ['creator_id' => 'user_id'],
            'commission_orders' => ['client_id' => 'user_id', 'creator_id' => 'user_id'],
            'ads' => ['user_id' => 'user_id'],
        ] as $table => $keys) {
            foreach ($keys as $column => $walletColumn) {
                $unused->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from($table)
                    ->whereColumn("{$table}.{$column}", "wallets.{$walletColumn}"));
            }
        }
        $unused->clone()->select('id')->chunkById(1000, function ($wallets) use ($unused) {
            $unused->clone()->whereIn('id', $wallets->pluck('id'))->update(['currency' => 'CNY']);
        });
    }

    public function down(): void
    {
        // Once CNY is in use, do not roll back any recorded prices or wallet denominations.
    }
};
