<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\FacilityCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesRedesignTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    protected function setUp(): void
    {
        parent::setUp();

        $category = FacilityCategory::create([
            'name' => 'Auditorium & Gedung Serbaguna',
            'description' => 'Gedung besar untuk acara resmi dan seminar',
        ]);

        $this->facility = Facility::create([
            'code' => 'GRH-01',
            'name' => 'Graha Polinema',
            'facility_category_id' => $category->id,
            'capacity' => 2500,
            'location' => 'Gedung Graha Lantai 1',
            'opening_time' => '07:00:00',
            'closing_time' => '22:00:00',
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'description' => 'Fasilitas gedung serbaguna utama untuk kegiatan besar.',
        ]);
    }

    public function test_mascot_siprima_asset_file_exists(): void
    {
        $this->assertFileExists(public_path('images/mascot-siprima.png'));
        $this->assertGreaterThan(100000, filesize(public_path('images/mascot-siprima.png')));
    }

    public function test_navbar_has_login_and_no_guest_button(): void
    {
        $routes = ['home', 'fasilitas.index', 'panduan', 'guest.track.index'];

        foreach ($routes as $route) {
            $response = $this->get(route($route))->assertOk();

            // Navbar must have Login button
            $response->assertSee('Login</a>', false);
            $response->assertSee(route('login'), false);

            // Navbar MUST NOT have 'Pinjam sebagai Tamu' in the navbar header
            $headerHtml = $this->extractHeaderHtml($response->getContent());
            $this->assertStringNotContainsString('Pinjam sebagai Tamu', $headerHtml);
            $this->assertStringNotContainsString('Masuk Internal', $headerHtml);

            // Navbar MUST have hamburger button and collapsible drawer
            $response->assertSee('id="sf-mobile-menu-toggle"', false);
            $response->assertSee('id="sf-mobile-drawer"', false);
            $response->assertSee('aria-controls="sf-mobile-drawer"', false);
        }
    }

    public function test_beranda_hero_redesign_and_siprima_mascot(): void
    {
        $response = $this->get(route('home'))->assertOk();

        // 1. Heading baru
        $response->assertSee('Platform Peminjaman Fasilitas Polinema');
        $response->assertDontSee('Portofolio fasilitas kampus Polinema');

        // 2. Teks kecil "LAYANAN RESMI SARANA POLINEMA" dihapus
        $response->assertDontSee('LAYANAN RESMI SARANA POLINEMA', false);
        $response->assertDontSee('Layanan resmi sarana Polinema', false);

        // 3. Deskripsi hero baru
        $response->assertSee('Temukan fasilitas kampus, periksa ketersediaan jadwal, dan ajukan peminjaman dengan mudah melalui SIFORA.');

        // 4. CTA Hero tanpa tanda panah
        $response->assertSee('Ajukan sebagai Tamu</a>', false);
        $response->assertSee('Lihat Fasilitas</a>', false);
        $response->assertDontSee('Ajukan sebagai Tamu →');
        $response->assertDontSee('Ajukan sebagai Tamu <span aria-hidden="true">→</span>', false);

        // 5. Maskot SIPRIMA
        $this->assertMatchesRegularExpression(
            '/src="'.preg_quote(asset('images/mascot-siprima.png'), '/').'(?:\?v=[A-Za-z0-9._-]+)?"/',
            $response->getContent()
        );
        $response->assertSee('alt="Maskot SIPRIMA Polinema"', false);
        $response->assertSee('class="sf-mascot-img"', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertDontSee('building-calendar.webp');

        // 6. Statistik database tanpa elemen pseudo "QR Surat terverifikasi"
        $response->assertSee('Fasilitas aktif');
        $response->assertSee('Kategori');
        $response->assertDontSee('Surat terverifikasi');
        $response->assertDontSee('QR</strong>', false);
    }

    public function test_katalog_fasilitas_removes_whitespace_and_help_card(): void
    {
        $response = $this->get(route('fasilitas.index'))->assertOk();

        // 1. Tombol kembali tanpa panah
        $response->assertSee('Kembali ke Beranda</a>', false);
        $response->assertDontSee('← Kembali ke beranda');

        // 2. Kartu fasilitas tanpa panah
        $response->assertSee('Lihat Detail &amp; Jadwal</a>', false);
        $response->assertDontSee('Lihat detail &amp; jadwal →');
        $response->assertDontSee('Lihat detail &amp; jadwal <span aria-hidden="true">→</span>', false);

        // 3. Kartu bantuan fasilitas khusus dihapus dari konten katalog
        $contentHtml = $this->extractMainContent($response->getContent());
        $this->assertStringNotContainsString('class="sf-help-card"', $contentHtml);
        $this->assertStringNotContainsString('class="sf-help-icon"', $contentHtml);
    }

    public function test_detail_fasilitas_removes_decorative_arrow(): void
    {
        $response = $this->get(route('fasilitas.show', ['facility' => $this->facility->code]))->assertOk();

        // Tombol ajukan peminjaman tanpa panah
        $response->assertSee('Ajukan Peminjaman</a>', false);
        $response->assertDontSee('Ajukan peminjaman <span aria-hidden="true">→</span>', false);
    }

    public function test_panduan_uses_book_open_svg_icon(): void
    {
        $response = $this->get(route('panduan'))->assertOk();

        // Hero art Panduan menggunakan ikon buku SVG (bukan ≡)
        $response->assertSee('class="sf-guide-book-icon"', false);
        $response->assertSee('<svg', false);
        $response->assertDontSee('<span>≡</span>', false);
        $response->assertSee('Panduan SIFORA');
    }

    public function test_unified_footer_on_all_public_pages(): void
    {
        $pages = [
            route('home'),
            route('fasilitas.index'),
            route('panduan'),
            route('guest.track.index'),
            route('fasilitas.show', ['facility' => $this->facility->code]),
        ];

        foreach ($pages as $url) {
            $response = $this->get($url)->assertOk();

            // Footer identitas & kampus
            $response->assertSee('class="sf-public-footer"', false);
            $response->assertSee('Politeknik Negeri Malang');
            $response->assertSee('Jl. Soekarno Hatta No. 9');

            // Jam operasional resmi terverifikasi
            $response->assertSee('Senin – Jumat, 07.30 – 16.00 WIB');

            // Informasi fasilitas khusus dipindah ke footer
            $response->assertSee('Fasilitas Khusus &amp; Bantuan', false);
            $response->assertSee('Butuh fasilitas khusus atau laboratorium teknik bersama? Hubungi Tim Layanan Rumah Tangga &amp; Sarpras Gedung Pusat Polinema.', false);

            // Tautan footer
            $response->assertSee('Kembali ke atas</a>', false);
            $response->assertDontSee('Kembali ke atas ↑');
        }
    }

    public function test_document_verification_back_link_has_no_arrow(): void
    {
        $response = $this->get(route('verifikasi'))->assertOk();
        $response->assertSee('Kembali ke Beranda</a>', false);
        $response->assertDontSee('← Beranda');
    }

    public function test_guest_booking_wizard_remains_fully_accessible(): void
    {
        $response = $this->get(route('guest.booking.create'))->assertOk();
        $response->assertSee('Ajukan peminjaman fasilitas');
        $response->assertSee('Graha Polinema');
        $response->assertSee('id="guest-booking-form"', false);
    }

    private function extractHeaderHtml(string $html): string
    {
        if (preg_match('/<header[^>]*>(.*?)<\/header>/s', $html, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function extractMainContent(string $html): string
    {
        if (preg_match('/<main[^>]*>(.*?)<\/main>/s', $html, $matches)) {
            return $matches[1];
        }
        return '';
    }
}
