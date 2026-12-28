<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_admin_yang_bisa_mengunduh_csv(): void
    {
        /** @var User $reporter */
        $reporter = User::factory()->create();
        /** @var User $admin */
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($reporter)->get(route('reports.csv'))->assertForbidden();
        $this->actingAs($admin)->get(route('reports.csv'))->assertOk()->assertDownload();
    }
}