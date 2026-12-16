<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('complaint_evidences', function (Blueprint $table): void {
            $table->longText('file_content')->nullable()->after('file_size');
        });

        Schema::table('complaint_status_histories', function (Blueprint $table): void {
            $table->string('evidence_path')->nullable()->after('note');
            $table->string('evidence_original_name')->nullable()->after('evidence_path');
            $table->string('evidence_mime_type', 120)->nullable()->after('evidence_original_name');
            $table->unsignedBigInteger('evidence_size')->nullable()->after('evidence_mime_type');
            $table->longText('evidence_content')->nullable()->after('evidence_size');
        });
    }

    public function down(): void
    {
        Schema::table('complaint_status_histories', function (Blueprint $table): void {
            $table->dropColumn([
                'evidence_path',
                'evidence_original_name',
                'evidence_mime_type',
                'evidence_size',
                'evidence_content',
            ]);
        });

        Schema::table('complaint_evidences', function (Blueprint $table): void {
            $table->dropColumn('file_content');
        });
    }
};
