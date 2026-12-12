<?php

namespace App\Services\Appeals;

use App\Enums\User\UserRole;
use App\Enums\User\UserStatus;
use App\Models\AppealMessage;
use App\Models\AppealTicket;
use App\Models\User;
use App\Services\Admin\AccountOperations;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppealTicketService
{
    public function create(User $user, array $data): AppealTicket
    {
        if ($data['type'] === 'ban') {
            abort_unless(in_array($user->status, [UserStatus::BLOCKED, UserStatus::SUSPENDED], true), 409);
        }

        return DB::transaction(function () use ($user, $data) {
            $ticket = AppealTicket::create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => $data['type'],
                'subject' => $data['subject'],
                'message' => $data['message'],
                'status' => 'open',
            ]);
            $this->addMessage($ticket, $user, 'user', $data['message']);
            AdminAudit::record('appeal_tickets', 'created', 'appeal_ticket', $ticket->id, ['type' => $ticket->type]);

            return $ticket;
        }, 3);
    }

    public function reply(AppealTicket $ticket, User $sender, string $senderType, string $message): void
    {
        DB::transaction(function () use ($ticket, $sender, $senderType, $message) {
            $ticket = AppealTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($ticket->status, ['open', 'reviewing'], true), 409, 'This ticket is closed.');
            $this->addMessage($ticket, $sender, $senderType, $message);
            $ticket->touch();
            AdminAudit::record('appeal_tickets', 'message_added', 'appeal_ticket', $ticket->id, [
                'sender_type' => $senderType,
            ]);
        }, 3);
    }

    public function assign(AppealTicket $ticket, ?int $assigneeId): void
    {
        DB::transaction(function () use ($ticket, $assigneeId) {
            $ticket = AppealTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($ticket->status, ['open', 'reviewing'], true), 409, 'This ticket is closed.');
            $assignee = $assigneeId === null ? null : User::findOrFail($assigneeId);
            if ($assignee) {
                $role = $assignee->role instanceof UserRole ? $assignee->role->value : $assignee->role;
                abort_unless(in_array($role, ['root', 'admin', 'moderator'], true), 422, 'Assignee must be a staff member.');
            }

            $before = $ticket->assignee_id;
            $ticket->update([
                'assignee_id' => $assigneeId,
                'status' => $assigneeId === null ? 'open' : 'reviewing',
            ]);
            AdminAudit::record('appeal_tickets', 'assigned', 'appeal_ticket', $ticket->id, [
                'before' => $before,
                'after' => $assigneeId,
                'status' => $ticket->status,
            ]);
        }, 3);
    }

    public function close(AppealTicket $ticket, string $status, string $resolution, AccountOperations $accounts): void
    {
        DB::transaction(function () use ($ticket, $status, $resolution, $accounts) {
            $ticket = AppealTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($ticket->status, ['open', 'reviewing'], true), 409, 'This ticket is already closed.');

            $ticket->update([
                'status' => $status,
                'resolution' => $resolution,
                'resolved_at' => now(),
            ]);
            if ($status === 'resolved' && $ticket->type === 'ban') {
                $user = User::lockForUpdate()->findOrFail($ticket->user_id);
                if (in_array($user->status, [UserStatus::BLOCKED, UserStatus::SUSPENDED], true)) {
                    $accounts->changeStatus([$user->id], 'unban', $resolution);
                }
            }
            AdminAudit::record('appeal_tickets', $status, 'appeal_ticket', $ticket->id, [
                'user_id' => $ticket->user_id,
                'resolution' => $resolution,
            ]);
        }, 3);
    }

    private function addMessage(AppealTicket $ticket, User $sender, string $senderType, string $message): void
    {
        AppealMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $sender->id,
            'sender_type' => $senderType,
            'message' => $message,
        ]);
    }
}
