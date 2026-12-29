<?php
namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;

class TicketNotification extends Notification
{
    public function __construct(private Ticket $ticket, private string $message) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        // sync: tidak memerlukan queue worker
        return (new BroadcastMessage($this->toArray($notifiable)))->onConnection('sync');
    }

    public function toArray(object $notifiable): array
    {
        return ['ticket_id' => $this->ticket->id, 'message' => $this->message];
    }
}