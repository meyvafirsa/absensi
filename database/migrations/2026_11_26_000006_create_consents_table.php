<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')
                ->constrained('participants')
                ->restrictOnDelete();
            $table->foreignId('statement_version_id')
                ->constrained('statement_versions')
                ->restrictOnDelete();
            $table->string('reference_number', 60)->unique();
            $table->timestamp('approved_at')->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('document_path', 255)->nullable();
            $table->string('document_sha256', 64)->nullable();
            $table->timestamps();

            // Satu peserta hanya boleh memiliki satu persetujuan per versi surat.
            $table->unique(
                ['participant_id', 'statement_version_id'],
                'consents_participant_version_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};
