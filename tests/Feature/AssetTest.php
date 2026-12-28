<?php
namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_tidak_bisa_mengelola_aset_tapi_bisa_lapor_lewat_qr(): void
    {
        $this->withoutVite();
        $asset = Asset::create(['name' => 'PC Kasir 1', 'type' => 'PC', 'location' => 'Loket']);
        /** @var User $reporter */
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->get(route('assets.index'))->assertForbidden();
        $this->get(route('tickets.create', ['asset' => $asset->code]))
            ->assertOk()
            ->assertViewHas('selected', fn ($selected) => $selected->is($asset));
    }
}
