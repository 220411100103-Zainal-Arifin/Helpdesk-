<?php
namespace App\Policies;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function create(User $user): bool { return true; }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $this->handles($user, $ticket) || $ticket->reporter_id === $user->id;
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket)
            && ! in_array($ticket->status, [TicketStatus::Closed, TicketStatus::Cancelled]);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin()
            && ! in_array($ticket->status, [TicketStatus::Closed, TicketStatus::Cancelled]);
    }

    public function changeStatus(User $user, Ticket $ticket, TicketStatus $to): bool
    {
        if ($user->isAdmin() || $this->handles($user, $ticket)) {
            return true;
        }

        if ($ticket->reporter_id !== $user->id) {
            return false;
        }

        return ($ticket->status === TicketStatus::New && $to === TicketStatus::Cancelled)
            || ($ticket->status === TicketStatus::Resolved
                && in_array($to, [TicketStatus::Closed, TicketStatus::InProgress]));
    }

    // teknisi hanya menangani tiket miliknya atau yang belum diambil
    private function handles(User $user, Ticket $ticket): bool
    {
        return $user->role === Role::Technician
            && ($ticket->technician_id === null || $ticket->technician_id === $user->id);
    }

    public function archive(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin()
            && $ticket->archived_at === null
            && in_array($ticket->status, [TicketStatus::Closed, TicketStatus::Cancelled]);
    }

    public function restore(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $ticket->archived_at !== null;
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $ticket->archived_at !== null;
    }
}
