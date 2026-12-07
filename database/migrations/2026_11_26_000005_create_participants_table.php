<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('personal_number', 50)->unique();
            $table->string('name', 150)->index();
            $table->foreignId('office_unit_id')
                ->constrained('office_units')
                ->restrictOnDelete();
            $table->string('uker_code', 30)->index();
            $table->string('branch_office', 150)->index();
            $table->string('email', 150)->nullable()->unique();
            $table->string('phone', 30)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
