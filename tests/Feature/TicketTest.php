<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function ticket(User $reporter): Ticket
    {
        $ticket = new Ticket([
            'category_id' => Category::firstOrCreate(['name' => 'Hardware'])->id,
            'title' => 'PC mati',
            'description' => 'Tidak menyala',
            'location' => 'Loket',
        ]);
        $ticket->reporter_id = $reporter->id;
        $ticket->due_at = now()->addDay();
        $ticket->save();

        return $ticket;
    }

    private function move(User $user, Ticket $ticket, TicketStatus $to)
    {
        return $this->actingAs($user)->patch(route('tickets.status', $ticket), [
            'status' => $to->value,
            'note' => 'catatan',
        ]);
    }

    public function test_pemilik_bisa_melihat_tiket(): void
    {
        $owner = $this->user(Role::Reporter);

        $this->actingAs($owner)->get(route('tickets.show', $this->ticket($owner)))->assertOk();
    }

    public function test_reporter_lain_tidak_bisa_melihat_tiket(): void
    {
        $ticket = $this->ticket($this->user(Role::Reporter));

        $this->actingAs($this->user(Role::Reporter))->get(route('tickets.show', $ticket))->assertForbidden();
    }

    public function test_reporter_tidak_bisa_memproses_tiket(): void
    {
        $owner = $this->user(Role::Reporter);

        $this->move($owner, $this->ticket($owner), TicketStatus::InProgress)->assertForbidden();
    }

    public function test_status_tidak_bisa_dilompati(): void
    {
        $ticket = $this->ticket($this->user(Role::Reporter));

        $this->move($this->user(Role::Technician), $ticket, TicketStatus::Resolved)
            ->assertSessionHasErrors('status');

        $this->assertSame(TicketStatus::New, $ticket->fresh()->status);
    }

    public function test_waktu_menunggu_menggeser_tenggat(): void
    {
        $this->freezeSecond();
        $tech = $this->user(Role::Technician);
        $ticket = $this->ticket($this->user(Role::Reporter));
        $due = $ticket->due_at->copy();

        $this->move($tech, $ticket, TicketStatus::InProgress);
        $this->move($tech, $ticket, TicketStatus::Waiting);
        $this->travel(30)->minutes();
        $this->move($tech, $ticket, TicketStatus::InProgress);

        $ticket->refresh();
        $this->assertEquals(30, $ticket->waiting_minutes);
        $this->assertTrue($ticket->due_at->eq($due->addMinutes(30)));
    }
}