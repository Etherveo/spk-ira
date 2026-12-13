<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class DesignSystemComplianceTest extends TestCase
{
    /**
     * Pola elemen klik atau handler interaktif mentah yang dilarang di file halaman Blade
     * (harus memakai komponen Design System di resources/views/components/).
     *
     * @return array<string, string>
     */
    private function forbiddenPatterns(): array
    {
        return [
            'tag_a_mentah' => '/<a\b/i',
            'tag_button_mentah' => '/<button\b/i',
            'input_submit_mentah' => '/<input\b[^>]*\btype\s*=\s*["\']?submit["\']?/i',
            'atribut_onclick' => '/\bonclick\s*=/i',
            'role_button_mentah' => '/\brole\s*=\s*["\']button["\']/i',
            'tag_summary_mentah' => '/<summary\b/i',
            'alpine_shorthand_click' => '/@click\b/i',
            'alpine_xon_click' => '/\bx-on:click\b/i',
            'livewire_click' => '/\bwire:click\b/i',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function scanBladeContent(string $content): array
    {
        $hits = [];
        foreach ($this->forbiddenPatterns() as $name => $regex) {
            if (preg_match($regex, $content) === 1) {
                $hits[] = $name;
            }
        }

        return $hits;
    }

    public function test_semua_view_halaman_bebas_dari_elemen_klik_non_komponen(): void
    {
        $viewsRoot = resource_path('views');
        $componentsRoot = realpath(resource_path('views/components'));

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($viewsRoot)
        );

        $checkedCount = 0;
        $violations = [];

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false) {
                continue;
            }

            // Abaikan folder komponen Design System itu sendiri
            if ($componentsRoot !== false && str_starts_with($realPath, $componentsRoot . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $checkedCount++;
            $content = (string) file_get_contents($realPath);
            $hits = $this->scanBladeContent($content);

            if (! empty($hits)) {
                $relPath = str_replace($viewsRoot . DIRECTORY_SEPARATOR, '', $realPath);
                $violations[] = "{$relPath}: " . implode(', ', $hits);
            }
        }

        $this->assertGreaterThanOrEqual(3, $checkedCount, 'Minimal harus memeriksa layout, login, dan dashboard.');
        $this->assertEmpty(
            $violations,
            "Ditemukan elemen klik non-komponen di halaman Blade:\n" . implode("\n", $violations)
        );
    }

    public function test_guard_regex_menangkap_seluruh_9_pola_terlarang(): void
    {
        $samples = [
            'tag_a_mentah' => '<a href="/dashboard">Link</a>',
            'tag_button_mentah' => '<button type="button">Klik</button>',
            'input_submit_mentah' => '<input type="submit" value="Kirim">',
            'atribut_onclick' => '<div onclick="alert(1)">Klik</div>',
            'role_button_mentah' => '<div role="button" tabindex="0">Klik</div>',
            'tag_summary_mentah' => '<details><summary>Buka</summary></details>',
            'alpine_shorthand_click' => '<div @click="open = true">Buka</div>',
            'alpine_xon_click' => '<div x-on:click="open = true">Buka</div>',
            'livewire_click' => '<div wire:click="simpan">Simpan</div>',
        ];

        foreach ($samples as $expectedRule => $html) {
            $hits = $this->scanBladeContent($html);
            $this->assertContains(
                $expectedRule,
                $hits,
                "Pola {$expectedRule} gagal terdeteksi oleh guard test."
            );
        }
    }

    public function test_semua_view_bebas_dari_istilah_tahap_internal(): void
    {
        $viewsRoot = resource_path('views');

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($viewsRoot)
        );

        $violations = [];

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false) {
                continue;
            }

            $content = (string) file_get_contents($realPath);
            if (preg_match('/\bTahap\s+[1-9]\b/i', $content) === 1) {
                $relPath = str_replace($viewsRoot . DIRECTORY_SEPARATOR, '', $realPath);
                $violations[] = $relPath;
            }
        }

        $this->assertEmpty(
            $violations,
            "Istilah internal tahapan masih ditemukan di tampilan UI:\n" . implode("\n", $violations)
        );
    }
}
