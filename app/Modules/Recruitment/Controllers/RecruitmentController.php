<?php

namespace App\Modules\Recruitment\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Services\PrivateFileService;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverApplicationDocument;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RecruitmentController extends Controller
{
    public function publicForm(): View
    {
        return view('recruitment.public.register');
    }

    public function publicStore(
        Request $request,
        DriverContractService $contractService,
        PrivateFileService $files
    ): RedirectResponse {
        $application = $this->createApplicationFromRequest($request, $contractService, $files, 'self_register');

        return redirect()
            ->route('recruitment.public.status', [
                'code' => $application->application_code,
                'phone' => $application->phone,
            ])
            ->with('success', "Lamaran Mitra Driver berhasil dikirim! Simpan Kode Lamaran Anda: {$application->application_code}");
    }

    public function statusCheck(Request $request): View
    {
        $code = trim((string) $request->input('code'));
        $phone = trim((string) $request->input('phone'));
        $application = null;
        $notFound = false;

        if ($code !== '' && $phone !== '') {
            $application = DriverApplication::query()
                ->with(['documents', 'contract.certificate'])
                ->where('application_code', strtoupper($code))
                ->where('phone', $phone)
                ->first();

            $notFound = $application === null;
        }

        return view('recruitment.public.status', compact('code', 'phone', 'application', 'notFound'));
    }

