<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('asset_outages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->timestamp('started_at');
            $t->timestamp('ended_at')->nullable();
        });

        // aset yang sudah offline saat ini
        foreach (DB::table('assets')->where('is_online', false)->get() as $asset) {
            DB::table('asset_outages')->insert([
                'asset_id' => $asset->id,
                'started_at' => $asset->last_checked_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_outages');
    }
};
