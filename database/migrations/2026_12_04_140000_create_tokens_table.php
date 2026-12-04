<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_system_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type'); // color, spacing, typography or radius
            $table->string('value');
            $table->string('group')->nullable();
            $table->text('description')->nullable();
            $table->string('source')->default('manual'); // manual or figma
            $table->timestamps();

            $table->unique(['design_system_id', 'name']); // same name is fine in another system
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tokens');
    }
};
