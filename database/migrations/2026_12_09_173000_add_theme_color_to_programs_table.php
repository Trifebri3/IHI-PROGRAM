<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('programs', 'theme_color')) {
            Schema::table('programs', function (Blueprint $table) {
                $table->string('theme_color', 20)->default('#059669')->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('programs', 'theme_color')) {
            Schema::table('programs', function (Blueprint $table) {
                $table->dropColumn('theme_color');
            });
        }
    }
};
