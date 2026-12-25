<?php

namespace App\Http\Controllers\Admin\Payment;

use App\Enums\Payment\IntentStatus;
use App\Enums\Payment\RefundStatus;
use App\Http\Controllers\Controller;
use App\Models\PaymentIntent;
use App\Models\PaymentWebhookEvent;
use App\Services\Admin\AdminAudit;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\MinorAmount;
use App\Services\Payment\PaymentService;
use App\Settings\Acquiring\GatewaySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentIntentController extends Controller
{
    public function index(Request $request, GatewayManager $gateways)
    {
        $definitions = $gateways->capabilities();
        $filters = $request->validate([
            'gateway' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', Rule::enum(IntentStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'min_amount' => ['nullable', 'integer', 'min:0', 'max:'.MinorAmount::WALLET_MAX],
            'max_amount' => ['nullable', 'integer', 'min:0', 'max:'.MinorAmount::WALLET_MAX],
        ]);
        $intents = PaymentIntent::with('user')
            ->when(isset($filters['gateway']), fn ($query) => $query->where('gateway', $filters['gateway']))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(isset($filters['from']), fn ($query) => $query->where('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($query) => $query->where('created_at', '<', \Illuminate\Support\Carbon::parse($filters['to'])->addDay()))
            ->when(isset($filters['min_amount']), fn ($query) => $query->where('amount', '>=', $filters['min_amount']))
            ->when(isset($filters['max_amount']), fn ($query) => $query->where('amount', '<=', $filters['max_amount']))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin::payments.intents.index', compact('intents', 'filters', 'definitions'));
    }

    public function show(PaymentIntent $intent, GatewayManager $gateways)
    {
        $intent->load('user');
        try {
            $caps = $gateways->driver($intent->gateway)->capabilities();
            $canRefund = $caps->configured && $caps->refunds
                && in_array($intent->status, [IntentStatus::Succeeded, IntentStatus::PartiallyRefunded], true);
        } catch (UnsupportedGatewayException) {
            $canRefund = false;
        }

        return view('admin::payments.intents.show', [
            'intent' => $intent,
            'refunds' => $intent->refunds()->latest('id')->paginate(15, pageName: 'refund_page'),
            'events' => $intent->webhookEvents()->latest('id')->paginate(15, pageName: 'event_page'),
            'canRefund' => $canRefund,
        ]);
    }

    public function confirmRefund(Request $request, PaymentIntent $intent)
    {
        $input = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.MinorAmount::WALLET_MAX],
            'reason' => ['required', 'string', 'max:120'],
        ]);
        $token = Crypt::encrypt([
            'intent' => $intent->id, 'admin' => $request->user()->id,
            'amount' => (int) $input['amount'], 'reason' => $input['reason'],
            'operation' => (string) Str::uuid(), 'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return view('admin::payments.intents.confirm-refund', compact('intent', 'token', 'input'));
    }

    public function refund(Request $request, PaymentIntent $intent, PaymentService $payments)
    {
        $validated = $request->validate(['token' => ['required', 'string', 'max:4096']]);
        try {
            $operation = Crypt::decrypt($validated['token']);
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            abort(403);
        }
        abort_unless(($operation['intent'] ?? null) === $intent->id && $operation['admin'] === $request->user()->id
            && $operation['expires'] >= now()->timestamp, 403);

        AdminAudit::record('payments', 'refund_requested', 'payment_intent', $intent->id, [
            'operation_id' => $operation['operation'], 'amount' => $operation['amount'], 'reason' => $operation['reason'],
        ]);
        try {
            $refund = $payments->refund($intent, $operation['amount'], $operation['reason'], $operation['operation']);
        } catch (PaymentOperationException|GatewayNotConfiguredException|UnsupportedGatewayException $e) {
            AdminAudit::record('payments', 'refund_rejected', 'payment_intent', $intent->id, [
                'operation_id' => $operation['operation'], 'reason' => $e->getMessage(),
            ]);

            return redirect()->route('admin.payments.intents.show', $intent->uuid)->withErrors(['refund' => $e->getMessage()]);
        }
        AdminAudit::record('payments', 'refund_recorded', 'payment_intent', $intent->id, [
            'operation_id' => $refund->operation_id, 'refund_id' => $refund->id, 'status' => $refund->status->value,
        ]);

        return redirect()->route('admin.payments.intents.show', $intent->uuid)->with('payment_status', match ($refund->status) {
            RefundStatus::Succeeded => '退款已完成。',
            RefundStatus::Failed => '退款失败，预扣金额已退回钱包。',
            RefundStatus::Pending => '退款待确认，请查看退款状态。',
        });
    }

    public function gateways(GatewayManager $gateways)
    {
        $definitions = $gateways->capabilities();
        $recent = [];
        foreach (array_keys($definitions) as $gateway) {
            $recent[$gateway] = PaymentWebhookEvent::where('gateway', $gateway)->latest('id')->limit(3)->get();
        }
        $default = $gateways->defaultName();
        $override = app(GatewaySettings::class)->default_gateway;

        return view('admin::payments.intents.gateways', compact('definitions', 'recent', 'default', 'override'));
    }

    public function updateDefault(Request $request, GatewayManager $gateways, GatewaySettings $settings)
    {
        $input = $request->validate(['gateway' => ['present', 'nullable', 'string', 'max:64']]);
        $name = $input['gateway'] ?: null;
        if ($name !== null && (! array_key_exists($name, $gateways->capabilities()) || ! $gateways->acceptsNewPayments($name))) {
            throw ValidationException::withMessages(['gateway' => '请选择已配置且支持人民币的网关。']);
        }
        DB::transaction(function () use ($settings, $name) {
            $before = $settings->default_gateway;
            $settings->default_gateway = $name;
            $settings->save();
            AdminAudit::record('payments', 'default_gateway_updated', changes: ['before' => $before, 'after' => $name]);
        });

        return redirect()->route('admin.payments.gateways')->with('payment_status', '默认网关已保存。');
    }
}
