<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tokens', function (Blueprint $table) {
            $table->string('dark_value')->nullable()->after('value'); // null: the same in dark mode
        });

        Schema::table('contrast_pairs', function (Blueprint $table) {
            // Null when neither color has a dark value (dark mode looks the same as light).
            $table->float('dark_ratio')->nullable()->after('level');
            $table->string('dark_level')->nullable()->after('dark_ratio');
        });
    }

    public function down(): void
    {
        Schema::table('contrast_pairs', function (Blueprint $table) {
            $table->dropColumn(['dark_ratio', 'dark_level']);
        });

        Schema::table('tokens', function (Blueprint $table) {
            $table->dropColumn('dark_value');
        });
    }
};
