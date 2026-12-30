<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use Illuminate\Console\Command;

class ArchiveTickets extends Command
{
    protected $signature = 'tickets:archive {--days=30}';

    protected $description = 'Arsipkan tiket yang sudah lama ditutup atau dibatalkan';

    public function handle(): void
    {
        $total = Ticket::whereNull('archived_at')
            ->whereIn('status', ['closed', 'cancelled'])
            ->where('updated_at', '<=', now()->subDays((int) $this->option('days')))
            ->update(['archived_at' => now()]);

        $this->info("{$total} tiket diarsipkan.");
    }
}