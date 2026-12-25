<?php

namespace App\Http\Controllers\Admin\Cashout;

use App\Http\Controllers\Controller;
use App\Models\CreatorWithdrawal;
use App\Services\Admin\AdminReviews;
use App\Services\Admin\WithdrawalOperations;
use Illuminate\Http\Request;

class CreatorCashoutController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->value();
        abort_unless($status === '' || in_array($status, ['pending', 'paid', 'rejected'], true), 422);
        $withdrawals = CreatorWithdrawal::query()->with('user')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()->paginate(20)->withQueryString();
        return view('admin::cashouts.creators.index', compact('withdrawals', 'status'));
    }

    public function show(int $withdrawal, AdminReviews $reviews)
    {
        $withdrawal = CreatorWithdrawal::query()->with('user', 'reviewer')->findOrFail($withdrawal);
        $pendingReviewId = $withdrawal->status === 'pending' ? $reviews->pendingCreatorWithdrawalReview($withdrawal->id) : null;

        return response()->view('admin::cashouts.creators.show', compact('withdrawal', 'pendingReviewId'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function qr(int $withdrawal, WithdrawalOperations $operations)
    {
        abort_unless(request()->user()->can('admin.finance.view'), 403);
        $response = response()->file($operations->creatorQrPath($withdrawal));
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->setMaxAge(0);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    public function reject(Request $request, int $withdrawal, AdminReviews $reviews)
    {
        abort_unless($request->user()->can('admin.finance.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);
        $applied = $reviews->submit('creator_withdrawal', ['id' => $withdrawal, 'decision' => 'reject', 'reason' => $data['reason']]);

        return redirect()->route('admin.cashouts.creators.show', $withdrawal)
            ->with('status', $applied ? '申请已拒绝，金额已退回作者钱包。' : '决定已提交，等待另一位财务管理员复核。');
    }

    public function paid(Request $request, int $withdrawal, AdminReviews $reviews)
    {
        abort_unless($request->user()->can('admin.finance.manage'), 403);
        $data = $request->validate([
            'recipient_verified' => ['required', 'accepted'],
            'payment_reference' => ['required', 'string', 'max:190'],
        ]);
        $applied = $reviews->submit('creator_withdrawal', ['id' => $withdrawal, 'decision' => 'paid', 'reference' => $data['payment_reference']]);

        return redirect()->route('admin.cashouts.creators.show', $withdrawal)
            ->with('status', $applied ? '已记录人工付款。' : '决定已提交，等待另一位财务管理员复核。');
    }
}
