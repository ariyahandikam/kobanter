<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\RegistrationDocument;
use App\Modules\Core\Models\RegistrationRequest;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Models\UserProfile;
use App\Modules\Core\Services\PasswordProvisioningService;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RegistrationController extends Controller
{
    public function createPublic(): View
    {
        $categories = UserCategory::where('is_active', true)
            ->where('allow_self_registration', true)
            ->orderBy('name')
            ->get();

        return view('auth.register-self', compact('categories'));
    }

    public function storePublic(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'user_category_id' => [
                'required',
                Rule::exists('user_categories', 'id')->where('is_active', true)->where('allow_self_registration', true),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'document_types' => ['required', 'array'],
            'document_types.*' => ['required', 'string', Rule::in(['ktp', 'sim', 'kartu_kobanter', 'lainnya'])],
        ], [
            'documents.required' => 'Minimal unggah satu dokumen pendukung untuk verifikasi Admin.',
        ]);

        // Pastikan tidak ada pending request dengan username sama
        $pendingExists = RegistrationRequest::where('status', 'pending')
            ->where('username', Str::lower($validated['username']))
            ->exists();
        if ($pendingExists) {
            return back()->withInput()->withErrors(['username' => 'Username tersebut sedang dalam antrean verifikasi.']);
        }

        DB::transaction(function () use ($validated, $request, $files) {
            // TIDAK menyimpan password pada registration_requests
            $reg = RegistrationRequest::create([
                'username' => Str::lower($validated['username']),
                'identity_number' => ($validated['identity_number'] ?? null) ?: null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => ($validated['email'] ?? null) ?: null,
                'user_category_id' => $validated['user_category_id'],
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
                'identity_check' => 'unverified',
            ]);

            foreach ($request->file('documents', []) as $idx => $file) {
                $docType = $validated['document_types'][$idx] ?? 'lainnya';
                $stored = $files->storeUploadedFile($file, 'registration_documents/'.$reg->id, true);

                RegistrationDocument::create([
                    'registration_request_id' => $reg->id,
                    'document_type' => $docType,
                    'disk' => $stored['disk'],
                    'path' => $stored['path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'size_bytes' => $stored['size_bytes'],
                    'sha256' => $stored['sha256'],
                    'is_encrypted' => $stored['is_encrypted'],
                    'verification' => 'pending',
                ]);
            }

            AuditLogger::log('core', 'registration.submitted', $reg, null, [
                'username' => $reg->username,
                'documents_count' => count($request->file('documents', [])),
            ]);
        });

        return redirect()
            ->route('login')
            ->with('success', 'Pendaftaran berhasil dikirim. Admin KOBANTER akan memverifikasi dokumen Anda sebelum mengaktifkan akun dan memberikan password awal.');
    }

    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending');

        $requests = RegistrationRequest::query()
            ->with(['category', 'reviewer', 'documents'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('core.registrations.index', compact('requests', 'status'));
    }

    public function show(RegistrationRequest $registration): View
    {
        $registration->load(['category', 'documents.verifier', 'reviewer', 'createdUser']);

        return view('core.registrations.show', compact('registration'));
    }

    public function streamDocument(
        Request $request,
        RegistrationDocument $document,
        PrivateFileService $files
    ): Response {
        AuditLogger::log('core', 'registration.document_viewed', $document, null, [
            'registration_request_id' => $document->registration_request_id,
            'document_type' => $document->document_type,
        ]);

        return $files->streamInline(
            $document->path,
            $document->mime_type,
            $document->original_name,
            $document->is_encrypted,
            $document->disk
        );
    }

    public function verifyDocument(Request $request, RegistrationDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'verification' => ['required', Rule::in(['valid', 'invalid'])],
        ]);

        $old = ['verification' => $document->verification];
        $document->update([
            'verification' => $validated['verification'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        AuditLogger::log('core', 'registration.document_verified', $document, $old, [
            'verification' => $validated['verification'],
        ]);

        return back()->with('success', 'Status verifikasi dokumen diperbarui.');
    }

    public function approve(
        Request $request,
        RegistrationRequest $registration,
        PasswordProvisioningService $passwords
    ): RedirectResponse {
        if ($registration->status !== 'pending') {
            return back()->with('error', 'Pendaftaran ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'identity_check' => ['required', Rule::in(['verified', 'unverified'])],
            'identity_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'identity_number'),
            ],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        if (User::where('username', $registration->username)->exists()) {
            return back()->with('error', "Username {$registration->username} sudah digunakan akun lain.");
        }

        $invalidDocs = $registration->documents()->where('verification', '!=', 'valid')->count();
        if ($invalidDocs > 0) {
            return back()->with('error', 'Semua dokumen pendukung harus diverifikasi VALID terlebih dahulu sebelum menyetujui pendaftaran.');
        }

        $tempPlain = null;

        $createdUser = DB::transaction(function () use ($registration, $validated, $request, $passwords, &$tempPlain) {
            $user = User::create([
                'username' => $registration->username,
                'identity_number' => $validated['identity_number'] ?: $registration->identity_number,
                'name' => $registration->name,
                'phone' => $registration->phone,
                'email' => $registration->email,
                'password' => Hash::make(Str::random(32)),
                'user_category_id' => $registration->user_category_id,
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $user->syncRoles(['Pengguna']);
            UserProfile::create([
                'user_id' => $user->id,
                'joined_at' => now()->toDateString(),
                'notes' => $registration->notes,
            ]);

            $tempPlain = $passwords->issueTemporaryPassword($user, 'registration.temp_password_issued');

            $registration->update([
                'status' => 'approved',
                'identity_check' => $validated['identity_check'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
                'created_user_id' => $user->id,
            ]);

            AuditLogger::log('core', 'registration.approved', $registration, null, [
                'created_user_id' => $user->id,
                'identity_check' => $validated['identity_check'],
            ]);

            return $user;
        });

        return redirect()
            ->route('registrations.show', $registration)
            ->with('success', "Pendaftaran {$createdUser->name} disetujui dan akun telah dibuat.")
            ->with('temp_password_once', $tempPlain)
            ->with('temp_password_user', "{$createdUser->name} ({$createdUser->username})")
            ->with('temp_password_info', PasswordProvisioningService::flashPayload($createdUser, $tempPlain));
    }

    public function reject(Request $request, RegistrationRequest $registration): RedirectResponse
    {
        if ($registration->status !== 'pending') {
            return back()->with('error', 'Pendaftaran ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $registration->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'],
        ]);

        AuditLogger::log('core', 'registration.rejected', $registration, null, [
            'review_note' => $validated['review_note'],
        ]);

        return back()->with('success', 'Pendaftaran telah ditolak.');
    }
}
