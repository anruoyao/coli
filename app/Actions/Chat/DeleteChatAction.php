<?php

namespace App\Actions\Chat;

use App\Models\Chat;
use Illuminate\Support\Facades\DB;

class DeleteChatAction
{
    private const MESSAGE_BATCH_SIZE = 500;

    public function __construct(private Chat $chatData) {}

    public function execute(): void
    {
        DB::transaction(function () {
            // Lock the chat against new message inserts using the chat_id foreign key.
            if (! Chat::whereKey($this->chatData->id)->lockForUpdate()->first(['id'])) {
                return;
            }

            $this->chatData->messages()->with('media')->lockForUpdate()
                ->chunkById(self::MESSAGE_BATCH_SIZE, function ($messages) {
                    // Prevent parent deletion from cascading past per-message media/link/reaction cleanup.
                    $this->chatData->messages()->whereIn('parent_id', $messages->modelKeys())
                        ->update(['parent_id' => null]);

                    foreach ($messages as $messageData) {
                        (new DeleteMessageAction($messageData))->execute();
                    }
                });

            $this->chatData->participants()->delete();
            $this->chatData->delete();
        });
    }
}
