<?php

namespace Database\Seeders;

use App\Models\StatementVersion;
use App\Support\CommitmentLetter;
use Illuminate\Database\Seeder;

class StatementVersionSeeder extends Seeder
{
    public function run(): void
    {
        if (StatementVersion::query()->exists()) {
            $this->command?->info('StatementVersionSeeder dilewati: versi Lembar Komitmen sudah tersedia.');

            return;
        }

        StatementVersion::query()->create([
            'version_number' => 1,
            'title' => CommitmentLetter::TITLE,
            'body' => CommitmentLetter::BODY,
            'is_active' => true,
            'published_at' => now(),
        ]);
    }
}
