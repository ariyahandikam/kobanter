<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceSchedule;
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

class DriverController extends Controller
{
    private function driverCategory(): UserCategory
    {
        return UserCategory::where('code', 'sopir_angkot')->firstOrFail();
    }

    public function index(Request $request): View
    {
        $cat = $this->driverCategory();
        $today = now()->toDateString();

        $query = User::query()
            ->where('user_category_id', $cat->id)
            ->with([
                'profile',
                'approvedFaceProfile',
                'latestDriverContract.certificate',
                'locationAssignments' => fn ($q) => $q->activeOn($today)->with('location'),
                'scheduleAssignments' => fn ($q) => $q->activeOn($today)->with('schedule'),
            ]);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $drivers = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('core.drivers.index', compact('drivers'));
    }

    public function create(): View
    {
        return view('core.drivers.create');
    }

    public function store(
        Request $request,
        PasswordProvisioningService $passwords,
        PrivateFileService $files
    ): RedirectResponse {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'joined_at' => ['nullable', 'date'],
            'driver_license_number' => ['nullable', 'string', 'max:60'],
            'route_info' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ]);

        $cat = $this->driverCategory();
        $tempPlain = null;

        $driver = DB::transaction(function () use ($validated, $request, $cat, $passwords, $files, &$tempPlain) {
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $stored = $files->storeUploadedFile($request->file('photo'), 'profiles', true);
                $photoPath = $stored['path'];
            }

            $driver = User::create([
                'username' => Str::lower($validated['username']),
                'identity_number' => ($validated['identity_number'] ?? null) ?: null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => ($validated['email'] ?? null) ?: null,
                'password' => Hash::make(Str::random(32)),
                'user_category_id' => $cat->id,
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $driver->syncRoles(['Pengguna']);

            UserProfile::create([
                'user_id' => $driver->id,
                'gender' => $validated['gender'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'] ?? null,
                'joined_at' => $validated['joined_at'] ?? now()->toDateString(),
                'photo_path' => $photoPath,
                'driver_license_number' => $validated['driver_license_number'] ?? null,
                'route_info' => $validated['route_info'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            AuditLogger::log('core', 'driver.created', $driver, null, [
                'username' => $driver->username,
                'identity_number' => $driver->identity_number,
            ]);

            $tempPlain = $passwords->issueTemporaryPassword($driver, 'driver.temp_password_issued');

            return $driver;
        });

        return redirect()
            ->route('drivers.show', $driver)
            ->with('success', "Driver {$driver->name} berhasil ditambahkan.")
            ->with('temp_password_once', $tempPlain)
            ->with('temp_password_user', "{$driver->name} ({$driver->username})")
            ->with('temp_password_info', PasswordProvisioningService::flashPayload($driver, $tempPlain));
    }

    public function show(User $driver): View
    {
        $cat = $this->driverCategory();
        abort_unless($driver->user_category_id === $cat->id, 404);

        $driver->load([
            'category',
            'profile',
            'faceProfiles' => fn ($q) => $q->latest(),
            'driverContracts' => fn ($q) => $q->with('certificate')->latest('effective_from')->latest('id'),
            'driverCertificates' => fn ($q) => $q->latest('issued_at')->latest('id'),
            'locationAssignments' => fn ($q) => $q->with(['location', 'assignedBy'])->orderByDesc('effective_from'),
            'scheduleAssignments' => fn ($q) => $q->with(['schedule', 'assignedBy'])->orderByDesc('effective_from'),
            'attendanceSessions' => fn ($q) => $q->with('checkInLocation')->latest('check_in_at')->limit(10),
        ]);

        $locations = AttendanceLocation::where('is_active', true)->orderBy('name')->get();
        $schedules = AttendanceSchedule::where('is_active', true)->orderBy('name')->get();

        return view('core.drivers.show', compact('driver', 'locations', 'schedules'));
    }

    public function edit(User $driver): View
    {
        $cat = $this->driverCategory();
        abort_unless($driver->user_category_id === $cat->id, 404);
        $driver->load('profile');

        return view('core.drivers.edit', compact('driver'));
    }

    public function update(Request $request, User $driver, PrivateFileService $files): RedirectResponse
    {
        $cat = $this->driverCategory();
        abort_unless($driver->user_category_id === $cat->id, 404);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($driver->id)],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')->ignore($driver->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($driver->id)],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'joined_at' => ['nullable', 'date'],
            'driver_license_number' => ['nullable', 'string', 'max:60'],
            'route_info' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ]);

        $old = ['name' => $driver->name, 'phone' => $driver->phone, 'identity_number' => $driver->identity_number];

        $driver->update([
            'username' => Str::lower($validated['username']),
            'identity_number' => $validated['identity_number'] ?: null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?: null,
        ]);

        $profile = $driver->profile ?? UserProfile::create(['user_id' => $driver->id]);
        $photoPath = $profile->photo_path;

        if ($request->hasFile('photo')) {
            $files->deleteIfExists($photoPath);
            $stored = $files->storeUploadedFile($request->file('photo'), 'profiles', true);
            $photoPath = $stored['path'];
        }

        $profile->update([
            'gender' => $validated['gender'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'address' => $validated['address'] ?? null,
            'joined_at' => $validated['joined_at'] ?? $profile->joined_at,
            'photo_path' => $photoPath,
            'driver_license_number' => $validated['driver_license_number'] ?? null,
            'route_info' => $validated['route_info'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLogger::log('core', 'driver.updated', $driver, $old, [
            'name' => $driver->name,
            'phone' => $driver->phone,
            'identity_number' => $driver->identity_number,
        ]);

        return redirect()
            ->route('drivers.show', $driver)
            ->with('success', 'Data profil driver berhasil diperbarui.');
    }
}
