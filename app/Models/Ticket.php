<?php
namespace App\Models;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Notifications\TicketNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;

class Ticket extends Model
{
    protected $fillable = ['category_id', 'asset_id', 'title', 'description', 'location'];
    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'due_at' => 'datetime',
            'assigned_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'waiting_since' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeVisibleTo($query, User $user)
    {
        return match ($user->role) {
            Role::Admin => $query,
            Role::Technician => $query->where(fn ($q) => $q
                ->whereNull('technician_id')
                ->orWhere('technician_id', $user->id)
                ->orWhere('reporter_id', $user->id)),
            default => $query->where('reporter_id', $user->id),
        };
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function logs()
    {
        return $this->hasMany(TicketLog::class)->latest('id');
    }

    public function comments()
    {
        return $this->hasMany(TicketComment::class)->oldest('id');
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [TicketStatus::New, TicketStatus::InProgress])
            && $this->due_at?->isPast();
    }

    protected static function booted(): void
    {
        static::created(function (Ticket $ticket) {
            $technicians = User::where('role', Role::Technician)
                ->where('is_active', true)
                ->whereKeyNot($ticket->reporter_id)
                ->get();
            
            // Reverb mati tidak boleh menggagalkan pembuatan tiket
            DB::afterCommit(fn () => $technicians->each(
                fn (User $user) => rescue(fn () => $user->notify(new TicketNotification($ticket, "Tiket baru #{$ticket->id}: {$ticket->title}")))
            ));
        });
    }
}
