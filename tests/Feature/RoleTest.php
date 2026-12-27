<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_admin_yang_bisa_mengelola_pengguna(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create(['role' => Role::Technician]))
            ->get(route('users.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->get(route('users.index'))->assertOk();
    }

    public function test_teknisi_tidak_bisa_membuka_tiket_teknisi_lain(): void
    {
        $this->withoutVite();
        $ticket = new Ticket([
            'category_id' => Category::create(['name' => 'Hardware'])->id,
            'title' => 'PC mati',
            'description' => 'Tidak menyala',
            'location' => 'Loket',
        ]);
        $ticket->reporter_id = User::factory()->create()->id;
        $ticket->technician_id = User::factory()->create(['role' => Role::Technician])->id;
        $ticket->save();

        $this->actingAs(User::factory()->create(['role' => Role::Technician]))
            ->get(route('tickets.show', $ticket))->assertForbidden();
    }
}
