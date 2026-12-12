<?php

namespace App\Http\Controllers\Api\User\Commissions;

use App\Http\Controllers\Controller;
use App\Models\CommissionOffer;
use App\Models\CommissionOrder;
use App\Models\CommissionRequest;
use App\Models\User;
use App\Services\Commissions\CommissionService;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\GatewayUnavailableException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;
use App\Services\Payment\MinorAmount;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CommissionController extends Controller
{
    use SupportsApiResponses;

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/D'],
            'budget_min' => ['nullable', 'integer', 'min:0'],
            'budget_max' => ['nullable', 'integer', 'min:0'],
            'deadline_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'sort' => ['nullable', 'in:latest,budget_low,budget_high,deadline'],
        ]);
        $sort = $filters['sort'] ?? 'latest';
        $requests = CommissionRequest::query()->with('user:id,username,first_name,last_name')->withCount('offers')
            ->where('status', 'open')
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['currency'] ?? null, fn ($query, $currency) => $query->where('currency', $currency))
            ->when(isset($filters['budget_min']), fn ($query) => $query->where(fn ($subquery) => $subquery
                ->whereNull('budget_max')->orWhere('budget_max', '>=', $filters['budget_min'])))
            ->when(isset($filters['budget_max']), fn ($query) => $query->where(fn ($subquery) => $subquery
                ->whereNull('budget_min')->orWhere('budget_min', '<=', $filters['budget_max'])))
            ->when(isset($filters['deadline_days']), fn ($query) => $query->whereNotNull('deadline')
                ->where('deadline', '<=', now()->addDays($filters['deadline_days'])->toDateString()))
            ->when($sort === 'budget_low', fn ($query) => $query->orderByRaw('budget_min IS NULL')->orderBy('budget_min'))
            ->when($sort === 'budget_high', fn ($query) => $query->orderByDesc('budget_max'))
            ->when($sort === 'deadline', fn ($query) => $query->orderByRaw('deadline IS NULL')->orderBy('deadline'))
            ->when($sort === 'latest', fn ($query) => $query->latest('id'))
            ->paginate(20)->withQueryString();

        return $this->responseSuccess([
            'data' => $requests->getCollection()->map(fn (CommissionRequest $item) => $this->requestData($item))->all(),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'has_more' => $requests->hasMorePages(),
            ],
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $commission = CommissionRequest::with(['user:id,username,first_name,last_name', 'offers.creator:id,username,first_name,last_name', 'order'])
            ->withCount('offers')->where('uuid', $uuid)->firstOrFail();
        $viewer = $request->user();
        if ($commission->status !== 'open'
            && ($viewer === null || ($viewer->id !== $commission->user_id
                && $commission->order?->creator_id !== $viewer->id))) {
            abort(404);
        }

        return $this->responseSuccess(['data' => $this->requestData($commission, $viewer)]);
    }

    public function store(Request $request, CommissionService $commissions): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'brief' => ['required', 'string', 'min:20', 'max:10000'],
            'reference_media' => ['nullable', 'array', 'max:8'],
            'reference_media.*' => ['required', 'url', 'max:2048'],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:'.MinorAmount::WALLET_MAX],
            'budget_max' => ['nullable', 'integer', 'min:1', 'max:'.MinorAmount::WALLET_MAX],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/D'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        if (isset($data['budget_min'], $data['budget_max']) && $data['budget_min'] > $data['budget_max']) {
            throw ValidationException::withMessages(['budget_max' => 'The maximum budget must be at least the minimum budget.']);
        }
        $commission = $commissions->createRequest($request->user(), $data);

        return $this->responseSuccess(['data' => $this->requestData($commission->load('user'), $request->user())], 201);
    }

    public function cancelRequest(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $commission = CommissionRequest::where('uuid', $uuid)->firstOrFail();
        $commission = $commissions->cancelRequest($request->user(), $commission);

        return $this->responseSuccess(['data' => $this->requestData($commission, $request->user())]);
    }

    public function offer(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $commission = CommissionRequest::where('uuid', $uuid)->firstOrFail();
        $data = $request->validate([
            'price_cents' => ['required', 'integer', 'min:1', 'max:'.MinorAmount::WALLET_MAX],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/D'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        $offer = $commissions->createOffer($request->user(), $commission, $data);

        return $this->responseSuccess(['data' => $this->offerData($offer->load('creator'))], 201);
    }

    public function withdrawOffer(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $offer = CommissionOffer::where('uuid', $uuid)->firstOrFail();
        $offer = $commissions->withdrawOffer($request->user(), $offer);

        return $this->responseSuccess(['data' => $this->offerData($offer->load('creator'))]);
    }

    public function acceptOffer(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $offer = CommissionOffer::where('uuid', $uuid)->firstOrFail();
        try {
            $result = $commissions->acceptOffer($request->user(), $offer);
        } catch (UnsupportedGatewayException $exception) {
            return $this->responseError(['message' => $exception->getMessage()], 400);
        } catch (GatewayNotConfiguredException|GatewayUnavailableException $exception) {
            return $this->responseError(['message' => $exception->getMessage()], 503);
        } catch (PaymentOperationException $exception) {
            return $this->responseValidationError(['message' => $exception->getMessage()]);
        }

        return $this->responseSuccess([
            'data' => [
                'payment_intent' => new \App\Http\Resources\Payments\PaymentIntentResource($result['payment_intent']),
                'order' => $result['order'] ? $this->orderData($result['order']) : null,
            ],
        ], $result['order'] ? 201 : 202);
    }

    public function dashboard(Request $request, CommissionService $commissions): JsonResponse
    {
        $dashboard = $commissions->dashboard($request->user());

        return $this->responseSuccess([
            'data' => [
                'requests' => $dashboard['requests']->map(fn (CommissionRequest $item) => $this->requestData($item, $request->user()))->all(),
                'orders' => $dashboard['orders']->map(fn (CommissionOrder $item) => $this->orderData($item))->all(),
                'offers' => $dashboard['offers']->map(fn (CommissionOffer $item) => $this->offerData($item->load('creator')))->all(),
            ],
        ]);
    }

    public function deliver(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:5', 'max:5000'],
            'files' => ['nullable', 'array', 'max:12'],
            'files.*' => ['required', 'url', 'max:2048'],
            'uploads' => ['nullable', 'array', 'max:8'],
            'uploads.*' => [
                'bail',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf,zip',
                function (string $attribute, mixed $file, \Closure $fail): void {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $limit = in_array($extension, ['pdf', 'zip'], true)
                        ? config('upload.document.max', 20480)
                        : config('upload.image.max', 20480);
                    if (($file->getSize() / 1024) > $limit) {
                        $fail('The uploaded file exceeds the configured upload limit.');
                    }
                },
            ],
        ]);
        $order = CommissionOrder::where('uuid', $uuid)->firstOrFail();
        abort_unless($order->creator_id === $request->user()->id, 404);
        abort_unless(in_array($order->status, ['escrowed', 'delivered'], true), 409);

        $files = $data['files'] ?? [];
        $storedPaths = [];
        try {
            foreach ($request->file('uploads', []) as $upload) {
                $path = $upload->store('commissions/deliveries', 'public');
                $storedPaths[] = $path;
                $files[] = Storage::disk('public')->url($path);
            }
            $delivery = $commissions->deliver($request->user(), $order, ['message' => $data['message'], 'files' => $files]);
        } catch (\Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }
            throw $exception;
        }

        return $this->responseSuccess(['data' => [
            'id' => $delivery->id,
            'message' => $delivery->message,
            'files' => $delivery->files,
            'created_at' => $delivery->created_at?->toIso8601String(),
        ]], 201);
    }

    public function acceptDelivery(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $order = CommissionOrder::where('uuid', $uuid)->firstOrFail();

        return $this->responseSuccess(['data' => $this->orderData($commissions->acceptDelivery($request->user(), $order))]);
    }

    public function openDispute(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:5000']]);
        $order = CommissionOrder::where('uuid', $uuid)->firstOrFail();
        $dispute = $commissions->openDispute($request->user(), $order, $data['reason']);

        return $this->responseSuccess(['data' => [
            'uuid' => $dispute->uuid,
            'order_uuid' => $order->uuid,
            'status' => $dispute->status,
            'reason' => $dispute->reason,
        ]], 201);
    }

    public function review(Request $request, string $uuid, CommissionService $commissions): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:3', 'max:3000'],
        ]);
        $order = CommissionOrder::where('uuid', $uuid)->firstOrFail();
        $review = $commissions->createReview($request->user(), $order, (int) $data['rating'], $data['comment']);

        return $this->responseSuccess(['data' => [
            'rating' => $review->rating,
            'comment' => $review->comment,
            'created_at' => $review->created_at?->toIso8601String(),
        ]], 201);
    }

    public function creatorReviews(string $username, CommissionService $commissions): JsonResponse
    {
        $creator = User::activeByUsername($username)->firstOrFail();

        return $this->responseSuccess(['data' => $commissions->creatorReviews($creator)]);
    }

    private function requestData(CommissionRequest $commission, ?User $viewer = null): array
    {
        $data = [
            'uuid' => $commission->uuid,
            'title' => $commission->title,
            'brief' => $commission->brief,
            'reference_media' => $commission->reference_media ?? [],
            'budget_min' => $commission->budget_min,
            'budget_max' => $commission->budget_max,
            'currency' => $commission->currency,
            'deadline' => $commission->deadline?->toDateString(),
            'category' => $commission->category,
            'status' => $commission->status,
            'offers_count' => $commission->offers_count ?? $commission->offers()->count(),
            'client' => $commission->relationLoaded('user') && $commission->user ? $this->userData($commission->user) : null,
            'created_at' => $commission->created_at?->toIso8601String(),
            'is_owner' => $viewer?->id === $commission->user_id,
        ];

        if ($commission->relationLoaded('offers') && ($viewer?->id === $commission->user_id || $viewer !== null)) {
            $data['offers'] = $commission->offers->filter(fn (CommissionOffer $offer) =>
                $viewer->id === $commission->user_id || $offer->creator_id === $viewer->id
            )->map(fn (CommissionOffer $offer) => $this->offerData($offer))->values()->all();
        }

        return $data;
    }

    private function offerData(CommissionOffer $offer): array
    {
        return [
            'uuid' => $offer->uuid,
            'price_cents' => $offer->price_cents,
            'currency' => $offer->currency,
            'message' => $offer->message,
            'delivery_days' => $offer->delivery_days,
            'status' => $offer->status,
            'creator' => $offer->relationLoaded('creator') && $offer->creator ? $this->userData($offer->creator) : null,
            'created_at' => $offer->created_at?->toIso8601String(),
            'request' => $offer->relationLoaded('request') && $offer->request ? [
                'uuid' => $offer->request->uuid,
                'title' => $offer->request->title,
            ] : null,
        ];
    }

    private function orderData(CommissionOrder $order): array
    {
        $order->loadMissing($this->orderRelations());

        return [
            'uuid' => $order->uuid,
            'status' => $order->status,
            'amount_cents' => $order->amount_cents,
            'platform_fee_cents' => $order->platform_fee_cents,
            'request' => [
                'uuid' => $order->request->uuid,
                'title' => $order->request->title,
                'brief' => $order->request->brief,
                'currency' => $order->paymentIntent->currency,
            ],
            'offer' => [
                'message' => $order->offer->message,
                'delivery_days' => $order->offer->delivery_days,
            ],
            'client' => $this->userData($order->client),
            'creator' => $this->userData($order->creator),
            'deliveries' => $order->deliveries->map(fn ($delivery) => [
                'message' => $delivery->message,
                'files' => $delivery->files ?? [],
                'created_at' => $delivery->created_at?->toIso8601String(),
            ])->all(),
            'review' => $order->review ? [
                'rating' => $order->review->rating,
                'comment' => $order->review->comment,
            ] : null,
            'disputes' => $order->disputes->map(fn ($dispute) => [
                'uuid' => $dispute->uuid,
                'status' => $dispute->status,
                'reason' => $dispute->reason,
                'resolution' => $dispute->resolution,
            ])->all(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'accepted_at' => $order->accepted_at?->toIso8601String(),
            'auto_release_at' => $order->auto_release_at?->toIso8601String(),
            'is_client' => $order->client_id === request()->user()?->id,
        ];
    }

    private function orderRelations(): array
    {
        return app(CommissionService::class)->orderRelations();
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'avatar_url' => $user->avatar_url,
        ];
    }
}
