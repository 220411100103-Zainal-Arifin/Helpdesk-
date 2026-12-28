<?php
namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_banyak_foto_tersimpan_dan_tidak_bisa_dibuka_reporter_lain(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        /** @var User $owner */
        $owner = User::factory()->create();
        /** @var User $other */
        $other = User::factory()->create();

        $this->actingAs($owner)->post(route('tickets.store'), [
            'category_id' => Category::create(['name' => 'Hardware'])->id,
            'title' => 'PC mati',
            'location' => 'Loket',
            'description' => 'Tidak menyala',
            'impact' => 1,
            'urgency' => 1,
            'attachments' => [
                $this->png('a.png'),
                $this->png('b.png'),
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertCount(2, $ticket->attachments);

        $this->actingAs($other)
            ->get(route('tickets.attachments.show', [$ticket, $ticket->attachments->first()]))
            ->assertForbidden();
    }

    private function png(string $name): UploadedFile
    {
        // PNG asli 1x1 piksel, tidak memerlukan ekstensi GD
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }
}
