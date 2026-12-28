<?php
namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoCloseTest extends TestCase
{
    use RefreshDatabase;

    private function resolved(int $daysAgo): Ticket
    {
        $ticket = new Ticket([
            'category_id' => Category::firstOrCreate(['name' => 'Hardware'])->id,
            'title' => 'PC mati',
            'description' => 'Tidak menyala',
            'location' => 'Loket',
        ]);
        $ticket->forceFill([
            'reporter_id' => User::factory()->create()->id,
            'status' => TicketStatus::Resolved,
            'resolved_at' => now()->subDays($daysAgo),
        ])->save();

        return $ticket;
    }

    public function test_hanya_tiket_lama_yang_ditutup(): void
    {
        $old = $this->resolved(4);
        $new = $this->resolved(1);

        $this->artisan('tickets:close-resolved')->assertSuccessful();

        $this->assertSame(TicketStatus::Closed, $old->fresh()->status);
        $this->assertSame(TicketStatus::Resolved, $new->fresh()->status);
    }
}