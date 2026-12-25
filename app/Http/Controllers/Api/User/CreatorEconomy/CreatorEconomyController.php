<?php

namespace App\Http\Controllers\Api\User\CreatorEconomy;

use App\Enums\Payment\IntentStatus;
use App\Enums\Creator\GiftStatus;
use App\Enums\Creator\GiftTransactionStatus;
use App\Enums\Creator\MembershipPlanInterval;
use App\Enums\Creator\MembershipPlanStatus;
use App\Enums\Creator\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CreatorEconomy\GiftResource;
use App\Http\Resources\CreatorEconomy\GiftTransactionResource;
use App\Http\Resources\CreatorEconomy\MembershipResource;
use App\Http\Resources\CreatorEconomy\PlanResource;
use App\Http\Resources\Payments\PaymentIntentResource;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentIntent;
use App\Models\Post;
use App\Models\User;
use App\Services\Collection\CollectionPosts;
use App\Services\CreatorEconomy\CreatorEconomyService;
use App\Services\CreatorEconomy\CreatorEarningsReport;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\Payment\MinorAmount;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\GatewayUnavailableException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;

class CreatorEconomyController extends Controller
{
    use SupportsApiResponses;

    public function plans(string $username): JsonResponse
    {
        $creator = User::activeByUsername($username)->firstOrFail();
        $plans = $creator->wallet()->value('currency') === 'CNY'
            ? $creator->membershipPlans()->where('currency', 'CNY')->where('status', MembershipPlanStatus::ACTIVE)
                ->where('price_cents', '>=', app(GatewayManager::class)->minimumForNewPayment())
                ->orderByDesc('is_featured')->orderBy('price_cents')->get()
            : collect();

        return $this->responseSuccess(['data' => PlanResource::collection($plans)]);
    }

    public function storePlan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price_cents' => ['required', 'integer', 'min:'.app(GatewayManager::class)->minimumForNewPayment(), 'max:'.MinorAmount::WALLET_MAX],
            'currency' => ['required', 'in:CNY'],
            'interval' => ['required', Rule::enum(MembershipPlanInterval::class)],
            'perks' => ['nullable', 'array', 'max:20'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);
        $plan = DB::transaction(function () use ($request, $data) {
            $creator = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if ($creator->wallet()->value('currency') !== 'CNY') {
                throw ValidationException::withMessages(['currency' => '请先开通人民币钱包，再创建会员方案。']);
            }
            if ($creator->membershipPlans()->where('currency', 'CNY')->count() >= 3) {
                throw ValidationException::withMessages(['plans' => '最多创建三个人民币会员方案。']);
            }
            $slug = $data['slug'] ?? Str::slug($data['name']);
            if ($slug === '') {
                $slug = 'plan-'.Str::lower(Str::random(8));
            }
            if ($creator->membershipPlans()->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages(['slug' => 'The plan slug is already in use.']);
            }
            if (($data['is_featured'] ?? false) === true) {
                $creator->membershipPlans()->where('currency', 'CNY')->update(['is_featured' => false]);
            }

            return $creator->membershipPlans()->create(array_replace($data, ['slug' => $slug, 'status' => MembershipPlanStatus::ACTIVE]));
        });

