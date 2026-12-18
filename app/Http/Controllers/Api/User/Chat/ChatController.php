<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Api\User\Chat;

use App\Actions\Chat\MessageGlobalDeleteAction;
use App\Actions\Chat\MessagesLocalDeleteAction;
use App\Constants\Relationship;
use App\Database\Configs\Table;
use App\Enums\Chat\ChatType;
use App\Enums\User\UserStatus;
use App\Events\User\Chat\MessageDeletedEvent;
use App\Events\User\Chat\MessageReadEvent;
use App\Events\User\Chat\MessageReceivedEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\User\Chat\ChatCollection;
use App\Http\Resources\User\Chat\MessageCollection;
use App\Http\Resources\User\Chat\ParticipantCollection;
use App\Http\Resources\User\Chat\RequestCollection;
use App\Http\Resources\User\Overview\UserOverviewResource;
use App\Http\Resources\User\Timeline\ReactionCollection;
use App\Http\Resources\User\User\UserPreviewResource;
use App\Models\Chat;
use App\Models\ChatInvite;
use App\Models\HiddenChat;
use App\Models\JobListing;
use App\Models\Message;
use App\Models\Product;
use App\Models\StoryFrame;
use App\Models\User;
use App\Notifications\User\Chat\MessageReceivedNotification;
use App\Rules\X\XRule;
use App\Services\Reaction\ReactionService;
use App\Services\Relations\BlockService;
use App\Services\Relations\FollowService;
use App\Support\Num;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Traits\Http\Controllers\Api\User\Chat\WithMediaUpload;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ChatController extends Controller
{
    use SupportsApiResponses,
        WithMediaUpload,
        AuthorizesRequests;

    private const MESSAGE_PAGE_SIZE = 30;

    public function getChats()
    {
        $chatsHistory = Chat::chatsHistory()->with(['interlocutor', 'group', 'lastMessage'])
            ->latest('last_activity')->orderByDesc('id')->get();

        return $this->responseSuccess([
            'data' => ChatCollection::make($chatsHistory)
        ]);
    }

    public function getArchive()
    {
        $chatsHistory = Chat::chatsArchive()->with(['interlocutor', 'group', 'lastMessage'])
            ->latest('last_activity')->orderByDesc('id')->get();

        return $this->responseSuccess([
            'data' => ChatCollection::make($chatsHistory)
        ]);
    }

    public function getChatRequests()
    {
        $chatRequests = ChatInvite::pending()->where('receiver_id', me()->id)->with(['sender', 'chat.group'])->get();

        return $this->responseSuccess([
            'data' => RequestCollection::make($chatRequests)
        ]);
    }

    public function getChatRequestsCount()
    {
        $count = ChatInvite::pending()->where('receiver_id', me()->id)->count();

        return $this->responseSuccess([
            'data' => [
                'count' => $count,
            ]
        ]);
    }

    public function getUnreadCount()
    {
        $unreadCount = Chat::participatedChats()->get()->sum(fn (Chat $chat) => $chat->getUnreadMessagesCount());

        return $this->responseSuccess([
            'data' => [
                'formatted' => Num::abbreviate($unreadCount),
                'raw' => $unreadCount
            ]
        ]);
    }

    public function markAsRead(Request $request, string $chatId)
    {
        if(Str::isUuid($chatId)) {

            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $validated = $request->validate(['through_id' => ['sometimes', 'required', 'integer', 'min:1']]);
                $userParticipant = $chatData->participants()->where('user_id', me()->id)->first();
                $visibleMessages = $chatData->messages()->excludeDeleted();

                if (isset($validated['through_id'])) {
                    // Do not mark messages arriving after the caller's rendered history as read.
                    $throughId = (int) $validated['through_id'];
                    $lastMessageData = $visibleMessages->find($throughId, ['id']);
                    if (! $lastMessageData) {
                        return $this->responseResourceNotFoundError('Message', $throughId);
                    }
                } else {
                    // Legacy callers may still read through the latest visible message.
                    $lastMessageData = $visibleMessages->latest('id')->first(['id']);
                }
                $statusUpdated = false;

                if($lastMessageData && $userParticipant) {
                    $statusUpdated = $userParticipant->markReadThrough($lastMessageData->id);

                    if($statusUpdated) {
                        try {
                            event(new MessageReadEvent([
                                'chat_uuid' => $chatId,
                                'user_id' => me()->id,
                                'last_read_message_id' => $lastMessageData->id
                            ]));
                        } catch (Throwable $th) {
                            // Pass
                        }
                    }
                }

                return $this->responseSuccess([
                    'data' => [
                        'status_updated' => $statusUpdated
                    ]
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function getChatParticipants(string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $chatParticipants = $chatData->participants()->with('user:id,first_name,last_name,username,avatar,caption,last_active,verified')->take(7)->get();

                return $this->responseSuccess([
                    'data' => ParticipantCollection::make($chatParticipants)
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function getChatMessages(Request $request, string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $request->validate(['before_id' => ['nullable', 'integer', 'min:1']]);

                // IDs are monotonic in send order, unlike second-resolution timestamps.
                // Use the same key for both ordering and the cursor so pages cannot overlap.
                $chatMessages = $chatData->messages()->excludeDeleted()
                    ->when($request->filled('before_id'), fn ($query) => $query->where('id', '<', $request->integer('before_id')))
                    ->with([
                        'reactions',
                        'media',
                        'participant',
                        'user:id,first_name,last_name,username,avatar,verified',
                        'parent' => fn ($query) => $query->excludeDeleted()->with([
                            'user:id,first_name,last_name,username,verified', 'participant', 'media',
                        ]),
                        'linkSnapshot',
                    ])->orderByDesc('id')->take(self::MESSAGE_PAGE_SIZE + 1)->get();

                $hasMore = $chatMessages->count() > self::MESSAGE_PAGE_SIZE;
                $page = $chatMessages->take(self::MESSAGE_PAGE_SIZE)->reverse()->values();

                return $this->responseSuccess([
                    'data' => MessageCollection::make($page),
                    'meta' => [
                        'has_more' => $hasMore,
                        'next_before_id' => $hasMore ? $page->first()->id : null,
                    ],
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function searchRecipients(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'max:100']]);
        $keyword = trim(ltrim(trim($validated['q']), '@'));
        validator(['q' => $keyword], ['q' => ['required', 'string', 'max:100']])->validate();

        // Escape SQL LIKE metacharacters so a literal search cannot accidentally match everyone.
        $escapedKeyword = addcslashes($keyword, '\\%_');
        $pattern = '%'.$escapedKeyword.'%';

        $recipients = User::active()->excludeSelf()
            ->whereDoesntHave('privacySettings', fn ($query) => $query->where('search_privacy', true))
            ->whereNotIn('id', DB::table(Table::BLOCKS)->select('blocked_id')->where('blocker_id', me()->id))
            ->whereNotIn('id', DB::table(Table::BLOCKS)->select('blocker_id')->where('blocked_id', me()->id))
            ->where(function ($query) use ($pattern) {
                $query->whereLike('username', $pattern)
                    ->orWhereLike('first_name', $pattern)
                    ->orWhereLike('last_name', $pattern)
                    ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", [$pattern]);
            })
            ->with('permitSettings')
            ->orderByRaw('CASE WHEN username = ? THEN 0 WHEN username LIKE ? THEN 1 ELSE 2 END', [$keyword, $escapedKeyword.'%'])
            ->orderBy('first_name')->orderBy('last_name')->orderBy('username')->orderBy('id')
            ->limit(30)->get();

        return $this->responseSuccess([
            'data' => $recipients->map(fn (User $recipient) => UserPreviewResource::make($recipient, [
                'meta' => ['can_message' => $recipient->permitSettings?->direct_messages->allows(me(), $recipient) ?? true],
            ])),
        ]);
    }

    public function createChat(Request $request)
    {
        $userId = $request->integer('user_id');

        $userData = User::active()->excludeSelf()->find($userId);

        if(empty($userData)) {
            return $this->responseResourceNotFoundError('User', $userId);
        }
        else {
            // 私信隐私校验：对方「谁能私信我」设置不允许时不允许发起新会话（已有会话不受影响）
            if( ! $this->canDirectMessage($userData)) {
                return $this->directMessageDeniedResponse($userData);
            }

            $chatData = $this->initiateChat($userId);

            return $this->responseSuccess([
                'data' => [
                    'chat_id' => $chatData->chat_id
                ]
            ]);
        }
    }

    public function launchChat(Request $request)
    {
        $userId = $request->integer('user_id');

        $userData = User::active()->excludeSelf()->find($userId);

        if(empty($userData)) {
            return $this->responseResourceNotFoundError('User', $userId);
        }
        else {
            // 私信隐私校验（与 createChat 一致）
            if( ! $this->canDirectMessage($userData)) {
                return $this->directMessageDeniedResponse($userData);
            }

            $chatData = $this->initiateChat($userId);

            return $this->responseSuccess([
                'data' => [
                    'interlocutor' => UserOverviewResource::make($userData),
                    'chat_id' => $chatData->chat_id,
                    'validation_rules' => [
                        'content' => config('chat.message.validation.content')
                    ]
                ]
            ]);
        }

    }

    public function getChatData(Request $request, string $chatId)
    {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $participantsCount = $chatData->participants()->count();
                $isParticipant = $chatData->isParticipant(me()->id);

                $chatInfo = [
                    'type' => $chatData->type->value,
                    'is_group' => $chatData->type->isGroup(),
                    'chat_id' => $chatData->chat_id,
                    'meta' => [
                        'is_participant' => $isParticipant,
                        'is_archived' => $chatData->isArchived(me()->id),
                        'permissions' => ['can_send_message' => $isParticipant],
                    ],
                    'date' => [
                        'timestamp' => $chatData->created_at->getTimestamp(),
                        'iso' => $chatData->created_at->getIso(),
                    ],
                    'chat_info' => [
                        'participants_count' => [
                            'raw' => $participantsCount,
                            'formatted' => Num::abbreviate($participantsCount)
                        ],
                        'verified' => false,
                    ],
                    'relations' => [
                        'participants' => []
                    ]
                ];

                // Check if the user is a participant and the chat is a direct chat.

                if ($chatData->type == ChatType::DIRECT) {
                    $interlocutorData = $chatData->interlocutor;

                    $interlocutorData = (empty($interlocutorData)) ? null : $interlocutorData->user;

                    $chatInfo['relations']['participants'] = $chatData
                        ->participants()
                        ->whereNot('user_id', me()->id)
                        ->select([
                            'user_id',
                            'last_read_message_id',
                            'last_read_at',
                        ])->get()->toArray();

                    $blockedAny = $interlocutorData && $this->isBlockedAny($interlocutorData);
                    $unavailable = ! $interlocutorData || $blockedAny;

                    $chatInfo['meta']['permissions']['can_send_message'] = $this->canDirectMessage($interlocutorData);
                    $chatInfo['chat_info']['id'] = $interlocutorData?->id ?? 0;
                    $chatInfo['chat_info']['name'] = $interlocutorData?->name ?? 'Deleted Account';
                    $chatInfo['chat_info']['username'] = $interlocutorData?->username;
                    $chatInfo['chat_info']['avatar_url'] = $unavailable ? asset(config('user.avatar')) : $interlocutorData->avatar_url;
                    $chatInfo['chat_info']['description'] = $unavailable ? null : $interlocutorData->bio;
                    // Retain the legacy key as well for existing clients.
                    $chatInfo['chatInfo']['description'] = $chatInfo['chat_info']['description'];
                    $chatInfo['chat_info']['verified'] = $interlocutorData?->isVerified() ?? false;

                    $chatInfo['chat_info']['followers_count'] = $unavailable ? null : [
                        'raw' => $interlocutorData->followers_count,
                        'formatted' => Num::abbreviate($interlocutorData->followers_count)
                    ];

                    $chatInfo['chat_info']['last_active'] = ($unavailable || empty($interlocutorData->last_active)) ? null : [
                        'raw' => $interlocutorData->getLastActive()->getTimestamp(),
                        'formatted' => $interlocutorData->getLastActive()->getCalendar()
                    ];

                    $chatInfo['chat_info']['meta'] = [
                        'relationship' => [
                            Relationship::FOLLOW_GROUP => [
                                Relationship::FOLLOWED_BY => $unavailable ? false : (new FollowService($interlocutorData, me()))->isFollowing(),
                            ],
                            Relationship::BLOCK_GROUP => [
                                Relationship::BLOCKING => $unavailable
                            ],
                        ]
                    ];
                }

                else if ($chatData->type == ChatType::GROUP) {
                    $groupData = $chatData->group;

                    $chatInfo['chat_info']['id'] = $groupData->id;
                    $chatInfo['chat_info']['name'] = $groupData->name;
                    $chatInfo['chat_info']['avatar_url'] = $groupData->avatar_url;
                    $chatInfo['chat_info']['verified'] = $groupData->isVerified();
                    $chatInfo['chat_info']['description'] = $groupData->description;
                }

                return $this->responseSuccess([
                    'data' => $chatInfo
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function sendMessage(Request $request)
    {
        // 聊天媒体仅支持图片（录音/录像已下线），直接使用后台配置的图片大小限制（KB）
        $mediaMax = config('upload.image.max');

        $validator = Validator::make([
            'chat_id' => $request->get('chat_id'),
            'content' => $request->get('content'),
            'parent_id' => $request->get('parent_id'),
            'media_type' => $request->get('media_type'),
            'media' => $request->file('media'),
            'media_duration' => $request->get('media_duration'),
        ], [
            'chat_id' => ['required', 'uuid'],
            'parent_id' => ['nullable', 'integer'],
            'content' => ['nullable', 'required_without:media', 'string', 'min:1', XRule::join('max', config('chat.message.validation.content.max'))],
            'media_type' => ['nullable', 'required_with:media', 'string', Rule::in(config('chat.validation.message.media_type.types'))],
            // 图片消息无需时长字段（video/audio 已下线），保持可空以免旧客户端携带时误报。
            'media_duration' => ['nullable', 'integer', 'min:1'],
            'media' => ['nullable', 'required_without:content', 'file',
                XRule::join('mimes', config('chat.validation.message.media.mimes')),
                XRule::join('mimetypes', config('chat.validation.message.media.mimetypes')),
                XRule::join('max', $mediaMax)
            ],
        ]);

        if($validator->passes()) {
            $chatId = $request->input('chat_id');
            $messageContent = $request->input('content');
            $parentId = $request->integer('parent_id');
            // 不能用 participatedChats：它排除了「我删除（隐藏）过的会话」，
            // 会导致删除会话后对方再发消息 / 自己重新进入时直接 404（会话无法复活）。
            // 这里只校验参与关系，消息成功发送后再清除隐藏标记。
            $chatData = $this->findParticipatedChat($chatId);

            if($chatData) {
                // 私信隐私校验：单聊中对方「谁能私信我」设置不允许时禁止发送
                if($chatData->type->isDirect()) {
                    $interlocutorData = $chatData->interlocutor?->user;

                    if(! $this->canDirectMessage($interlocutorData)) {
                        return $this->directMessageDeniedResponse($interlocutorData);
                    }
                }

                $participantData = $chatData->participants()->where('user_id', me()->id)->first();
                if (! $participantData) {
                    return $this->responseResourceNotFoundError('Chat', $chatId);
                }
                $messageContentLanguage = '';

                if($messageContent) {
                    $messageContentLanguage = detect_text_language($messageContent);
                }

                $messageInsertData = [
                    'content' => e($messageContent),
                    'user_id' => me()->id,
                    'chat_uuid' => $chatId,
                    'participant_id' => $participantData->id,
                    'text_language' => $messageContentLanguage
                ];

                if($parentId) {
                    $replayableMessageExists = $chatData->messages()->excludeDeleted()
                        ->where('is_deleted', false)->where('id', $parentId)->exists();

                    if(empty($replayableMessageExists)) {
                        return $this->responseResourceNotFoundError('Message', $parentId);
                    }

                    $messageInsertData['parent_id'] = $parentId;
                }

                $messageData = $chatData->messages()->create($messageInsertData);

                // Handle media upload.
                if($request->hasFile('media')) {
                    $mediaType = $request->input('media_type');
                    $mediaFile = $request->file('media');

                    $mediaUploaded = $this->uploadMedia($messageData, $mediaFile, $mediaType);

                    if(! $mediaUploaded) {
                        // 上传失败：删除半成品空消息行，避免双方界面出现空白气泡
                        $messageData->media()->delete();
                        $messageData->delete();

                        return $this->responseError([
                            'message' => __('api/error.media_upload_failed')
                        ], 502);
                    }

                    $messageData->load('media');
                }

                // Only update the sender's read marker after a successful media/text send.
                $participantData->markReadThrough($messageData->id);

                $chatData->update(['last_activity' => now()]);
                $this->restoreChatVisibility($chatData);

                $this->publishMessage($chatData, $messageData);

                return $this->responseSuccess([
                    'data' => null
                ]);
            }

            return $this->responseResourceNotFoundError('Chat', $chatId);
        }
        else{
            return $this->throwValidationError($validator);
        }
    }

    public function launcherSendMessage(Request $request)
    {
        $validator = Validator::make([
            'chat_id' => $request->input('chat_id'),
            'content' => $request->input('content'),
            'payload' => $request->input('payload')
        ], [
            'chat_id' => ['required', 'uuid'],
            'content' => ['required', 'string', 'min:1', XRule::join('max', config('chat.message.validation.content.max'))],
            'payload' => ['nullable', 'array']
        ]);

        if($validator->passes()) {
            $chatId = $request->input('chat_id');
            $messageContent = $request->input('content');
            $payload = $request->input('payload');

            $storyFrame = null;
            if (data_get($payload, 'type') === 'story') {
                $storyFrameId = data_get_integer($payload, 'id', 0);
                if (! is_positive($storyFrameId)) {
                    return $this->responseValidationError([
                        'message' => 'A valid story frame is required.',
                        'errors' => ['payload.id' => ['A valid story frame is required.']],
                    ]);
                }

                $storyFrame = StoryFrame::relevantStories()
                    ->with(['story.user.permitSettings', 'media'])
                    ->find($storyFrameId);

                if (! $storyFrame || ! $storyFrame->story || ! $storyFrame->story->user) {
                    return $this->responseResourceNotFoundError('StoryFrame', $storyFrameId);
                }
            }

            // 与 sendMessage 一致：含隐藏会话，命中即复活，避免删除后快捷发送 404
            $chatData = $this->findParticipatedChat($chatId);

            if($chatData) {
                $interlocutorData = null;

                if ($storyFrame) {
                    if (! $chatData->type->isDirect() || $chatData->participants()->count() !== 2) {
                        return $this->invalidStoryReplyResponse();
                    }

                    $interlocutorData = $chatData->participants()
                        ->whereNot('user_id', me()->id)
                        ->with('user.permitSettings')
                        ->first()?->user;

                    if (! $interlocutorData || $interlocutorData->id !== $storyFrame->story->user_id) {
                        return $this->invalidStoryReplyResponse();
                    }

                    if ($this->isBlockedAny($interlocutorData)) {
                        return $this->responseError(['message' => 'Story replies are unavailable for this user.'], 403);
                    }

                    if (! $this->canDirectMessage($interlocutorData)) {
                        return $this->directMessageDeniedResponse($interlocutorData);
                    }

                    if (! ($interlocutorData->permitSettings?->story_replies->allows(me(), $interlocutorData) ?? true)) {
                        return $this->responseError(['message' => 'This user does not allow story replies.'], 403);
                    }

                    $storyPrivacyAllowsReply = match ($storyFrame->privacy->value) {
                        'all' => true,
                        'followers' => (new FollowService(me(), $interlocutorData))->isFollowing(),
                        default => false,
                    };

                    if (! $storyPrivacyAllowsReply) {
                        return $this->responseError(['message' => 'You are not allowed to reply to this story.'], 403);
                    }
                }
                elseif($chatData->type->isDirect()) {
                    $interlocutorData = $chatData->interlocutor?->user;

                    if(! $this->canDirectMessage($interlocutorData)) {
                        return $this->directMessageDeniedResponse($interlocutorData);
                    }
                }

                $participantData = $chatData->participants()->where('user_id', me()->id)->first();
                if (! $participantData) {
                    return $this->responseResourceNotFoundError('Chat', $chatId);
                }

                $messageInsertData = [
                    'content' => e($messageContent),
                    'user_id' => me()->id,
                    'chat_uuid' => $chatId,
                    'participant_id' => $participantData->id
                ];

                $messageData = DB::transaction(function () use ($chatData, $messageInsertData, $payload, $storyFrame) {
                    $messageData = $chatData->messages()->create($messageInsertData);

                    $this->restoreChatVisibility($chatData);

                    if ($storyFrame) {
                        $mediaData = $storyFrame->media->first();
                        $messageData->linkSnapshot()->create([
                            'title' => Str::limit('Story by '.$storyFrame->story->user->name, 250),
                            'description' => Str::limit(strip_tags($storyFrame->content ?? ''), 250),
                            'url' => $storyFrame->story->url,
                            'metadata' => [
                                'is_fallback' => false,
                                'preview_image_base64' => $mediaData?->lqip_base64,
                            ],
                        ]);
                    } elseif ($payload) {
                        $resourceId = data_get_integer($payload, 'id', 0);
                        $resourceType = data_get($payload, 'type');

                        if ($resourceId && $resourceType === 'product') {
                            try {
                                $productData = Product::listable()->find($resourceId);
                                if ($productData) {
                                    $messageData->linkSnapshot()->create([
                                        'title' => Str::limit($productData->title, 250),
                                        'description' => Str::limit($productData->description, 250),
                                        'url' => $productData->url,
                                        'metadata' => ['is_fallback' => false, 'preview_image_base64' => null],
                                    ]);
                                }
                            } catch (Exception $e) {
                                // Pass
                            }
                        } elseif ($resourceId && $resourceType === 'job') {
                            try {
                                $jobData = JobListing::listable()->find($resourceId);
                                if ($jobData) {
                                    $jobData->increment('applications_count');
                                    $jobData->increment('views_count');
                                    $messageData->linkSnapshot()->create([
                                        'title' => Str::limit($jobData->title, 250),
                                        'description' => Str::limit($jobData->overview, 250),
                                        'url' => $jobData->url,
                                        'metadata' => ['is_fallback' => false, 'preview_image_base64' => null],
                                    ]);
                                }
                            } catch (Exception $e) {
                                // Pass
                            }
                        }
                    }

                    return $messageData;
                });

                $participantData->markReadThrough($messageData->id);
                $chatData->update(['last_activity' => now()]);

                $this->publishMessage($chatData, $messageData->load('linkSnapshot'));

                return $this->responseSuccess([
                    'data' => null
                ]);
            }

            return $this->responseResourceNotFoundError('Chat', $chatId);
        }
        else{
            return $this->throwValidationError($validator);
        }
    }

    public function addReaction(Request $request, ReactionService $reactionService)
    {
        $request->validate([
            'message_id' => ['required', 'integer'],
            'unified_id' => ['required', 'string', 'min:4', 'max:32']
        ]);

        $reactionUnifiedId = $request->get('unified_id');
        $messageId = $request->get('message_id');

        try {
            $messageData = $this->findVisibleMessage($messageId);

            if ($messageData && ! $messageData->is_deleted) {
                $reactionService
                    ->setUserId(me()->id)
                    ->setReactable($messageData)
                    ->setUnifiable(strtolower($reactionUnifiedId))
                    ->handleReaction();

                return $this->responseSuccess([
                    'data' => ReactionCollection::make($messageData->reactions)
                ]);
            }

            return $this->responseResourceNotFoundError('Message', $messageId);
        }

        catch (Exception $e) {
            return $this->responseError([
                'message' => $e->getMessage(),
                'errors' => [
                    $e->getMessage()
                ]
            ]);
        }
    }

    public function deleteMessage(Request $request)
    {
        $request->validate([
            'message_id' => ['required', 'integer']
        ]);

        $messageId = $request->get('message_id');

        $messageData = $this->findVisibleMessage($messageId);

        if ($messageData) {
            try {
                $payload = $request->array('payload', []);
                $isGlobalDelete = $messageData->isSender() && filter_var($payload['delete_for_all'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if($isGlobalDelete) {
                    (new MessageGlobalDeleteAction($messageData))->execute();

                    try {
                        event(new MessageDeletedEvent($messageData));
                    } catch (Throwable $th) {
                        // The deletion has already succeeded; WebSocket delivery is best effort.
                    }
                }
                else {
                    (new MessagesLocalDeleteAction(new Collection([$messageData])))->execute();
                }

                return $this->responseSuccess([
                    'data' => [
                        'is_global_delete' => $isGlobalDelete
                    ]
                ]);
            }
            catch (Throwable $th) {
                return $this->responseError([
                    'message' => $th->getMessage(),
                    'errors' => [
                        $th->getMessage()
                    ]
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Message', $messageId);
    }

    public function clearConversation(string $chatId) {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $batchSize = 1000;

                $chatData->messages()->excludeDeleted()->chunkById($batchSize, function ($messagesChunkList) {
                    (new MessagesLocalDeleteAction($messagesChunkList))->execute();
                });

                return $this->responseSuccess([
                    'data' => null
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function archiveChat(string $chatId) {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                if(! $chatData->isArchived(me()->id)) {
                    $chatData->archiveChat(me()->id);
                }

                return $this->responseSuccess([
                    'data' => null
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function unarchiveChat(string $chatId) {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $chatData->unarchiveChat(me()->id);

                return $this->responseSuccess([
                    'data' => null
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    public function deleteChat(string $chatId) {
        if(Str::isUuid($chatId)) {
            $chatData = Chat::participatedChats()->where('chat_id', $chatId)->first();

            if($chatData) {
                $batchSize = 1000;

                $chatData->messages()->excludeDeleted()->chunkById($batchSize, function ($messagesChunkList) {
                    (new MessagesLocalDeleteAction($messagesChunkList))->execute();
                });

                // hidden_chats 无唯一索引：先删旧行再插入，避免反复删除同一会话堆积重复行
                HiddenChat::where('chat_id', $chatData->id)->where('user_id', me()->id)->delete();
                HiddenChat::create([
                    'chat_id' => $chatData->id,
                    'user_id' => me()->id,
                    'type' => $chatData->type
                ]);

                return $this->responseSuccess([
                    'data' => null
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Chat', $chatId);
    }

    private function invalidStoryReplyResponse()
    {
        return $this->responseError([
            'message' => 'Story reply must be sent in a direct chat with the story author.',
            'errors' => ['payload' => 'Invalid story reply target.'],
        ], 422);
    }

    /**
     * 查找我参与的会话（包括已隐藏的）；成功发送后才恢复会话可见性。
     */
    private function findParticipatedChat(string $chatId): ?Chat
    {
        if(! Str::isUuid($chatId)) {
            return null;
        }

        return Chat::where('chat_id', $chatId)
            ->whereHas('participants', function ($query) {
                $query->where('user_id', me()->id);
            })
            ->first();
    }

    private function restoreChatVisibility(Chat $chat): void
    {
        HiddenChat::where('chat_id', $chat->id)
            ->when(! $chat->type->isDirect(), fn ($query) => $query->where('user_id', me()->id))
            ->delete();
    }

    private function findVisibleMessage(int $messageId): ?Message
    {
        return Message::excludeDeleted()
            ->whereHas('chat', fn ($query) => $query->participatedChats())
            ->find($messageId);
    }

    private function publishMessage(Chat $chat, Message $message): void
    {
        try {
            event(new MessageReceivedEvent($message));
        } catch (Throwable $th) {
            // A persisted message should succeed even if the WebSocket is unavailable.
        }

        $chat->participants()->whereNot('user_id', me()->id)->with('user.pushNotificationSettings')->get()
            ->each(function ($participant) {
                try {
                    $participant->user?->notify(new MessageReceivedNotification());
                } catch (Throwable $th) {
                    // Notify the other recipients even if one account cannot be notified.
                }
            });
    }

    private function initiateChat(int $userId)
    {
        $chatData = Chat::where('type', ChatType::DIRECT);
        $participantIds = [me()->id, $userId];

        foreach ($participantIds as $id) {
            $chatData->whereHas('participants', function ($query) use ($id) {
                $query->where('user_id', $id);
            });
        }

        $chatData = $chatData->first();

        if(empty($chatData)) {
            $chatData = Chat::create([
                'chat_id' => Str::uuid(),
                'type' => ChatType::DIRECT,
                'created_at' => now(),
                'last_activity' => null
            ]);


            $chatData->addParticipant(me()->id);
            $chatData->addParticipant($userId);
        }

        // 复用的是我曾删除（隐藏）过的旧会话：发起时对我复活，
        // 否则后续 getChatData/getChatMessages/send 全部被 participatedChats 过滤而 404。
        HiddenChat::where('chat_id', $chatData->id)->where('user_id', me()->id)->delete();

        return $chatData;
    }

    private function isBlockedAny(User $interlocutorData): bool
    {
        $blockService = new BlockService(me(), $interlocutorData);

        return $blockService->blockedAny();
    }

    /**
     * 私信隐私：对方「谁能私信我」设置是否允许我发消息。
     */
    private function canDirectMessage(?User $interlocutorData): bool
    {
        if (! $interlocutorData || $interlocutorData->status !== UserStatus::ACTIVE || $this->isBlockedAny($interlocutorData)) {
            return false;
        }

        return $interlocutorData->permitSettings?->direct_messages->allows(me(), $interlocutorData) ?? true;
    }

    /**
     * 私信被拒时的统一响应，message 按对方设置给出明确提示。
     */
    private function directMessageDeniedResponse(?User $interlocutorData)
    {
        if (! $interlocutorData || $interlocutorData->status !== UserStatus::ACTIVE || $this->isBlockedAny($interlocutorData)) {
            return $this->responseError(['message' => __('api/chat.blocked_user_message', [], me()->language)], 403);
        }

        $permit = $interlocutorData->permitSettings?->direct_messages ?? \App\Enums\User\PrivacyPermit::NOBODY;

        $message = match($permit) {
            \App\Enums\User\PrivacyPermit::NOBODY => __('api/chat.dm_denied_nobody', [], me()->language),
            \App\Enums\User\PrivacyPermit::FOLLOWERS, \App\Enums\User\PrivacyPermit::APPROVED => __('api/chat.dm_denied_followers', [], me()->language),
            default => __('api/chat.dm_denied_nobody', [], me()->language),
        };

        return $this->responseError([
            'message' => $message
        ], 403);
    }
}
