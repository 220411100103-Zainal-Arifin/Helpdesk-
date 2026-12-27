<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('reporter'));

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reporter_id')->constrained('users');
            $t->foreignId('technician_id')->nullable()->constrained('users');
            $t->foreignId('category_id')->constrained();
            $t->string('title');
            $t->text('description');
            $t->string('location');
            $t->string('priority')->default('medium');
            $t->string('status')->default('new');
            $t->timestamp('due_at')->nullable();
            $t->timestamp('assigned_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedInteger('waiting_minutes')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('categories');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};