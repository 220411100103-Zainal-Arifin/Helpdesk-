<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_tiga_kali_gagal_membuat_satu_tiket(): void
    {
        config(['telegram.token' => null]);
        Http::preventStrayRequests();
        Process::fake(['*' => Process::result(output: 'Request timed out.', exitCode: 1)]);
        User::factory()->create(['role' => Role::Admin]);
        $asset = Asset::create(['name' => 'AP Lobi', 'type' => 'Access Point', 'location' => 'Lobi', 'ip_address' => '192.0.2.1']);

        $this->artisan('monitor:ping')->assertSuccessful();
        $this->artisan('monitor:ping')->assertSuccessful();
        $this->assertDatabaseCount('tickets', 0);

        $this->artisan('monitor:ping')->assertSuccessful();
        $this->artisan('monitor:ping')->assertSuccessful();

        $this->assertDatabaseCount('tickets', 1);
        $this->assertFalse($asset->fresh()->is_online);
    }
}
