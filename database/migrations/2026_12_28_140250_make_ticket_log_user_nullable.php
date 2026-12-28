<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ticket_logs', fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable()->change());
    }

    public function down(): void
    {
        // dibiarkan nullable agar riwayat dari sistem tidak perlu dihapus
    }
};
