<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tokens', function (Blueprint $table) {
            // The token this one refers to, like button-bg -> primary-500. Null for a normal token.
            // The API refuses to delete a token that others refer to; nullOnDelete is only a safety net.
            $table->foreignId('alias_of_id')->nullable()->after('value')->constrained('tokens')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tokens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('alias_of_id');
        });
    }
};
