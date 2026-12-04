<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_system_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_system_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role'); // owner, editor or viewer
            $table->timestamps();

            $table->unique(['design_system_id', 'user_id']); // one role per person
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_system_user');
    }
};
