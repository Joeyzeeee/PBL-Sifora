<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\MaintenanceTask;
use App\Models\Payment;
use App\Models\RentalInvoice;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $demoIds = Booking::where('pricing_snapshot->production_demo', true)->select('id');
        $officialReport = ! \App\Support\ProductionDemo::enabled();
        $bookings = Booking::query()->whereIn('id', $demoIds, 'and', $officialReport)
            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($data['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));

        return view('admin.reports.index', [
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'bookingCount' => (clone $bookings)->count(),
            'approvedCount' => (clone $bookings)->where('status', 'approved')->count(),
            'facilityCount' => Facility::count(),
            'invoiceOpenCount' => RentalInvoice::where('status', 'issued')->whereIn('booking_id', $demoIds, 'and', $officialReport)->count(),
            'paidCount' => Payment::where('status', 'paid')->whereIn('booking_id', $demoIds, 'and', $officialReport)->count(),
            'maintenancePendingCount' => MaintenanceTask::where('status', 'pending_verification')->count(),
            'recentBookings' => $bookings->with(['facility', 'user', 'guestApplicant'])->latest()->limit(30)->get(),
        ]);
    }
}
