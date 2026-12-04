<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_system_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number'); // 1, 2, 3...
            $table->text('notes')->nullable();
            $table->json('snapshot'); // a copy of all tokens at publish time
            $table->foreignId('published_by')->constrained('users');
            $table->timestamps();

            $table->unique(['design_system_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versions');
    }
};
