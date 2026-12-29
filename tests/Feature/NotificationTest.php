<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_menerima_notifikasi_tiket_baru(): void
    {
        $technician = User::factory()->create(['role' => Role::Technician]);
        $reporter = User::factory()->create();

        $ticket = new Ticket([
            'category_id' => Category::create(['name' => 'Hardware'])->id,
            'title' => 'PC mati',
            'description' => 'Tidak menyala',
            'location' => 'Loket',
        ]);
        $ticket->reporter_id = $reporter->id;
        $ticket->save();

        $this->assertSame(1, $technician->notifications()->count());
        $this->assertSame(0, $reporter->notifications()->count());
    }
}