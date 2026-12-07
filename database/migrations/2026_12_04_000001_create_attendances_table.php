<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')
                ->unique()
                ->constrained('participants')
                ->cascadeOnDelete();
            $table->timestamp('checked_in_at')->index();
            $table->string('method', 20)->default('self');
            $table->foreignId('recorded_by_admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
