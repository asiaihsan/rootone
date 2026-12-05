<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_system_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->text('secret'); // encrypted, used to sign every request
            $table->timestamps();
        });

        // The log: one row for each time we send (or try to send) a webhook.
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_id')->constrained()->cascadeOnDelete();
            $table->string('event'); // version.published
            $table->unsignedInteger('version_number');
            $table->text('payload'); // the exact JSON we send, so every retry sends (and signs) the same
            $table->string('status')->default('pending'); // pending, retrying, success or failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedSmallInteger('response_status')->nullable(); // like 200 or 500
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhooks');
    }
};
