<?php

namespace Tests\Feature\Frontend;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class LocalTailwindAssetsTest extends TestCase
{
    public function test_blade_templates_do_not_load_tailwind_play_cdn_or_runtime_theme_config(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($files as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            $this->assertStringNotContainsString(
                '<script src="https://cdn.tailwindcss.com"',
                $contents,
                "Tailwind Play CDN masih dimuat oleh {$file->getPathname()}."
            );
            $this->assertStringNotContainsString(
                'js/sifora/theme-config.js',
                $contents,
                "Konfigurasi Tailwind runtime masih dimuat oleh {$file->getPathname()}."
            );
        }
    }

    public function test_primary_layouts_and_standalone_auth_pages_load_local_vite_bundle(): void
    {
        $templates = [
            resource_path('views/layouts/dashboard.blade.php'),
            resource_path('views/layouts/sifora.blade.php'),
            resource_path('views/auth/verify-email.blade.php'),
            resource_path('views/auth/reset-password.blade.php'),
            resource_path('views/auth/forgot-password.blade.php'),
            resource_path('views/auth/password-change.blade.php'),
            resource_path('views/auth/register.blade.php'),
        ];

        foreach ($templates as $template) {
            $this->assertStringContainsString(
                "@vite(['resources/css/app.css', 'resources/js/app.js'])",
                file_get_contents($template),
                "Bundle Vite lokal belum dimuat oleh {$template}."
            );
        }
    }

    public function test_css_first_theme_defines_sifora_tokens_and_scans_application_sources(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach ([
            "@source '../views/**/*.blade.php'",
            "@source '../js/**/*.js'",
            "@source '../../app/**/*.php'",
            '--color-background: #f4f5fb',
            '--color-secondary: #4f46e5',
            "--font-body-md: 'Plus Jakarta Sans', sans-serif",
            '--text-body-md: 14px',
            '--radius-xl: 1.25rem',
            '--shadow-md:',
        ] as $expected) {
            $this->assertStringContainsString($expected, $css);
        }
    }
}
