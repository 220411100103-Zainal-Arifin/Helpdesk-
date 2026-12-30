<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\Ticket;

#[Signature('app:archive-tickets')]
#[Description('Command description')]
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
