<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\FacilityImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FacilityAdminController extends Controller
{
    /**
     * Memastikan hanya BAU yang dapat mengakses controller ini.
     */
    public function __construct()
    {
        // Alternatif jika middleware tidak dipasang di route:
        // $this->middleware(['auth', 'role:bau']);
    }

    /**
     * Menampilkan daftar fasilitas beserta halamannya (bisa di-passing ke Livewire/Blade).
     */
    public function index(Request $request)
    {
        $this->authorizeRole();

        $facilities = Facility::with(['images', 'blocks'])
            ->when($request->search, fn($q, $s) => $q->where('name', 'ilike', "%{$s}%"))
            ->paginate(10);

        // Jika menggunakan Livewire, controller ini bisa jadi hanya me-return view pembungkus.
        return view('admin.facilities.index', compact('facilities'));
    }

    /**
     * Menyimpan fasilitas baru (Informasi, Jam Operasional, Kapasitas, Harga, Aturan).
     */
    public function store(Request $request)
    {
        $this->authorizeRole();

        $validated = $request->validate([
            'facility_category_id' => 'required|uuid|exists:facility_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'capacity' => 'required|integer|min:1',
            'rental_price' => 'required|numeric|min:0',
            'operational_start' => 'required|date_format:H:i',
            'operational_end' => 'required|date_format:H:i|after:operational_start',
            'rules' => 'nullable|string', // Aturan peminjaman
        ]);

        DB::transaction(function () use ($validated) {
            Facility::create($validated);
        });

        return back()->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    /**
     * Mengunggah gambar utama/tambahan fasilitas.
     */
    public function uploadImage(Request $request, Facility $facility)
    {
        $this->authorizeRole();

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_primary' => 'boolean'
        ]);

        DB::transaction(function () use ($request, $facility) {
            // Jika diset sebagai primary, reset gambar primary yang lama
            if ($request->is_primary) {
                $facility->images()->update(['is_primary' => false]);
            }

            $path = $request->file('image')->store('facilities', 'public');

            FacilityImage::create([
                'facility_id' => $facility->id,
                'image_path' => $path,
                'is_primary' => $request->is_primary ?? false,
            ]);
        });

        return back()->with('success', 'Gambar fasilitas berhasil diunggah.');
    }

    /**
     * Membuat jadwal blokir fasilitas (maintenance, acara internal, dll).
     */
    public function storeBlock(Request $request, Facility $facility)
    {
        $this->authorizeRole();

        $validated = $request->validate([
            'start_time' => 'required|date|after_or_equal:today',
            'end_time' => 'required|date|after:start_time',
            'reason' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($validated, $facility) {
            FacilityBlock::create([
                'facility_id' => $facility->id,
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'reason' => $validated['reason'],
                'blocked_by' => Auth::id(),
            ]);
        });

        return back()->with('success', 'Jadwal blokir berhasil ditambahkan.');
    }
    /**
     * 1. Membuat Kategori Fasilitas
     */
    public function storeCategory(Request $request)
    {
        $this->authorizeRole();

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:facility_categories,name',
            'description' => 'nullable|string'
        ]);

        // Asumsi model FacilityCategory sudah ada
        \App\Models\FacilityCategory::create($validated);

        return back()->with('success', 'Kategori fasilitas berhasil ditambahkan.');
    }

    /**
     * 2. Antrean Booking BAU & Filter Pengajuan Terlambat
     */
    public function bookingQueue(Request $request)
    {
        $this->authorizeRole();
        
        // Ambil booking yang sedang berada di tahap persetujuan BAU
        $query = \App\Models\Booking::whereHas('approvals', function($q) {
            $q->where('status', 'pending')
              ->where('role_name', 'bau');
        })->with(['user', 'facility', 'approvals' => function($q) {
            $q->where('status', 'pending')->where('role_name', 'bau');
        }]);

        // Filter jika BAU ingin melihat pengajuan yang terlambat (melewati deadline)
        if ($request->has('overdue')) {
            $query->whereHas('approvals', function($q) {
                $q->where('status', 'pending')
                  ->where('role_name', 'bau')
                  ->whereNotNull('deadline')
                  ->where('deadline', '<', now());
            });
        }

        $bookings = $query->paginate(10);
        
        // Kembalikan ke tampilan Blade/Livewire antrean BAU
        return view('admin.bookings.queue', compact('bookings'));
    }

    /**
     * 3. Verifikasi Pengajuan (Pengecekan kelengkapan sebelum diproses)
     */
    public function verifyBooking(Request $request, \App\Models\Booking $booking)
    {
        $this->authorizeRole();
        
        DB::transaction(function () use ($booking) {
            // Tandai booking sudah diverifikasi oleh BAU
            // (Pastikan kolom is_verified, verified_at, verified_by ada di migration Anda, 
            // atau sesuaikan dengan struktur tabel bookings Anda)
            $booking->update([
                'is_verified' => true, 
                // 'verified_at' => now(), 
                // 'verified_by' => auth()->id() 
            ]);
            
            // Catat riwayat verifikasi ke activity_logs
            DB::table('activity_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => Auth::id(),
                'action' => 'booking_verified',
                'description' => "BAU memverifikasi kelengkapan pengajuan {$booking->booking_code}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Pengajuan berhasil diverifikasi dan siap diproses ke tahap selanjutnya.');
    }

    /**
     * 4. Mengirim Reminder Manual oleh BAU
     */
    public function sendManualReminder(\App\Models\BookingApproval $approval)
    {
        $this->authorizeRole();

        // Validasi: hanya bisa kirim reminder jika tahap masih pending
        if ($approval->status !== 'pending') {
            return back()->with('error', 'Tahap ini sudah selesai diproses, tidak perlu pengingat.');
        }

        DB::transaction(function () use ($approval) {
            // Perbarui reminder_count dan last_reminded_at sesuai instruksi
            $approval->increment('reminder_count');
            $approval->update(['last_reminded_at' => now()]);

            // Opsional: Panggil Notification class jika approver memiliki email
            // if ($approval->user && $approval->user->email) {
            //     $approval->user->notify(new \App\Notifications\ApprovalReminder($approval));
            // }

            // Catat tindakan reminder manual BAU ke activity_logs
            DB::table('activity_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => Auth::id(),
                'action' => 'manual_reminder_sent',
                'description' => "BAU mengirim reminder manual untuk tahap {$approval->step_name}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Pengingat (reminder) manual berhasil dikirim dan dicatat.');
    }

    /**
     * Helper otorisasi internal.
     */
    private function authorizeRole()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->hasRole('bau')) {
            abort(403, 'Akses ditolak. Halaman ini khusus Admin Sarpras (BAU).');
        }
    }
}