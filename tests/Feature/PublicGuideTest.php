<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_share_four_link_navigation_with_lacak_visible(): void
    {
        foreach (['home', 'fasilitas.index', 'panduan'] as $routeName) {
            $response = $this->get(route($routeName))->assertOk();
            $response->assertSee('class="sf-main-nav"', false)
                ->assertSee('class="sf-mobile-nav"', false)
                ->assertSee('href="'.route('guest.track.index').'"', false)
                ->assertDontSee('sf-public-nav-links');
            $this->assertSame(2, substr_count($response->getContent(), '<details class="sf-nav-menu">'));
            $response->assertSee('href="'.route('fasilitas.index').'">Katalog Fasilitas</a>', false)
                ->assertSee('href="'.route('guest.booking.create').'">Pinjam Fasilitas</a>', false);
        }

        $this->get(route('guest.booking.create'))->assertOk();
    }

    public function test_guide_is_separate_and_downloads_a_pdf(): void
    {
        $this->get(route('panduan'))
            ->assertOk()
            ->assertSee('Persyaratan peminjaman')
            ->assertSee('Alur peminjaman')
            ->assertSee('Unduh panduan PDF');

        $response = $this->get(route('panduan.pdf'))->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
        $this->assertStringContainsString('%%EOF', $response->getContent());
    }
}
