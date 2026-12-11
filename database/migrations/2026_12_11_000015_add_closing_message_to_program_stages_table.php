<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_stages', function (Blueprint $table) {
            $table->longText('closing_message')->nullable()->after('instruction');
        });
    }

    public function down(): void
    {
        Schema::table('program_stages', function (Blueprint $table) {
            $table->dropColumn('closing_message');
        });
    }
};