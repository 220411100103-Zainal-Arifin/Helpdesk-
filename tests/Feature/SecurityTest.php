<?php
namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_reporter_lain_tidak_bisa_berkomentar(): void
    {
        $ticket = new Ticket([
            'category_id' => Category::create(['name' => 'Hardware'])->id,
            'title' => 'PC mati',
            'description' => 'Tidak menyala',
            'location' => 'Loket',
        ]);
        $ticket->reporter_id = User::factory()->create()->id;
        $ticket->save();

        $this->actingAs(User::factory()->create())
            ->post(route('tickets.comments.store', $ticket), ['body' => 'halo'])
            ->assertForbidden();

        $this->assertDatabaseCount('ticket_comments', 0);
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'DENY');
    }
}
