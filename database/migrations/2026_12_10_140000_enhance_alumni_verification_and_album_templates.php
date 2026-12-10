<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni_verification_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('alumni_verification_requests', 'legacy_program_name')) {
                $table->string('legacy_program_name', 200)->nullable()->after('alumni_program_id');
            }
            if (!Schema::hasColumn('alumni_verification_requests', 'legacy_year')) {
                $table->string('legacy_year', 10)->nullable()->after('legacy_program_name');
            }
            if (!Schema::hasColumn('alumni_verification_requests', 'notes')) {
                $table->text('notes')->nullable()->after('certificate_scan_path');
            }
        });

        Schema::table('user_alumni', function (Blueprint $table) {
            if (!Schema::hasColumn('user_alumni', 'source')) {
                $table->string('source', 30)->default('manual_verification')->after('verification_status');
            }
        });

        if (!Schema::hasTable('alumni_album_templates')) {
            Schema::create('alumni_album_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('paper_size', 30)->default('a4_portrait');
                $table->unsignedTinyInteger('columns')->default(2);
                $table->unsignedTinyInteger('rows_per_page')->default(3);
                $table->string('bg_color', 20)->default('#ffffff');
                $table->string('accent_color', 20)->default('#059669');
                $table->string('header_title', 200)->default('Album Resmi Alumni Institut Hijau Indonesia');
                $table->string('header_subtitle', 300)->nullable();
                $table->json('layout_config')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_album_templates');

        Schema::table('user_alumni', function (Blueprint $table) {
            if (Schema::hasColumn('user_alumni', 'source')) {
                $table->dropColumn('source');
            }
        });

        Schema::table('alumni_verification_requests', function (Blueprint $table) {
            foreach (['legacy_program_name', 'legacy_year', 'notes'] as $col) {
                if (Schema::hasColumn('alumni_verification_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
