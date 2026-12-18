<?php

namespace App\Http\Controllers\Api\User\Chat;

use Throwable;
use App\Models\Chat;
use App\Models\User;
use App\Models\ChatInvite;
use Illuminate\Support\Str;
use App\Enums\Chat\ChatType;
use Illuminate\Http\Request;
use App\Database\Configs\Table;
use App\Enums\Chat\GroupStatus;
use App\Enums\Chat\GroupVisibility;
use App\Enums\Chat\ChatInviteStatus;
use App\Http\Controllers\Controller;
use App\Actions\Chat\DeleteChatAction;
use App\Actions\Chat\DeleteGroupAction;
use App\Actions\Chat\RemoveGroupParticipantsAction;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Http\Resources\User\Chat\GroupResource;
use Illuminate\Auth\Access\AuthorizationException;
use App\Http\Resources\User\User\UserPreviewResource;
use App\Services\Filesystem\Delete\FileDeleteService;
use App\Services\Filesystem\Upload\ImageUploadService;
use App\Http\Resources\User\Chat\ParticipantCollection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\User\Chat\Editor\EditGroupResource;
use App\Traits\Http\Controllers\Api\User\Chat\InteractsWithDraftGroup;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    use SupportsApiResponses,
        AuthorizesRequests,
        InteractsWithDraftGroup;

    public function createDraftGroup()
    {
        $this->fetchOrInitializeDraftGroup();
        
        return $this->responseSuccess([
            'data' => EditGroupResource::make($this->draftGroup)
        ]);
    }

    public function getPendingInvitations(string $chatId)
    {
        if(Str::isUuid($chatId)) {

            $chatData = $this->findGroupWithChatId($chatId);
            
            if($chatData) {
                try {
                    $this->authorize('update', $chatData->group);

                    $pendingInvitations = $chatData->invites()->pending()->with('receiver')->latest()->get();

                    return $this->responseSuccess([
                        'data' => $pendingInvitations->map(function($invite) {
                            return [
                                'id' => $invite->id,
                                'relations' => [
                                    'user' => UserPreviewResource::make($invite->receiver)
                                ],
                                'meta' => [
                                    'time_ago' => $invite->created_at->getTimeAgo()
                                ]
                            ];
                        })
                    ]);
                } catch (AuthorizationException $e) {
                    return $this->responseUnauthorizedError();
                } catch (Throwable $th) {
                    return $this->responseError([
                        'message' => $th->getMessage(),
                    ]);
                }
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function deleteParticipants(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid'],
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer']
        ]);
        
        $chatId = $request->chat_id;
        $participantIds = $request->ids;
        
        $chatData = $this->findGroupWithChatId($chatId);

        if($chatData) {
            try {
                $this->authorize('update', $chatData->group);

                (new RemoveGroupParticipantsAction($chatData))->execute($participantIds);

                return $this->responseSuccess([
                    'data' => null
                ]);
            } catch (AuthorizationException $e) {
                return $this->responseUnauthorizedError();
            } catch (Throwable $th) {
                return $this->responseError([
                    'message' => $th->getMessage(),
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function deleteGroup(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid']
        ]);
        
        $chatId = $request->chat_id;
        
        $chatData = $this->findGroupWithChatId($chatId);

        if($chatData) {
            try {
                $this->authorize('delete', $chatData->group);

                (new DeleteGroupAction($chatData->group))->execute();

                (new DeleteChatAction($chatData))->execute();

                return $this->responseSuccess([
                    'data' => null
                ]);
            } catch (AuthorizationException $e) {
                return $this->responseUnauthorizedError();
            } catch (Throwable $th) {
                return $this->responseError([
                    'message' => $th->getMessage(),
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function inviteParticipants(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid'],
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer']
        ]);
        
        $chatId = $request->chat_id;
        $participantIds = $request->ids;
        
        $chatData = $this->findGroupWithChatId($chatId);

        if($chatData) {
            try {
                $this->authorize('update', $chatData->group);

                $sender = me();
                $invitees = User::excludeSelf()->active()->whereIn('id', $participantIds)->whereNotIn('id', function ($query) use ($chatData) {
                    $query->select('user_id')->from(Table::CHAT_PARTICIPANTS)->where('chat_id', $chatData->id);
                })->whereNotIn('id', function ($query) use ($chatData) {
                    // Do not invite users who have already been invited to the group.
                    $query->select('receiver_id')->from(Table::CHAT_INVITES)->where('chat_id', $chatData->id);
                })->with(['permitSettings'])->get();

                $inviteeIds = $invitees->modelKeys();
                $hasBlockedRecipient = DB::table(Table::BLOCKS)
                    ->where(fn ($query) => $query->where('blocker_id', $sender->id)->whereIn('blocked_id', $inviteeIds))
                    ->orWhere(fn ($query) => $query->where('blocked_id', $sender->id)->whereIn('blocker_id', $inviteeIds))
                    ->exists();

                // IDs supplied directly must still honor blocks and the recipient's invite permit.
                // Reject the batch without revealing a blocked or search-hidden username.
                if ($hasBlockedRecipient || $invitees->contains(fn (User $invitee) => ! $this->permitsGroupInvite($sender, $invitee))) {
                    return $this->responseError([
                        'message' => __('errors.unauthorized', [], $sender->language),
                    ], 403);
                }

                $invitees->each(function ($invitee) use ($chatData) {
                    ChatInvite::create([
                        'chat_id' => $chatData->id,
                        'receiver_id' => $invitee->id,
                        'sender_id' => me()->id,
                        'status' => ChatInviteStatus::PENDING,
                        'expires_at' => now()->addDays(config('chat.group.invite_expire_days')),
                    ]);
                });

                return $this->responseSuccess([
                    'data' => null
                ]);
            } catch (AuthorizationException $e) {
                return $this->responseUnauthorizedError();
            } catch (Throwable $th) {
                return $this->responseError([
                    'message' => $th->getMessage(),
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function acceptInvite(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid']
        ]);

        $chatData = $this->findGroupWithChatId($request->chat_id);

        if($chatData) {
            $accepted = DB::transaction(function () use ($chatData) {
                $invitationData = $chatData->invites()->pending()->where('receiver_id', me()->id)->lockForUpdate()->first();

                if (! $invitationData) {
                    return false;
                }

                if (! $chatData->isParticipant(me()->id)) {
                    $chatData->addParticipant(me()->id);
                }

                $chatData->invites()->where('receiver_id', me()->id)->delete();

                return true;
            });

            if ($accepted) {
                return $this->responseSuccess(['data' => null]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $request->chat_id);
    }

    public function declineInvitation(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid']
        ]);

        $chatData = $this->findGroupWithChatId($request->chat_id);

        if($chatData && $chatData->invites()->pending()->where('receiver_id', me()->id)->update([
            'status' => ChatInviteStatus::DECLINED
        ])) {

            return $this->responseSuccess([
                'data' => null
            ]);
        }

        return $this->responseResourceNotFoundError('Chat', $request->chat_id);
    }

    public function leaveGroup(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid']
        ]);

        $chatData = $this->findGroupWithChatId($request->chat_id);

        if($chatData) {            
            try {
                $this->authorize('leave', $chatData->group);

                $participantIds = $chatData->participants()->where('user_id', me()->id)->pluck('id')->all();
                (new RemoveGroupParticipantsAction($chatData))->execute($participantIds);

                return $this->responseSuccess([
                    'data' => null
                ]);
            } catch (AuthorizationException $e) {
                return $this->responseUnauthorizedError();
            } catch (Throwable $th) {
                return $this->responseError([
                    'message' => $th->getMessage(),
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $request->chat_id);
    }

    public function searchInvitees(Request $request)
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'uuid'],
            'query' => ['nullable', 'string', 'min:1', 'max:255'],
        ]);

        $chatData = $this->findGroupWithChatId($request->chat_id);

        $searchKeyword = e($request->get('query'));

        if($chatData) {
            try {
                $this->authorize('update', $chatData->group);
            } catch (AuthorizationException $e) {
                return $this->responseUnauthorizedError();
            }

            $sender = me();
            $invitees = User::active()->excludeSelf()
                ->whereDoesntHave('privacySettings', fn ($query) => $query->where('search_privacy', true))
                ->whereNotIn('id', DB::table(Table::BLOCKS)->select('blocked_id')->where('blocker_id', $sender->id))
                ->whereNotIn('id', DB::table(Table::BLOCKS)->select('blocker_id')->where('blocked_id', $sender->id))
                ->whereNotIn('id', function ($query) use ($chatData) {
                    $query->select('user_id')->from(Table::CHAT_PARTICIPANTS)->where('chat_id', $chatData->id);
                })->whereNotIn('id', function ($query) use ($chatData) {
                    // Do not show users who have already been invited to the group.
                    $query->select('receiver_id')->from(Table::CHAT_INVITES)->where('chat_id', $chatData->id);
                })->when(! empty($searchKeyword), function ($query) use ($searchKeyword) {
                    $query->where(function ($query) use ($searchKeyword) {
                        $query->whereLike('username', "%{$searchKeyword}%")
                            ->orWhereLike('first_name', "%{$searchKeyword}%")
                            ->orWhereLike('caption', "%{$searchKeyword}%")
                            ->orWhereLike('bio', "%{$searchKeyword}%")
                            ->orWhereLike('last_name', "%{$searchKeyword}%");
                    });
                })->with(['permitSettings'])->limit(50)->get();

            return $this->responseSuccess([
                'data' => $invitees->map(function (User $invitee) use ($sender) {
                    return [
                        'id' => $invitee->id,
                        'meta' => [
                            'can_invite' => $this->permitsGroupInvite($sender, $invitee),
                        ],
                        'relations' => [
                            'user' => UserPreviewResource::make($invitee, [
                                'last_active' => [
                                    'online' => $invitee->isOnline(),
                                    'timestamp' => $invitee->getLastActive()->getTimestamp(),
                                    'time_ago' => $invitee->getLastActive()->getTimeAgo()
                                ]
                            ])
                        ]
                    ];
                })
            ]);
        }

        return $this->responseResourceNotFoundError('Chat', $request->chat_id);
    }

    private function permitsGroupInvite(User $sender, User $invitee): bool
    {
        return $invitee->permitSettings?->group_invites->allows($sender, $invitee) ?? true;
    }

    public function showGroup(string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = $this->findGroupWithChatId($chatId);

            if($chatData && me()->can('view', $chatData->group)) {
                return $this->responseSuccess([
                    'data' => GroupResource::make($chatData->group)
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function editGroup(string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = $this->findGroupWithChatId($chatId);

            if($chatData) {
                try {
                    $this->authorize('edit', $chatData->group);
                                        
                    return $this->responseSuccess([
                        'data' => EditGroupResource::make($chatData->group)
                    ]);
                    
                } catch (AuthorizationException $e) {
                    return $this->responseUnauthorizedError();
                }
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function updateGroup(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'visibility' => ['required', 'boolean'],
            'chat_id' => ['required', 'string','uuid'],
            'description' => ['nullable', 'string', 'max:240'],
        ]);

        $chatData = $this->findGroupWithChatId($request->chat_id);

        if(! $chatData) {
            return $this->responseResourceNotFoundError('Chat', $request->chat_id);
        }

        $this->authorize('update', $chatData->group);

        $groupData = $chatData->group;

        $groupData->update([
            'name' => e($request->name),
            'visibility' => $request->visibility ? GroupVisibility::PUBLIC : GroupVisibility::HIDDEN,
            'status' => GroupStatus::ACTIVE,
            'description' => empty($request->description) ? '' : $request->description
        ]);

        $chatData->update([
            'last_activity' => now(),
        ]);

        return $this->responseSuccess([
            'data' => EditGroupResource::make($groupData->refresh())
        ]);
    }

    public function updateGroupAvatar(Request $request)
    {
        $request->validate([
            'avatar_file' => [
                'required',
                'image',
                config('user.validation.avatar.mimes'),
                config('user.validation.avatar.max')
            ],
            'chat_id' => ['required', 'string','uuid']
        ]);

        $chatData = $this->findGroupWithChatId($request->chat_id);

        if(! $chatData) {
            return $this->responseResourceNotFoundError('Chat', $request->chat_id);
        }

        $this->authorize('update', $chatData->group);

        $groupData = $chatData->group;

        $imageUploadService = app(ImageUploadService::class);

        $fileDeleteService = app(FileDeleteService::class);

        $imageData = $imageUploadService->load($request->avatar_file->getRealPath())
            ->setStorageDisk(static_storage_disk())
            ->setNamespace('uploads/groups/avatars')
            ->crop(config('user.avatar_config.crop_size'), config('user.avatar_config.crop_size'))
            ->compress(config('user.avatar_config.compress_rate'))
            ->upload();

        if(! empty($imageData)) {
            if(! $groupData->hasDefaultAvatar() && ! empty($groupData->avatar)) {
                $fileDeleteService->setStorageDisk(static_storage_disk())->deleteFile($groupData->avatar);
            }

            $groupData->update([
                'avatar' => $imageData['image_path']
            ]);

            return $this->responseSuccess([
                'data' => [
                    'avatar_url' => storage_url($imageData['image_path'], static_storage_disk())
                ]
            ]);
        }

        return $this->responseError([
            'message' => __('api/error.group_avatar_update_failed')
        ]);
    }

    private function findGroupWithChatId(string $chatId)
    {
        return Chat::where('chat_id', $chatId)->where('type', ChatType::GROUP)
            ->whereHas('group')->with('group')->first();
    }

    public function getGroupParticipants(string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = $this->findGroupWithChatId($chatId);

            if($chatData && me()->can('view', $chatData->group)) {
                // TODO: Remove this limit and make it loadable by cursor id from client side.
                // Improve it in future.

                $chatParticipants = $chatData->participants()->with('user')->take(2000)->get();

                $chatParticipants->each(function($p) use ($chatData) {
                    if($p->user->id === $chatData->group->user_id) {
                        $p->is_group_admin = true;
                    }
                });
    
                return $this->responseSuccess([
                    'data' => ParticipantCollection::make($chatParticipants)
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function getGroupRecentJoins(string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = $this->findGroupWithChatId($chatId);

            if($chatData && me()->can('view', $chatData->group)) {
                $chatParticipants = $chatData->participants()->with('user')->take(16)
                ->orderBy('joined_at', 'desc')->get();
    
                return $this->responseSuccess([
                    'data' => ParticipantCollection::make($chatParticipants)
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }
}
