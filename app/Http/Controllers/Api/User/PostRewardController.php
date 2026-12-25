<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostRewardResource;
use App\Models\PostReward;
use Illuminate\Http\Request;

class PostRewardController extends Controller
{
    public function index(Request $request)
    {
        $query = PostReward::query()->with('post')->where('user_id', $request->user()->id)->latest('created_at');
        $paidMinor = (int) PostReward::query()->where('user_id', $request->user()->id)->where('status', 'paid')->sum('amount_minor');
        $items = $query->paginate(20);
        return response()->json([
            'status' => 'success',
            'data' => [
                'totals' => ['paid_minor' => $paidMinor, 'currency' => 'CNY'],
                'items' => PostRewardResource::collection($items->getCollection())->resolve(),
                'pagination' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'total' => $items->total()],
            ],
        ])->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
