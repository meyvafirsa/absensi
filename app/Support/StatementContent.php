<?php

namespace App\Support;

class StatementContent
{
    /**
     * Mengurai isi Lembar Komitmen menjadi blok yang aman dirender.
     *
     * Penanda yang didukung:
     * - "# Teks"    → subjudul Lembar Komitmen (tampil di tengah)
     * - "## Teks"   → judul bagian
     * - "| a | b |" → tabel; baris pertama menjadi header
     * - "- Teks"    → butir daftar
     * - "**Teks**"  → teks tebal di dalam paragraf, judul, daftar, atau tabel
     * - baris kosong memisahkan blok
     *
     * Semua teks tetap di-escape saat dirender, sehingga penanda ini tidak
     * membuka celah HTML/script dari input admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function parse(?string $body): array
    {
        $lines = preg_split('/\R/u', (string) $body) ?: [];
        $blocks = [];
        $paragraph = [];
        $list = [];
        $table = [];

        $flushParagraph = function () use (&$paragraph, &$blocks): void {
            if ($paragraph === []) {
                return;
            }

            $blocks[] = [
                'type' => 'paragraph',
                'text' => implode("\n", $paragraph),
            ];

            $paragraph = [];
        };

        $flushList = function () use (&$list, &$blocks): void {
            if ($list === []) {
                return;
            }

            $blocks[] = [
                'type' => 'list',
                'items' => $list,
            ];

            $list = [];
        };

        $flushTable = function () use (&$table, &$blocks): void {
            if ($table === []) {
                return;
            }

            $rows = [];

            foreach ($table as $index => $line) {
                $cells = array_map('trim', explode('|', trim($line, " \t|")));

                if ($index === 1 && self::isSeparatorRow($cells)) {
                    continue;
                }

                $rows[] = $cells;
            }

            if ($rows !== []) {
                $headers = array_shift($rows);
                $columnCount = count($headers);

                $rows = array_map(
                    function (array $cells) use ($columnCount): array {
                        $cells = array_slice($cells, 0, $columnCount);

                        return array_pad($cells, $columnCount, '');
                    },
                    $rows
                );

                $blocks[] = [
                    'type' => 'table',
                    'headers' => $headers,
                    'rows' => $rows,
                ];
            }

            $table = [];
        };

        $flushAll = function () use ($flushParagraph, $flushList, $flushTable): void {
            $flushParagraph();
            $flushList();
            $flushTable();
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $flushAll();

                continue;
            }

            if (str_starts_with($trimmed, '## ')) {
                $flushAll();
                $blocks[] = [
                    'type' => 'heading',
                    'text' => trim(substr($trimmed, 3)),
                ];

                continue;
            }

            if (str_starts_with($trimmed, '# ')) {
                $flushAll();
                $blocks[] = [
                    'type' => 'subheading',
                    'text' => trim(substr($trimmed, 2)),
                ];

                continue;
            }

            if (str_starts_with($trimmed, '|') && substr_count($trimmed, '|') >= 2) {
                $flushParagraph();
                $flushList();
                $table[] = $trimmed;

                continue;
            }

            if (str_starts_with($trimmed, '- ') || str_starts_with($trimmed, '* ')) {
                $flushParagraph();
                $flushTable();
                $list[] = trim(substr($trimmed, 2));

                continue;
            }

            $flushList();
            $flushTable();
            $paragraph[] = $line;
        }

        $flushAll();

        return $blocks;
    }

    /**
     * Menebalkan bagian teks yang diapit penanda **dua bintang**.
     *
     * Teks di-escape lebih dulu, baru penanda diubah menjadi <strong>,
     * sehingga HTML dari input admin tetap tidak dapat dieksekusi.
     */
    public static function inline(?string $text): string
    {
        $escaped = e((string) $text);

        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped) ?? $escaped;
    }

    /**
     * @param  array<int, string>  $cells
     */
    private static function isSeparatorRow(array $cells): bool
    {
        if ($cells === []) {
            return false;
        }

        foreach ($cells as $cell) {
            if (preg_match('/^:?-{3,}:?$/', $cell) !== 1) {
                return false;
            }
        }

        return true;
    }
}
