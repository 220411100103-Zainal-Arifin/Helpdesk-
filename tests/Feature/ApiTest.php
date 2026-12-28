<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/tickets')->assertUnauthorized();
    }

    public function test_login_memberi_token_untuk_mengakses_tiket(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'test',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/tickets')->assertOk()->assertJsonCount(0, 'data');
    }
}