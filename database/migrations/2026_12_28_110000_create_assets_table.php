<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('type');
            $t->string('location');
            $t->timestamps();
        });

        Schema::table('tickets', fn (Blueprint $t) => $t->foreignId('asset_id')->nullable()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $t) => $t->dropConstrainedForeignId('asset_id'));
        Schema::dropIfExists('assets');
    }
};
