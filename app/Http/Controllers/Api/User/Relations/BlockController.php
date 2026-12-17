<?php

namespace App\Http\Controllers\Api\User\Relations;

use App\Constants\Relationship;
use App\Http\Controllers\Controller;
use App\Http\Resources\User\Relation\BlockResource;
use App\Models\Block;
use App\Models\User;
use App\Services\Relations\BlockService;
use App\Traits\Http\Api\SupportsApiResponses;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlockController extends Controller
{
    use SupportsApiResponses;

    public function blockUser(Request $request)
    {
        $request->validate([
            'blocked_id' => ['required', 'integer'],
            'blocking' => ['sometimes', 'required', 'boolean'],
        ]);

        $blockedId = $request->integer('blocked_id', 0);
        $blockedData = User::activeById($blockedId)->first();

        if(! $blockedData) {
            return $this->responseResourceNotFoundError('User', $blockedId);
        }

        $blocker = me();
        $desired = $request->has('blocking') ? $request->boolean('blocking') : null;

        try {
            $blocking = DB::transaction(function () use ($blocker, $blockedData, $desired): bool {
                // Serialize writes for this pair, including the mute and unfollow side effects.
                User::whereKey([$blocker->id, $blockedData->id])->orderBy('id')->lockForUpdate()->get(['id']);

                $blockService = new BlockService($blocker, $blockedData);
                $isBlocked = $blockService->isBlocked();
                $next = $desired ?? ! $isBlocked;

                if ($next && ! $isBlocked) {
                    $blockService->block();
                } elseif (! $next && $isBlocked) {
                    $blockService->unblock();
                }

                return $next;
            }, 3);

            return $this->responseSuccess([
                'data' => [
                    'relationship' => [
                        Relationship::BLOCK_GROUP => [
                            Relationship::BLOCKING => $blocking
                        ]
                    ]
                ]
            ]);
        } catch (Exception $e) {
            return $this->responseValidationError([
                'message' => $e->getMessage(),
                'errors' => [
                    'blocked_id' => [$e->getMessage()]
                ]
            ]);
        }
    }

    public function getBlockedUsers(Request $request)
    {
        $blockedUsers = Block::where('blocker_id', me()->id)->with('blocked')->get();

        return $this->responseSuccess([
            'data' => $blockedUsers->map(function ($block) {
                return BlockResource::make($block);
            })->toArray()
        ]);
    }
}
