<?php

namespace App\Modules\Recruitment\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Recruitment\Models\DriverCertificate;
use App\Modules\Recruitment\Models\DriverContract;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Modules\Recruitment\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('q'));
        $today = now()->toDateString();

        $certificates = DriverCertificate::query()
            ->with(['user', 'contract'])
            ->when($status === 'active', fn ($q) => $q->where('status', 'active')->whereDate('valid_until', '>=', $today))
            ->when($status === 'expired', function ($q) use ($today) {
                $q->where(function ($sub) use ($today) {
                    $sub->where('status', 'expired')
                        ->orWhere(fn ($s2) => $s2->where('status', 'active')->whereDate('valid_until', '<', $today));
                });
            })
            ->when($status === 'revoked', fn ($q) => $q->where('status', 'revoked'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('certificate_number', 'like', "%{$search}%")
                        ->orWhere('holder_name', 'like', "%{$search}%")
                        ->orWhere('holder_identity_number', 'like', "%{$search}%");
                });
            })
            ->latest('issued_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('recruitment.certificates.index', compact('certificates', 'status', 'search'));
    }

    public function myCertificates(Request $request, DriverContractService $contractService): View
    {
        $user = $request->user();
        $eligibility = $contractService->evaluateAttendanceEligibility($user);

        $certificates = DriverCertificate::query()
            ->with('contract')
            ->where('user_id', $user->id)
            ->latest('issued_at')
            ->latest('id')
            ->get();

        $contracts = DriverContract::query()
            ->where('user_id', $user->id)
            ->latest('effective_from')
            ->get();

        return view('recruitment.certificates.mine', compact('user', 'eligibility', 'certificates', 'contracts'));
    }

    public function show(Request $request, DriverCertificate $certificate, QrCodeService $qr): View
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $certificate->user_id || $viewer->can('certificates.view'),
            403
        );

        $certificate->load(['user.profile', 'contract', 'issuer', 'revoker']);

        $verifyUrl = route('certificates.verify-public', ['token' => $certificate->verification_token]);
        $qrSvg = $qr->makeSvg($verifyUrl, 138);

        return view('recruitment.certificates.show', compact('certificate', 'verifyUrl', 'qrSvg'));
    }

    public function revoke(Request $request, DriverCertificate $certificate, DriverContractService $service): RedirectResponse
    {
        $validated = $request->validate([
            'revocation_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $service->revokeCertificate($certificate, $request->user(), $validated['revocation_reason']);

        return back()->with('success', "Sertifikat {$certificate->certificate_number} telah dicabut.");
    }

    /**
     * Halaman publik verifikasi QR sertifikat (tanpa login, tidak membocorkan data sensitif seperti NIK/alamat/HP).
     */
    public function verifyPublic(string $token): View
    {
        $certificate = DriverCertificate::query()
            ->with('contract')
            ->where('verification_token', $token)
            ->first();

        return view('recruitment.certificates.verify-public', compact('certificate', 'token'));
    }
}
