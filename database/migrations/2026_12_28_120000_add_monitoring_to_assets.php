<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $t) {
            $t->string('ip_address', 45)->nullable();
            $t->boolean('is_online')->nullable();
            $t->unsignedTinyInteger('fail_count')->default(0);
            $t->timestamp('last_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assets', fn (Blueprint $t) => $t->dropColumn(['ip_address', 'is_online', 'fail_count', 'last_checked_at']));
    }
};