    public function resubmitDocuments(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'application_code' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:30'],
            'ktp' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'sim' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'kk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:3072'],
            'skck' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'bebas_narkoba' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'driver_license_expires_at' => ['nullable', 'date'],
        ]);

        $application = DriverApplication::where('application_code', strtoupper($validated['application_code']))
            ->where('phone', $validated['phone'])
            ->firstOrFail();

        if ($application->status !== 'revision_needed') {
            return back()->with('error', 'Lamaran ini tidak sedang berada pada status Perlu Revisi Berkas.');
        }

        $uploadedAny = false;
        DB::transaction(function () use ($request, $validated, $application, $files, &$uploadedAny) {
            foreach (['ktp', 'sim', 'kk', 'pas_foto', 'skck', 'bebas_narkoba'] as $docType) {
                if ($request->hasFile($docType)) {
                    $uploadedAny = true;
                    $stored = $files->storeUploadedFile($request->file($docType), 'recruitment_docs/'.$application->id, true);

                    DriverApplicationDocument::create([
                        'driver_application_id' => $application->id,
                        'document_type' => $docType,
                        ...$stored,
                        'expires_at' => $docType === 'sim' ? ($validated['driver_license_expires_at'] ?? $application->driver_license_expires_at) : null,
                        'verification_status' => 'pending',
                    ]);
                }
            }

            if ($uploadedAny) {
                $application->update([
                    'status' => 'document_review',
                    'driver_license_expires_at' => $validated['driver_license_expires_at'] ?? $application->driver_license_expires_at,
                ]);

                AuditLogger::log('recruitment', 'recruitment.documents_resubmitted', $application, null, [
                    'application_code' => $application->application_code,
                ]);
            }
        });

        if (! $uploadedAny) {
            return back()->with('error', 'Pilih minimal satu berkas perbaikan untuk diunggah.');
        }

        return redirect()
            ->route('recruitment.public.status', ['code' => $application->application_code, 'phone' => $application->phone])
            ->with('success', 'Berkas perbaikan berhasil diunggah dan masuk kembali ke antrean Verifikasi Berkas.');
    }

    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('q'));

        $applications = DriverApplication::query()
            ->with(['documents', 'contract', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('application_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('driver_license_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = DriverApplication::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('recruitment.applications.index', compact('applications', 'status', 'search', 'counts'));
    }

    public function create(): View
    {
        return view('recruitment.applications.create');
    }

    public function store(
        Request $request,
        DriverContractService $contractService,
        PrivateFileService $files
    ): RedirectResponse {
        $application = $this->createApplicationFromRequest($request, $contractService, $files, 'admin_entry');

        return redirect()
            ->route('recruitment.applications.show', $application)
            ->with('success', "Lamaran calon driver {$application->name} ({$application->application_code}) berhasil dicatat.");
    }

    public function show(DriverApplication $application): View
    {
        $application->load(['documents.verifier', 'reviewer', 'user', 'contract.certificate']);

        return view('recruitment.applications.show', compact('application'));
    }

    public function updateStage(Request $request, DriverApplication $application): RedirectResponse
    {
        if (in_array($application->status, ['contracted', 'rejected'], true)) {
            return back()->with('error', 'Lamaran yang sudah dikontrak atau ditolak tidak dapat diubah tahapannya.');
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['document_review', 'revision_needed', 'assessment', 'passed', 'rejected'])],
            'check_physical_id_verified' => ['nullable', 'boolean'],
            'check_driving_test' => ['nullable', Rule::in(['pending', 'passed', 'failed', 'waived'])],
            'check_orientation_completed' => ['nullable', 'boolean'],
            'assessment_notes' => ['nullable', 'string', 'max:1000'],
            'revision_notes' => ['nullable', 'string', 'max:1000'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $action = $validated['action'];

        // Penegakan urutan tahap seleksi (tidak boleh lompat tahap)
        if (! in_array($action, $application->allowedNextStages(), true)) {
            return back()->withErrors([
                'action' => "Tahap tidak dapat dipindahkan langsung dari '{$application->statusLabel()}' ke tahap tersebut. Ikuti urutan proses seleksi.",
            ])->withInput();
        }

        // Untuk masuk ke Penilaian & Orientasi, berkas wajib (KTP & SIM) harus sudah diverifikasi Valid
        if ($action === 'assessment' && $application->status !== 'assessment') {
            $unverified = $application->unverifiedRequiredDocuments();
            if (! empty($unverified)) {
                return back()->withErrors([
                    'documents' => 'Berkas wajib ('.implode(' & ', $unverified).') harus diverifikasi "Valid" terlebih dahulu sebelum lanjut ke tahap Penilaian & Orientasi.',
                ])->withInput();
            }
        }

        if ($action === 'revision_needed' && empty(trim((string) ($validated['revision_notes'] ?? '')))) {
            return back()->withErrors(['revision_notes' => 'Catatan revisi berkas wajib diisi agar calon mengetahui bagian yang harus diperbaiki.'])->withInput();
        }

        if ($action === 'rejected' && empty(trim((string) ($validated['rejection_reason'] ?? '')))) {
            return back()->withErrors(['rejection_reason' => 'Alasan penolakan wajib diisi.'])->withInput();
        }

        $physicalOk = $request->has('check_physical_id_verified')
            ? $request->boolean('check_physical_id_verified')
            : $application->check_physical_id_verified;
        $drivingTest = $validated['check_driving_test'] ?? $application->check_driving_test;
        $orientationOk = $request->has('check_orientation_completed')
            ? $request->boolean('check_orientation_completed')
            : $application->check_orientation_completed;

        if ($action === 'passed') {
            $errors = [];
            if (! $physicalOk) {
                $errors['check_physical_id_verified'] = 'Verifikasi fisik KTP & SIM asli wajib dicentang sebelum meluluskan calon.';
            }
            if (! $orientationOk) {
                $errors['check_orientation_completed'] = 'Briefing tata tertib & orientasi KOBANTER wajib dicentang sebelum meluluskan calon.';
            }
            if ($drivingTest === 'failed' || $drivingTest === 'pending') {
                $errors['check_driving_test'] = 'Status uji mengemudi harus Lulus atau Tidak Diperlukan (waived) sebelum meluluskan calon.';
            }
            if (! empty($errors)) {
                return back()->withErrors($errors)->withInput();
            }
        }

        $oldStatus = $application->status;

        $application->update([
            'status' => $action,
            'check_physical_id_verified' => $physicalOk,
            'check_driving_test' => $drivingTest,
            'check_orientation_completed' => $orientationOk,
            'assessment_notes' => $validated['assessment_notes'] ?? $application->assessment_notes,
            'revision_notes' => $action === 'revision_needed' ? ($validated['revision_notes'] ?? null) : $application->revision_notes,
            'rejection_reason' => $action === 'rejected' ? ($validated['rejection_reason'] ?? null) : $application->rejection_reason,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'passed_at' => $action === 'passed' ? now() : $application->passed_at,
        ]);

        AuditLogger::log('recruitment', 'recruitment.stage_updated', $application, ['status' => $oldStatus], [
            'status' => $action,
            'check_physical_id_verified' => $physicalOk,
            'check_driving_test' => $drivingTest,
            'check_orientation_completed' => $orientationOk,
        ]);

        return back()->with('success', "Status lamaran berhasil diperbarui menjadi: {$application->statusLabel()}.");
    }

    public function verifyDocument(Request $request, DriverApplicationDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(['verified', 'revision_needed'])],
            'verification_note' => ['nullable', 'string', 'max:255'],
        ]);

        $document->update([
            'verification_status' => $validated['verification_status'],
            'verification_note' => $validated['verification_note'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        // Otomatis pindahkan dari "Diajukan" ke "Verifikasi Berkas" saat Admin mulai memverifikasi berkas
        $application = $document->application;
        if ($application && $application->status === 'submitted') {
            $application->update([
                'status' => 'document_review',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }

        AuditLogger::log('recruitment', 'recruitment.document_verified', $document, null, [
            'document_type' => $document->document_type,
            'status' => $validated['verification_status'],
            'note' => $validated['verification_note'] ?? null,
        ]);

        return back()->with('success', "Status berkas {$document->typeLabel()} diperbarui.");
    }

    public function streamDocument(DriverApplicationDocument $document, PrivateFileService $files): Response
    {
        AuditLogger::log('recruitment', 'recruitment.document_viewed', $document, null, [
            'application_id' => $document->driver_application_id,
            'document_type' => $document->document_type,
        ]);

        return $files->streamInline($document->path, $document->mime_type, $document->original_name, $document->is_encrypted, $document->disk);
    }

    private function createApplicationFromRequest(
        Request $request,
        DriverContractService $contractService,
        PrivateFileService $files,
        string $source
    ): DriverApplication {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date'],
            'address' => ['required', 'string', 'max:500'],
            'driver_license_number' => ['required', 'string', 'max:60'],
            'driver_license_type' => ['required', Rule::in(['SIM A', 'SIM A Umum', 'SIM B1', 'SIM B1 Umum'])],
            'driver_license_expires_at' => ['required', 'date', 'after:today'],
            'route_preference' => ['nullable', 'string', 'max:150'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'applicant_notes' => ['nullable', 'string', 'max:500'],
            'ktp' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'sim' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'kk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:3072'],
            'skck' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'bebas_narkoba' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'driver_license_expires_at.after' => 'Masa berlaku SIM harus masih aktif (setelah hari ini).',
            'ktp.required' => 'Foto/scan KTP wajib diunggah.',
            'sim.required' => 'Foto/scan SIM wajib diunggah.',
        ]);

        return DB::transaction(function () use ($request, $validated, $contractService, $files, $source) {
            $application = DriverApplication::create([
                'application_code' => $contractService->generateApplicationCode(),
                'source' => $source,
                'username' => Str::lower($validated['username']),
                'identity_number' => ($validated['identity_number'] ?? null) ?: null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => ($validated['email'] ?? null) ?: null,
                'gender' => $validated['gender'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'],
                'driver_license_number' => $validated['driver_license_number'],
                'driver_license_type' => $validated['driver_license_type'],
                'driver_license_expires_at' => $validated['driver_license_expires_at'],
                'route_preference' => $validated['route_preference'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'applicant_notes' => $validated['applicant_notes'] ?? null,
                'status' => 'submitted',
            ]);

            foreach (['ktp', 'sim', 'kk', 'pas_foto', 'skck', 'bebas_narkoba'] as $docType) {
                if ($request->hasFile($docType)) {
                    $stored = $files->storeUploadedFile($request->file($docType), 'recruitment_docs/'.$application->id, true);
                    DriverApplicationDocument::create([
                        'driver_application_id' => $application->id,
                        'document_type' => $docType,
                        ...$stored,
                        'expires_at' => $docType === 'sim' ? $validated['driver_license_expires_at'] : null,
                        'verification_status' => 'pending',
                    ]);
                }
            }

            AuditLogger::log('recruitment', 'recruitment.application_submitted', $application, null, [
                'application_code' => $application->application_code,
                'source' => $source,
                'name' => $application->name,
            ]);

            return $application;
        });
    }
}
