<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_systems', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->string('figma_file_key')->nullable();
            $table->text('figma_token')->nullable(); // text, because the encrypted value is long
            $table->foreignId('owner_id')->constrained('users'); // who created it
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_systems');
    }
};
