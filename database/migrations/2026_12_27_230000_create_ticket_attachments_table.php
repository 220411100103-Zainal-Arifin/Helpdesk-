<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->timestamps();
        });

        // pindahkan lampiran lama
        foreach (DB::table('tickets')->whereNotNull('attachment_path')->get() as $ticket) {
            DB::table('ticket_attachments')->insert([
                'ticket_id' => $ticket->id,
                'path' => $ticket->attachment_path,
                'original_name' => basename($ticket->attachment_path),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('tickets', fn (Blueprint $t) => $t->dropColumn('attachment_path'));
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $t) => $t->string('attachment_path')->nullable());
        Schema::dropIfExists('ticket_attachments');
    }
};
