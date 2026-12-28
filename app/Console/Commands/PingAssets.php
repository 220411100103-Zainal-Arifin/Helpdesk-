<?php
namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Telegram;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Throwable;

class PingAssets extends Command
{
    protected $signature = 'monitor:ping';
    protected $description = 'Cek status aset yang memiliki alamat IP';

    // jumlah gagal berturut-turut sebelum dianggap mati
    private const LIMIT = 3;

    public function handle(Telegram $telegram): int
    {
        foreach (Asset::whereNotNull('ip_address')->get() as $asset) {
            $online = $this->ping($asset->ip_address);
            $fails = $online ? 0 : min($asset->fail_count + 1, self::LIMIT);
            $was = $asset->is_online;
            $now = $online ? true : ($fails >= self::LIMIT ? false : $was);

            $asset->forceFill(['is_online' => $now, 'fail_count' => $fails, 'last_checked_at' => now()])->save();

            if ($now === false && $was !== false) {
                $ticket = $this->openTicket($asset);
                $telegram->send("OFFLINE: {$asset->name} ({$asset->ip_address}) - {$asset->location}".($ticket ? " | tiket #{$ticket->id}" : ''));
            } elseif ($now === true && $was === false) {
                $telegram->send("ONLINE kembali: {$asset->name} ({$asset->ip_address})");
            }

            $this->line("{$asset->name}: ".($online ? 'balas' : "gagal ({$fails})"));
        }

        return self::SUCCESS;
    }

    private function ping(string $ip): bool
    {
        // argumen dikirim sebagai array, tidak melewati shell
        $command = PHP_OS_FAMILY === 'Windows'
            ? ['ping', '-n', '1', '-w', '1000', $ip]
            : ['ping', '-c', '1', '-W', '1', $ip];

        try {
            // Windows bisa exit 0 untuk "unreachable", jadi cek juga TTL
            $result = Process::timeout(5)->run($command);

            return $result->successful() && stripos($result->output(), 'ttl=') !== false;
        } catch (Throwable) {
            return false;
        }
    }

    private function openTicket(Asset $asset): ?Ticket
    {
        $open = $asset->tickets()
            ->whereNotIn('status', [TicketStatus::Resolved, TicketStatus::Closed, TicketStatus::Cancelled])
            ->first();

        if ($open) {
            return $open;
        }

        $admin = User::where('role', Role::Admin)->where('is_active', true)->first();

        if (! $admin) {
            return null;
        }

        $ticket = new Ticket([
            'category_id' => Category::firstOrCreate(['name' => 'Jaringan'])->id,
            'asset_id' => $asset->id,
            'title' => "{$asset->name} offline",
            'description' => "Terdeteksi otomatis: {$asset->ip_address} tidak membalas ping.",
            'location' => $asset->location,
        ]);
        $ticket->reporter_id = $admin->id;
        $ticket->priority = 'high';
        $ticket->due_at = now()->addHours(4);
        $ticket->save();

        return $ticket;
    }
}
