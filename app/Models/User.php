<?php
namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected $attributes = ['role' => 'reporter', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    // lepaskan tiket yang masih terbuka
    public function releaseTickets(): void
    {
        Ticket::where('technician_id', $this->id)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->update(['technician_id' => null, 'assigned_at' => null]);
    }

    public function isStaff(): bool
    {
        return $this->role !== Role::Reporter;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }
}
