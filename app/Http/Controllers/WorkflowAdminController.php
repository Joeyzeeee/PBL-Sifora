<?php

namespace App\Http\Controllers;

use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkflowAdminController extends Controller
{
    /**
     * Memastikan hanya BAU yang dapat mengakses controller ini.
     */
    public function __construct()
    {
        // $this->middleware(['auth', 'role:bau']);
    }

    /**
     * Membuat versi workflow baru dan secara otomatis mengarsipkan yang lama.
     */
    public function store(Request $request)
    {
        $this->authorizeRole();

        // 1. Validasi Data Input Dasar
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'applicant_type' => 'required|in:individual,organization',
            'steps' => 'required|array|min:1',
            'steps.*.step_name' => 'required|string|max:255',
            // Validasi Role: Hanya boleh 4 jenis role ini
            'steps.*.role_name' => 'required|in:organization_lead,advisor,bau,leadership',
            'steps.*.step_order' => 'required|integer|min:1',
            'steps.*.deadline_hours' => 'required|integer|min:0',
        ]);

        // 2. Validasi Khusus: Advisor dan Organization Lead hanya untuk organisasi
        if ($validated['applicant_type'] === 'individual') {
            foreach ($validated['steps'] as $step) {
                if (in_array($step['role_name'], ['advisor', 'organization_lead'])) {
                    throw ValidationException::withMessages([
                        'steps' => "Kesalahan: Role '{$step['role_name']}' HANYA valid untuk tipe pemohon (applicant_type) 'organization'."
                    ]);
                }
            }
        }

        // 3. Proses Transaksi Database (Aman dari kegagalan parsial)
        DB::transaction(function () use ($validated) {
            // Cari workflow yang sedang aktif untuk tipe pemohon ini
            $oldActiveWorkflow = ApprovalWorkflow::where('applicant_type', $validated['applicant_type'])
                ->where('is_active', true)
                ->lockForUpdate() // Mencegah race condition
                ->first();

            $newVersion = 1;

            if ($oldActiveWorkflow) {
                // Arsipkan workflow lama (Pengajuan lama yang sudah terikat ID ini tidak akan terpengaruh)
                $oldActiveWorkflow->update(['is_active' => false]);
                $newVersion = $oldActiveWorkflow->version + 1;
            }

            // Buat workflow versi baru yang menjadi aktif
            $newWorkflow = ApprovalWorkflow::create([
                'name' => $validated['name'],
                'applicant_type' => $validated['applicant_type'],
                'version' => $newVersion,
                'is_active' => true,
            ]);

            // Simpan setiap tahapan (steps) ke dalam workflow yang baru
            foreach ($validated['steps'] as $stepData) {
                ApprovalWorkflowStep::create([
                    'workflow_id' => $newWorkflow->id,
                    'step_name' => $stepData['step_name'],
                    'role_name' => $stepData['role_name'],
                    'step_order' => $stepData['step_order'],
                    'deadline_hours' => $stepData['deadline_hours'],
                ]);
            }
        });

        return back()->with('success', 'Versi workflow baru berhasil dibuat. Pengajuan lama akan tetap mematuhi versi workflow sebelumnya (diarsipkan).');
    }

    /**
     * Helper otorisasi internal.
     */
    private function authorizeRole()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->hasRole('bau')) {
            abort(403, 'Akses ditolak. Hanya Admin Sarpras (BAU) yang berhak mengatur Workflow.');
        }
    }
}