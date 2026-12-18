<?php

namespace App\Modules\Recruitment\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\PasswordProvisioningService;
use App\Modules\Core\Services\PrivateFileService;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverContract;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Support\AuditLogger;
use App\Support\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('q'));
        $warningDays = (int) SettingsRepository::get('contract_expiry_warning_days', 30);
        $today = now()->toDateString();
        $warningLimit = now()->addDays($warningDays)->toDateString();

        $contracts = DriverContract::query()
            ->with(['user', 'certificate', 'application'])
            ->when($status === 'expiring_soon', function ($q) use ($today, $warningLimit) {
                $q->where('status', 'active')
                    ->whereDate('effective_until', '>=', $today)
                    ->whereDate('effective_until', '<=', $warningLimit);
            })
            ->when($status === 'expired', function ($q) use ($today) {
                $q->where(function ($sub) use ($today) {
                    $sub->where('status', 'expired')
                        ->orWhere(function ($sub2) use ($today) {
                            $sub2->where('status', 'active')->whereDate('effective_until', '<', $today);
                        });
                });
            })
            ->when(in_array($status, ['draft', 'pending_signature', 'active', 'terminated'], true), function ($q) use ($status, $today) {
                $q->where('status', $status);
                if ($status === 'active') {
                    $q->whereDate('effective_until', '>=', $today);
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('contract_number', 'like', "%{$search}%")
                        ->orWhere('route_info', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('identity_number', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $expiringSoonCount = DriverContract::where('status', 'active')
            ->whereDate('effective_until', '>=', $today)
            ->whereDate('effective_until', '<=', $warningLimit)
            ->count();

        return view('recruitment.contracts.index', compact('contracts', 'status', 'search', 'warningDays', 'expiringSoonCount'));
    }

    public function createFromApplication(DriverApplication $application, DriverContractService $service): View
    {
        abort_unless($application->status === 'passed', 422, 'Hanya pelamar Lulus Seleksi yang dapat dibuatkan kontrak.');

        $defaultMonths = (int) SettingsRepository::get('contract_default_duration_months', 12);
        $defaultFrom = now()->toDateString();
        $defaultUntil = now()->addMonths($defaultMonths)->subDay()->toDateString();
        $defaultTerms = $service->defaultTermsSnapshot();

        return view('recruitment.contracts.create-from-application', compact('application', 'defaultFrom', 'defaultUntil', 'defaultTerms'));
    }

    public function storeFromApplication(
        Request $request,
        DriverApplication $application,
        DriverContractService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'contract_type' => ['required', 'string', 'max:80'],
            'route_info' => ['nullable', 'string', 'max:150'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['required', 'date', 'after:effective_from'],
            'terms_snapshot' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $contract = $service->createContractFromApplication($application, $validated, $request->user());

        return redirect()
            ->route('recruitment.contracts.show', $contract)
            ->with('success', "Draft kontrak {$contract->contract_number} berhasil dibuat. Cetak draft untuk ditandatangani basah di kantor, lalu unggah scan-nya untuk aktivasi & penerbitan Sertifikat.");
    }

    public function createExisting(User $driver, DriverContractService $service): View
    {
        abort_unless($driver->isDriver(), 404);
        $driver->load('profile');

        $defaultMonths = (int) SettingsRepository::get('contract_default_duration_months', 12);
        $defaultFrom = now()->toDateString();
        $defaultUntil = now()->addMonths($defaultMonths)->subDay()->toDateString();
        $defaultTerms = $service->defaultTermsSnapshot();

        return view('recruitment.contracts.create-existing', compact('driver', 'defaultFrom', 'defaultUntil', 'defaultTerms'));
    }

    public function storeExisting(
        Request $request,
        User $driver,
        DriverContractService $service
    ): RedirectResponse {
        abort_unless($driver->isDriver(), 404);

        $validated = $request->validate([
            'contract_type' => ['required', 'string', 'max:80'],
            'route_info' => ['nullable', 'string', 'max:150'],
            'driver_license_number' => ['nullable', 'string', 'max:60'],
            'driver_license_type' => ['nullable', 'string', 'max:30'],
            'driver_license_expires_at' => ['nullable', 'date'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['required', 'date', 'after:effective_from'],
            'terms_snapshot' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
            'ktp' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'sim' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'signed_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:6144'],
            'activate_now' => ['nullable', 'boolean'],
        ]);

        $activateNow = $request->boolean('activate_now');
        if ($activateNow && ! $request->hasFile('signed_document')) {
            return back()
                ->withErrors(['signed_document' => 'Untuk langsung mengaktifkan kontrak & menerbitkan sertifikat, unggah scan kontrak bertanda tangan terlebih dahulu.'])
                ->withInput();
        }

        $res = $service->createContractForExistingDriver(
            driver: $driver,
            data: $validated,
            actor: $request->user(),
            signedFile: $request->file('signed_document'),
            ktpFile: $request->file('ktp'),
            simFile: $request->file('sim'),
            activateNow: $activateNow
        );

        $msg = $res['certificate']
            ? "Kontrak {$res['contract']->contract_number} aktif dan Sertifikat Mitra Driver ({$res['certificate']->certificate_number}) berhasil diterbitkan!"
            : "Draft kontrak {$res['contract']->contract_number} untuk driver eksisting berhasil dibuat. Cetak & unggah scan TTD untuk menerbitkan Sertifikat.";

        return redirect()
            ->route('recruitment.contracts.show', $res['contract'])
            ->with('success', $msg);
    }

    public function show(DriverContract $contract): View
    {
        $contract->load(['user.profile', 'application', 'previousContract', 'certificate', 'activator', 'terminator', 'creator']);
        $defaultMonths = (int) SettingsRepository::get('contract_default_duration_months', 12);

        return view('recruitment.contracts.show', compact('contract', 'defaultMonths'));
    }

    public function printDraft(DriverContract $contract): View
    {
        $contract->load(['user.profile', 'application']);
        $organization = (string) SettingsRepository::get('organization_name', 'Koperasi Bandung Tertib Baru (KOBANTER)');
        $signatoryName = (string) SettingsRepository::get('certificate_signatory_name', 'Pengurus Koperasi Bandung Tertib Baru');
        $signatoryTitle = (string) SettingsRepository::get('certificate_signatory_title', 'Ketua KOBANTER');

        return view('recruitment.contracts.print-draft', compact('contract', 'organization', 'signatoryName', 'signatoryTitle'));
    }

    public function activate(Request $request, DriverContract $contract, DriverContractService $service): RedirectResponse
    {
        $request->validate([
            'signed_document' => [$contract->signed_document_path ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:6144'],
        ], [
            'signed_document.required' => 'Wajib mengunggah scan/foto kontrak yang telah ditandatangani basah di kantor.',
        ]);

        $res = $service->activateContract($contract, $request->user(), $request->file('signed_document'));

        $redirect = redirect()
            ->route('recruitment.contracts.show', $res['contract'])
            ->with('success', "Kontrak {$res['contract']->contract_number} resmi AKTIF dan Sertifikat Mitra Driver ({$res['certificate']->certificate_number}) otomatis terbit!");

        if ($res['temp_password']) {
            $redirect->with('temp_password_once', $res['temp_password'])
                ->with('temp_password_user', "{$res['contract']->user->name} ({$res['contract']->user->username})")
                ->with('temp_password_info', PasswordProvisioningService::flashPayload($res['contract']->user, $res['temp_password']));
        }

        return $redirect;
    }

    public function renew(Request $request, DriverContract $contract, DriverContractService $service): RedirectResponse
    {
        $validated = $request->validate([
            'effective_from' => ['required', 'date'],
            'effective_until' => ['required', 'date', 'after:effective_from'],
            'route_info' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $newContract = $service->renewContract($contract, $validated, $request->user());

        return redirect()
            ->route('recruitment.contracts.show', $newContract)
            ->with('success', "Draft perpanjangan kontrak {$newContract->contract_number} berhasil dibuat tanpa menghapus riwayat kontrak lama.");
    }

    public function terminate(Request $request, DriverContract $contract, DriverContractService $service): RedirectResponse
    {
        $validated = $request->validate([
            'termination_reason' => ['required', 'string', 'min:5', 'max:500'],
            'deactivate_user' => ['nullable', 'boolean'],
        ]);

        $service->terminateContract(
            $contract,
            $request->user(),
            $validated['termination_reason'],
            $request->boolean('deactivate_user')
        );

        return redirect()
            ->route('recruitment.contracts.show', $contract)
            ->with('success', 'Kontrak telah diputus, Sertifikat terkait otomatis dicabut, dan akses absensi driver langsung diblokir.');
    }

    public function streamSignedDocument(Request $request, DriverContract $contract, PrivateFileService $files): Response
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $contract->user_id || $viewer->can('contracts.view'),
            403
        );
        abort_if(! $contract->signed_document_path, 404);

        AuditLogger::log('recruitment', 'recruitment.signed_contract_viewed', $contract, null, [
            'contract_number' => $contract->contract_number,
        ]);

        return $files->streamInline(
            $contract->signed_document_path,
            $contract->signed_document_mime ?? 'application/pdf',
            $contract->signed_document_name ?? "kontrak-{$contract->id}.pdf",
            true,
            $contract->signed_document_disk ?? 'local'
        );
    }
}
