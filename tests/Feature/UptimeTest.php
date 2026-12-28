<?php
namespace Tests\Feature;

use App\Models\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UptimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_downtime_tercatat_dan_uptime_dihitung(): void
    {
        $this->freezeSecond();
        $asset = Asset::create(['name' => 'AP', 'type' => 'Access Point', 'location' => 'Lobi', 'ip_address' => '192.0.2.1']);
        $this->travel(10)->days();

        $asset->forceFill(['is_online' => false])->save();
        $this->travel(1)->days();
        $asset->forceFill(['is_online' => true])->save();

        $this->assertDatabaseCount('asset_outages', 1);
        $this->assertEqualsWithDelta(90.91, $asset->uptimeReport()['uptime'], 0.01);
    }
}