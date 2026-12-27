<?php
namespace App\Services;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TicketWorkflow
{
    public function move(Ticket $ticket, TicketStatus $to, User $user, ?string $note): void
    {
        DB::transaction(function () use ($ticket, $to, $user, $note) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            $from = $ticket->status;

            Gate::forUser($user)->authorize('changeStatus', [$ticket, $to]);

            if (! in_array($to, $from->next(), true)) {
                throw ValidationException::withMessages(['status' => 'Perpindahan status tidak diizinkan.']);
            }

            if ($from === TicketStatus::Waiting) {
                $minutes = (int) $ticket->waiting_since->diffInMinutes(now());
                $ticket->waiting_minutes += $minutes;
                $ticket->due_at = $ticket->due_at?->addMinutes($minutes);
                $ticket->waiting_since = null;
            }

            if ($to === TicketStatus::Waiting) {
                $ticket->waiting_since = now();
            }

            if ($to === TicketStatus::InProgress && $user->role === Role::Technician && ! $ticket->technician_id) {
                $ticket->technician_id = $user->id;
                $ticket->assigned_at = now();
            }

            if ($to === TicketStatus::Resolved) {
                $ticket->resolved_at = now();
            } elseif ($to === TicketStatus::InProgress) {
                $ticket->resolved_at = null;
            }

            if ($to === TicketStatus::Closed) {
                $ticket->closed_at = now();
            }

            $ticket->status = $to;
            $ticket->save();

            $ticket->logs()->create([
                'user_id' => $user->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'note' => $note,
            ]);
        });
    }
}
