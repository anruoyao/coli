<?php

namespace App\Actions\Chat;

use App\Models\Chat;
use App\Models\HiddenMessage;
use Illuminate\Support\Facades\DB;

class RemoveGroupParticipantsAction
{
    private const MESSAGE_BATCH_SIZE = 500;

    public function __construct(private Chat $chatData) {}

    /** Remove selected memberships and their messages, preserving every other member's history. */
    public function execute(array $participantIds): void
    {
        DB::transaction(function () use ($participantIds) {
            // Lock the memberships against new message inserts using the participant FK.
            $participants = $this->chatData->participants()->whereIn('id', $participantIds)
                ->whereNot('user_id', $this->chatData->group->user_id)
                ->orderBy('id')->lockForUpdate()->pluck('id');

            if ($participants->isEmpty()) {
                return;
            }

            $this->chatData->messages()->whereIn('participant_id', $participants)
                ->with('media')->lockForUpdate()->chunkById(self::MESSAGE_BATCH_SIZE, function ($messages) {
                    $messageIds = $messages->modelKeys();

                    // parent_id cascades by default. Detach all direct children in this group
                    // before deleting, including other doomed rows so they receive cleanup too.
                    // Locked parent rows prevent concurrent replies from escaping this step.
                    $this->chatData->messages()->whereIn('parent_id', $messageIds)->update(['parent_id' => null]);

                    foreach ($messages as $messageData) {
                        (new DeleteMessageAction($messageData))->execute();
                    }

                    HiddenMessage::where('chat_id', $this->chatData->id)
                        ->whereIn('message_id', $messageIds)->delete();
                });

            $this->chatData->participants()->whereIn('id', $participants)->delete();
        });
    }
}
