<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClassifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_saran_kategori_diteruskan(): void
    {
        Http::fake(['*' => Http::response(['category' => 'Jaringan', 'confidence' => 0.9])]);
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('tickets.classify'), ['text' => 'wifi lobi mati'])
            ->assertOk()->assertJsonPath('suggestion.category', 'Jaringan');
    }

    public function test_layanan_mati_tidak_membuat_error(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('tickets.classify'), ['text' => 'wifi lobi mati'])
            ->assertOk()->assertJsonPath('suggestion', null);
    }
}
