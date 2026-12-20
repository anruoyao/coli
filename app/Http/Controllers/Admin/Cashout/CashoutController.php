<?php

namespace App\Http\Controllers\Admin\Cashout;

use App\Enums\Wallet\CashoutStatus;
use App\Http\Controllers\Controller;
use App\Models\Cashout;
use App\Services\Admin\AdminReviews;
use App\Support\Views\Flash;
use Illuminate\Http\Request;

class CashoutController extends Controller
{
    private $filters = [];

    public function index(Request $request)
    {
        $status = $request->string('status')->value;
        $status = in_array($status, array_column(CashoutStatus::cases(), 'value')) ? $status : 'all';

        $this->filters = [
            'search' => $request->string('search')->value,
            'status' => $status,
        ];

        $cashouts = Cashout::with(['user'])->when(($this->filters['status'] != 'all'), function($query) {
            $query->where('status', CashoutStatus::tryFrom($this->filters['status']));
        })->when((! empty($this->filters['search'])), function ($query) {
            $query->where(function($query) {
                $query->where('request_code', 'like', "%{$this->filters['search']}%")
                    ->orWhereHas('user', function($query) {
                        $query->where('first_name', 'like', "%{$this->filters['search']}%")
                            ->orWhere('last_name', 'like', "%{$this->filters['search']}%")
                            ->orWhere('username', 'like', "%{$this->filters['search']}%")
                            ->orWhere('bio', 'like', "%{$this->filters['search']}%")
                            ->orWhere('email', 'like', "%{$this->filters['search']}%");
                    });
            });
        })->latest()->paginate(10);

        return view('admin::cashouts.index.index', [
            'cashouts' => $cashouts,
            'filters' => $this->filters,
        ]);
    }

    public function show(Request $request, int $cashoutId)
    {
        $cashoutData = $this->getCashoutData($cashoutId);

        return view('admin::cashouts.show.index', [
            'cashoutData' => $cashoutData,
        ]);
    }

    public function destroy(int $cashoutId, AdminReviews $reviews)
    {
        return $this->decide($reviews, $cashoutId, 'delete', 'deleted_success');
    }

    public function reject(int $cashoutId, AdminReviews $reviews)
    {
        return $this->decide($reviews, $cashoutId, 'reject', 'rejected_success');
    }

    public function markAsPaid(int $cashoutId, AdminReviews $reviews)
    {
        return $this->decide($reviews, $cashoutId, 'paid', 'marked_as_paid_success');
    }

    private function decide(AdminReviews $reviews, int $id, string $decision, string $message)
    {
        $this->getCashoutData($id);
        if (! $reviews->submit('withdrawal', compact('id', 'decision'))) {
            return back()->with('admin_notice', __('admin/ops_ui.reviews.submitted'));
        }
        $destination = $decision === 'delete' ? redirect()->route('admin.cashouts.index') : redirect()->route('admin.cashouts.show', $id);

        return $destination->with('flashMessage', (new Flash(content: __('admin/flash.cashout.'.$message)))->get());
    }

    private function getCashoutData(int $cashoutId)
    {
        return Cashout::with(['user'])->findOrFail($cashoutId);
    }
}
