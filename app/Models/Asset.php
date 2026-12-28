<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Asset extends Model
{
    protected $fillable = ['name', 'type', 'location', 'ip_address'];

    protected function casts(): array
    {
        return ['is_online' => 'boolean', 'last_checked_at' => 'datetime'];
    }

    // kode acak agar URL pada QR tidak bisa ditebak
    protected static function booted(): void
    {
        static::creating(fn (Asset $asset) => $asset->code = (string) Str::ulid());
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
