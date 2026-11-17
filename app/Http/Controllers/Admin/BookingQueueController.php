<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Support\FacilityAvailability;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingQueueController extends Controller
{
    public function index(Request $request): View
    {
        return $this->renderQueue($request, 'all');
    }

    public function verification(Request $request): View
    {
        return $this->renderQueue($request, 'verification');
    }

    public function dispositions(Request $request): View
    {
        return $this->renderQueue($request, 'disposition');
    }

    public function approvals(Request $request): View
    {
        return $this->renderQueue($request, 'approval');
    }

    public function show(Request $request, Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'tab' => ['nullable', 'in:summary,documents,application,history,payment'],
        ]);

        $booking->load([
            'user',
            'guestApplicant',
            'organization',
            'facility.images',
            'documents.uploader',
            'approvals.approver',
            'statusHistories.changer',
            'dispositions',
            'payments',
            'invoices.payment',
        ]);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'activeTab' => $validated['tab'] ?? 'summary',
            'conflicts' => $booking->guestApplicant ? FacilityAvailability::conflictCounts($booking) : null,
        ]);
    }

    private function renderQueue(Request $request, string $queue): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:submitted,under_review,revision_required,awaiting_payment,payment_expired,approved,rejected,cancelled,completed'],
            'facility' => ['nullable', 'uuid'],
            'invoice' => ['nullable', 'boolean'],
        ]);

        $invoiceMode = $queue === 'all' && (bool) ($validated['invoice'] ?? false);

        $query = Booking::query()
            ->with(['user', 'guestApplicant', 'organization', 'facility', 'invoices.payment', 'payments'])
            ->withCount(['documents', 'approvals']);

        $this->applyQueue($query, $queue);
        if ($invoiceMode) {
            $query->where('applicant_type', 'external')
                ->where(fn (Builder $q) => $q->whereHas('invoices')
                    ->orWhereIn('status', ['awaiting_payment', 'payment_expired']));
        }

        $query
            ->when($validated['q'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.trim($search).'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('booking_code', 'like', $term)
                        ->orWhere('event_name', 'like', $term)
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $term))
                        ->orWhereHas('guestApplicant', fn (Builder $guest) => $guest->where('name', 'like', $term)->orWhere('institution_name', 'like', $term))
                        ->orWhereHas('organization', fn (Builder $organization) => $organization->where('name', 'like', $term));
                });
            })
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['facility'] ?? null, fn (Builder $query, string $facility) => $query->where('facility_id', $facility));

        $bookings = $query->latest('submitted_at')->latest()->paginate(10)->withQueryString();
        $bookings->getCollection()->each(function (Booking $booking): void {
            if ($booking->guestApplicant) {
                $booking->setAttribute('schedule_conflicts', FacilityAvailability::conflictCounts($booking));
            }
        });

        $baseStats = Booking::query();
        if ($invoiceMode) {
            $baseStats->where('applicant_type', 'external')
                ->where(fn (Builder $q) => $q->whereHas('invoices')
                    ->orWhereIn('status', ['awaiting_payment', 'payment_expired']));
            $stats = [
                'total' => (clone $baseStats)->count(),
                'needs_attention' => (clone $baseStats)->where('status', 'awaiting_payment')->count(),
                'approved' => (clone $baseStats)->whereIn('status', ['approved', 'completed'])->count(),
            ];
        } else {
            $stats = [
                'total' => (clone $baseStats)->count(),
                'needs_attention' => (clone $baseStats)->whereIn('status', ['submitted', 'under_review', 'revision_required'])->count(),
                'approved' => (clone $baseStats)->where('status', 'approved')->count(),
            ];
        }

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name']),
            'stats' => $stats,
            'queue' => $queue,
            'meta' => $invoiceMode ? [
                'title' => 'Pembayaran Eksternal',
                'description' => 'Monitoring tagihan sewa dan status verifikasi pembayaran penyewaan Graha pihak eksternal.',
                'empty' => 'Belum ada transaksi invoice atau pembayaran pihak eksternal.',
            ] : $this->queueMeta($queue),
            'invoiceMode' => $invoiceMode,
        ]);
    }

    private function applyQueue(Builder $query, string $queue): void
    {
        match ($queue) {
            'verification' => $query->where('status', 'submitted'),
            'disposition' => $query->whereHas('dispositions'),
            'approval' => $query->whereHas('approvals', fn (Builder $approval) => $approval->where('status', 'pending')),
            default => null,
        };
    }

    private function queueMeta(string $queue): array
    {
        return match ($queue) {
            'verification' => [
                'title' => 'Pengajuan Perlu Verifikasi',
                'description' => 'Periksa kelengkapan awal dan jadwal sebelum pengajuan diteruskan.',
                'empty' => 'Tidak ada pengajuan yang menunggu verifikasi.',
            ],
            'disposition' => [
                'title' => 'Proses Disposisi',
                'description' => 'Pantau pengajuan yang telah diteruskan kepada unit pelaksana.',
                'empty' => 'Belum ada pengajuan dalam proses disposisi.',
            ],
            'approval' => [
                'title' => 'Monitoring Persetujuan',
                'description' => 'Pantau tahapan persetujuan yang masih aktif tanpa membuka setiap berkas.',
                'empty' => 'Tidak ada tahapan persetujuan yang sedang menunggu.',
            ],
            default => [
                'title' => 'Semua Pengajuan',
                'description' => 'Cari dan pantau seluruh pengajuan peminjaman sarana prasarana.',
                'empty' => 'Belum ada pengajuan peminjaman.',
            ],
        };
    }
}