        return $this->responseSuccess(['data' => PlanResource::make($plan->load('creator'))], 201);
    }

    public function updatePlan(Request $request, MembershipPlan $plan): JsonResponse
    {
        abort_unless($plan->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'slug' => ['sometimes', 'required', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price_cents' => ['sometimes', 'required', 'integer', 'min:'.app(GatewayManager::class)->minimumForNewPayment(), 'max:'.MinorAmount::WALLET_MAX],
            'currency' => ['sometimes', 'required', 'in:CNY'],
            'interval' => ['sometimes', Rule::enum(MembershipPlanInterval::class)],
            'perks' => ['nullable', 'array', 'max:20'],
            'status' => ['sometimes', Rule::enum(MembershipPlanStatus::class)],
            'is_featured' => ['sometimes', 'boolean'],
        ]);
        if ($plan->currency !== 'CNY' || $request->user()->wallet()->value('currency') !== 'CNY') {
            if (array_diff(array_keys($data), ['status']) || ($data['status'] ?? null) !== MembershipPlanStatus::INACTIVE->value) {
                throw ValidationException::withMessages(['currency' => '历史方案只能停用，不能改价或重新启用。']);
            }
        }
        if (isset($data['slug']) && $request->user()->membershipPlans()->where('slug', $data['slug'])->whereKeyNot($plan->id)->exists()) {
            throw ValidationException::withMessages(['slug' => 'The plan slug is already in use.']);
        }
        if (($data['is_featured'] ?? false) === true) {
            $request->user()->membershipPlans()->whereKeyNot($plan->id)->update(['is_featured' => false]);
        }
        $plan->update($data);

        return $this->responseSuccess(['data' => PlanResource::make($plan->refresh()->load('creator'))]);
    }

    public function destroyPlan(Request $request, MembershipPlan $plan): JsonResponse
    {
        abort_unless($plan->user_id === $request->user()->id, 404);
        DB::transaction(function () use ($plan): void {
            $plan = MembershipPlan::query()->lockForUpdate()->findOrFail($plan->id);
            if ($plan->memberships()->exists() || PaymentIntent::query()->where('metadata->request.purpose', 'membership')
                ->where('metadata->request.plan_id', $plan->id)->whereIn('status', [IntentStatus::Creating, IntentStatus::Pending])->exists()) {
                $plan->update(['status' => MembershipPlanStatus::INACTIVE]);
            } else {
                $plan->delete();
            }
        });

        return $this->responseSuccess(['data' => null]);
    }

    public function subscribe(Request $request, string $username, CreatorEconomyService $economy): JsonResponse
    {
        $data = $request->validate(['plan_id' => ['required', 'integer', 'min:1']]);
        $creator = User::activeByUsername($username)->firstOrFail();
        $plan = MembershipPlan::where('user_id', $creator->id)->findOrFail($data['plan_id']);
        try {
            $intent = $economy->subscribe($request->user(), $creator, $plan);
        } catch (UnsupportedGatewayException $exception) {
            return $this->responseError(['message' => $exception->getMessage()], 400);
        } catch (GatewayNotConfiguredException|GatewayUnavailableException $exception) {
            return $this->responseError(['message' => $exception->getMessage()], 503);
        } catch (PaymentOperationException $exception) {
            return $this->responseValidationError(['message' => $exception->getMessage()]);
        }
        $membership = Membership::with(['creator', 'plan'])->where('payment_intent_id', $intent->id)->first();

        return $this->responseSuccess([
            'data' => [
                'payment_intent' => PaymentIntentResource::make($intent),
                'membership' => $membership === null ? null : MembershipResource::make($membership),
            ],
        ], $membership ? 201 : 202);
    }

    public function memberships(Request $request): JsonResponse
    {
        $memberships = Membership::with(['creator', 'plan'])->where('user_id', $request->user()->id)->latest()->paginate(20);

        return $this->responseSuccess([
            'data' => MembershipResource::collection($memberships->getCollection()),
            'meta' => ['current_page' => $memberships->currentPage(), 'has_more' => $memberships->hasMorePages()],
        ]);
    }

    public function cancelMembership(Request $request, Membership $membership, CreatorEconomyService $economy): JsonResponse
    {
        return $this->responseSuccess(['data' => MembershipResource::make($economy->cancelMembership($request->user(), $membership->load(['creator', 'plan'])))]);
    }

    public function resumeMembership(Request $request, Membership $membership, CreatorEconomyService $economy): JsonResponse
    {
        return $this->responseSuccess(['data' => MembershipResource::make($economy->resumeMembership($request->user(), $membership->load(['creator', 'plan'])))]);
    }

    public function subscribers(Request $request): JsonResponse
    {
        $query = Membership::where('creator_id', $request->user()->id);
        $studio = $request->query('view') === 'studio';
        $memberships = (clone $query)->with(['subscriber:id,first_name,last_name,username,avatar,verified', 'plan'])
            ->latest()->when($studio, fn ($query) => $query->orderByDesc('id'))->paginate($studio ? 10 : 30);
        $meta = ['current_page' => $memberships->currentPage(), 'has_more' => $memberships->hasMorePages()];

        if ($studio) {
            $now = now();
            $meta += [
                'last_page' => $memberships->lastPage(),
                'total' => $memberships->total(),
                'current_subscribers' => $query->whereIn('status', [MembershipStatus::ACTIVE, MembershipStatus::CANCELED])
                    ->where('current_period_end', '>', $now)->distinct()->count('user_id'),
                'as_of' => $now->toIso8601String(),
            ];
        }

        $response = $this->responseSuccess([
            'data' => MembershipResource::collection($memberships->getCollection()),
            'meta' => $meta,
        ]);

        return $studio ? $response->header('Cache-Control', 'private, no-store') : $response;
    }

    public function gifts(): JsonResponse
    {
        $catalog = Gift::where('status', GiftStatus::ACTIVE)->where('currency', 'CNY')
            ->where('price_cents', '>=', app(GatewayManager::class)->minimumForNewPayment())->orderBy('sort')->orderBy('id')->get();

        return $this->responseSuccess(['data' => GiftResource::collection($catalog)]);
    }

    public function sendGift(Request $request, Post $post, CreatorEconomyService $economy): JsonResponse
    {
        $data = $request->validate([
            'gift_id' => ['required', 'integer', 'min:1'],
            'message' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'uuid'],
        ]);
        $post = app(CollectionPosts::class)->visibleTo(Post::query(), $request->user())->visibleContent($request)->findOrFail($post->id);
        $gift = Gift::findOrFail($data['gift_id']);
        try {
            $transaction = $economy->sendGift($request->user(), $post->load('user'), $gift, $data['message'] ?? null,
                isset($data['idempotency_key']) ? Str::lower($data['idempotency_key']) : null);
        } catch (UnsupportedGatewayException $exception) {
            return $this->responseError(['message' => $exception->getMessage()], 400);
        } catch (GatewayNotConfiguredException|GatewayUnavailableException $exception) {
            return $this->responseError(['message' => $exception->getMessage()], 503);
        } catch (PaymentOperationException $exception) {
            return $this->responseValidationError(['message' => $exception->getMessage()]);
        }

        return $this->responseSuccess(['data' => GiftTransactionResource::make($transaction->load(['gift', 'sender', 'recipient', 'paymentIntent']))], 201);
    }

    public function receivedGifts(Request $request): JsonResponse
    {
        return $this->giftList($request, GiftTransaction::where('to_user_id', $request->user()->id));
    }

    public function sentGifts(Request $request): JsonResponse
    {
        return $this->giftList($request, GiftTransaction::where('from_user_id', $request->user()->id));
    }

    public function postGifts(Request $request, Post $post): JsonResponse
    {
        $post = app(CollectionPosts::class)->visibleTo(Post::query(), $request->user('sanctum'))->visibleContent($request)->findOrFail($post->id);
        $query = GiftTransaction::where('post_id', $post->id)->where('currency', 'CNY')->where('status', GiftTransactionStatus::SUCCEEDED);
        $gifts = (clone $query)->with(['gift', 'sender'])->latest()->paginate(20);

        return $this->responseSuccess([
            'data' => GiftTransactionResource::collection($gifts->getCollection()),
            'summary' => [
                'count' => $gifts->total(),
                'amount_cents' => (int) $query->sum('amount_cents'),
                'currency' => 'CNY',
            ],
            'meta' => ['current_page' => $gifts->currentPage(), 'has_more' => $gifts->hasMorePages()],
        ]);
    }

    public function earnings(Request $request, CreatorEconomyService $economy, CreatorEarningsReport $report): JsonResponse
    {
        if ($request->query('view') === 'studio') {
            return $this->responseSuccess(['data' => $report->dashboard($request->user())])
                ->header('Cache-Control', 'private, no-store');
        }

        return $this->responseSuccess(['data' => $economy->dashboard($request->user())]);
    }

    public function earningsCsv(Request $request, CreatorEconomyService $economy, CreatorEarningsReport $report): StreamedResponse|JsonResponse
    {
        if ($request->query('view') === 'studio') {
            $data = $request->validate(['days' => ['sometimes', 'integer', Rule::in([7, CreatorEarningsReport::HISTORY_DAYS])]]);
            $entries = $report->export($request->user(), (int) ($data['days'] ?? CreatorEarningsReport::HISTORY_DAYS));
            if ($entries === null) {
                return $this->responseValidationError(['message' => 'Creator wallet is unavailable.']);
            }

            $header = ['type', 'entry', 'gross_amount_minor', 'wallet_amount_minor', 'currency', 'supporter', 'label', 'reference', 'posted_at'];
            $rows = $entries->map(fn (array $entry) => [
                $entry['source'], $entry['kind'], $entry['gross_amount_minor'], $entry['wallet_amount_minor'], $entry['currency'],
                $entry['supporter'], $entry['label'], $entry['reference'], $entry['created_at'],
            ]);
        } else {
            $header = ['type', 'amount_cents', 'creator_amount_cents', 'currency', 'supporter', 'label', 'created_at'];
            $rows = $economy->exportRows($request->user());
        }

        return response()->streamDownload(function () use ($header, $rows) {
            $output = fopen('php://output', 'wb');
            fputcsv($output, $header, escape: '');
            foreach ($rows as $row) {
                fputcsv($output, array_map(static function ($value) {
                    return is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/u', $value) ? "'".$value : $value;
                }, $row), escape: '');
            }
            fclose($output);
        }, 'creator-earnings.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function giftList(Request $request, $query): JsonResponse
    {
        $gifts = $query->with(['gift', 'sender', 'recipient'])->latest()->paginate(30);

        return $this->responseSuccess([
            'data' => GiftTransactionResource::collection($gifts->getCollection()),
            'meta' => ['current_page' => $gifts->currentPage(), 'has_more' => $gifts->hasMorePages()],
        ]);
    }
}
