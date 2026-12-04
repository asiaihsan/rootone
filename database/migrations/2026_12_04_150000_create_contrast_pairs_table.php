<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contrast_pairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_system_id')->constrained()->cascadeOnDelete();
            // Deleting a token also deletes its pairs.
            $table->foreignId('foreground_token_id')->constrained('tokens')->cascadeOnDelete();
            $table->foreignId('background_token_id')->constrained('tokens')->cascadeOnDelete();
            $table->float('ratio');
            $table->string('level'); // AAA, AA, AA-large or fail
            $table->timestamps();

            $table->unique(['foreground_token_id', 'background_token_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contrast_pairs');
    }
};
