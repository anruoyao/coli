<?php

namespace App\Http\Controllers\Admin\Commissions;

use App\Http\Controllers\Controller;
use App\Models\CommissionDispute;
use App\Models\CommissionOrder;
use App\Services\Commissions\CommissionService;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommissionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->value() ?: 'disputed';
        abort_unless(in_array($status, ['all', 'disputed', 'open', 'pending', 'resolved'], true), 422);

        $orders = CommissionOrder::with([
            'request', 'client:id,username', 'creator:id,username', 'disputes' => fn ($query) => $query->latest(),
        ])->when($status !== 'all', function ($query) use ($status) {
            if ($status === 'disputed') {
                $query->where('status', 'disputed');
            } else {
                $query->whereHas('disputes', fn ($disputes) => $disputes->where('status', $status));
            }
        })->latest()->paginate(20)->withQueryString();

        return view('apps.mpa.admin.commissions.index', compact('orders', 'status'));
    }

    public function show(string $uuid)
    {
        $order = CommissionOrder::with([
            'request', 'offer', 'client:id,username', 'creator:id,username', 'paymentIntent.refunds',
            'deliveries', 'disputes.opener:id,username', 'disputes.resolver:id,username', 'review',
        ])->where('uuid', $uuid)->firstOrFail();

        return view('apps.mpa.admin.commissions.show', compact('order'));
    }

    public function resolve(Request $request, int $disputeId, CommissionService $commissions)
    {
        $data = $request->validate([
            'release_amount_cents' => ['required', 'integer', 'min:0'],
            'resolution' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $dispute = CommissionDispute::with('order.paymentIntent')->findOrFail($disputeId);
        abort_unless($request->user()->can('admin.finance.manage'), 403);
        if ($data['release_amount_cents'] > $dispute->order->amount_cents) {
            throw ValidationException::withMessages(['release_amount_cents' => __('admin/trade_ui.commissions.release_limit')]);
        }

        $commissions->resolveDispute(
            $request->user(),
            $dispute,
            (int) $data['release_amount_cents'],
            $data['resolution'],
        );

        AdminAudit::record('commissions', 'dispute_resolution_submitted', 'commission_order', $dispute->order_id, [
            'dispute_uuid' => $dispute->uuid,
            'release_gross_cents' => (int) $data['release_amount_cents'],
            'resolution' => $data['resolution'],
        ]);

        return back()->with('status', __('admin/trade_ui.commissions.resolution_submitted'));
    }
}
