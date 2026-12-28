<?php
namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloseResolvedTickets extends Command
{
    protected $signature = 'tickets:close-resolved {--days=3}';
    protected $description = 'Menutup tiket yang sudah lama berstatus Selesai';

    public function handle(): int
    {
        $limit = now()->subDays(max(1, (int) $this->option('days')));

        $ids = Ticket::where('status', TicketStatus::Resolved)
            ->where('resolved_at', '<=', $limit)
            ->pluck('id');

        $closed = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$closed) {
                $ticket = Ticket::lockForUpdate()->find($id);

                // bisa saja baru dibuka kembali oleh pelapor
                if ($ticket?->status !== TicketStatus::Resolved) {
                    return;
                }

                $ticket->status = TicketStatus::Closed;
                $ticket->closed_at = now();
                $ticket->save();

                $ticket->logs()->create([
                    'user_id' => null,
                    'from_status' => TicketStatus::Resolved->value,
                    'to_status' => TicketStatus::Closed->value,
                    'note' => 'Ditutup otomatis oleh sistem',
                ]);

                $closed++;
            });
        }

        $this->info("{$closed} tiket ditutup.");

        return self::SUCCESS;
    }
}