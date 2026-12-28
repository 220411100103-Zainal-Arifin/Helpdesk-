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

        static::updated(function (Asset $asset) {
            if (! $asset->wasChanged('is_online')) {
                return;
            }

            if ($asset->is_online === false) {
                $asset->outages()->create(['started_at' => now()]);
            } else {
                $asset->outages()->whereNull('ended_at')->update(['ended_at' => now()]);
            }
        });
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function outages()
    {
        return $this->hasMany(AssetOutage::class);
    }

    public function uptimeReport(int $days = 30): array
    {
        $now = now();
        $start = $this->created_at->max($now->copy()->subDays($days));

        $outages = $this->outages()
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $start))
            ->latest('started_at')
            ->get();

        $down = $outages->sum(fn ($o) => $o->started_at->max($start)->diffInSeconds($o->ended_at ?? $now));
        $total = max(1, $start->diffInSeconds($now));

        return [
            'uptime' => round(max(0, 100 - $down / $total * 100), 2),
            'since' => $start,
            'outages' => $outages,
        ];
    }
}
