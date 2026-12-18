<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — KOBANTER Integrated System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $authUser = auth()->user();
    $isAdminArea = $authUser->hasAnyRole(['Super Admin', 'Admin']);
    $isPimpinan = $authUser->hasRole('Pimpinan') && ! $isAdminArea;
    $isPengguna = ! $isAdminArea && ! $isPimpinan;
    $orgName = \App\Support\SettingsRepository::get('organization_name', 'KOBANTER');
@endphp
<body class="{{ $isPengguna ? 'kb-has-bottom-nav' : '' }}">

<div class="kb-sidebar-backdrop" id="kbSidebarBackdrop"></div>

<div class="kb-shell">
    <aside class="kb-sidebar" id="kbSidebar">
        <a href="{{ route('dashboard') }}" class="kb-sidebar-brand">
            <span class="kb-brand-mark">K</span>
            <div class="lh-sm">
                <div class="fw-bold" style="font-size: 0.95rem;">KOBANTER</div>
                <small class="text-secondary" style="font-size: 0.72rem;">Integrated System</small>
            </div>
        </a>

        <nav class="py-2 flex-grow-1">
            <div class="kb-nav-section">Utama</div>
            <a href="{{ route('dashboard') }}" class="kb-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>

            @if($isAdminArea)
                <div class="kb-nav-section">Pengguna &amp; Driver</div>
                @can('drivers.manage')
                <a href="{{ route('drivers.index') }}" class="kb-nav-link {{ request()->routeIs('drivers.*') ? 'active' : '' }}">
                    <i class="bi bi-truck-front"></i> Manajemen Driver
                </a>
                @endcan
                @can('users.view')
                <a href="{{ route('users.index') }}" class="kb-nav-link {{ request()->routeIs('users.*', 'categories.*', 'registrations.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> Manajemen Pengguna
                </a>
                @endcan

                <div class="kb-nav-section">Recruitment &amp; Kontrak Kerja Mitra Driver</div>
                @can('recruitment.view')
                <a href="{{ route('recruitment.applications.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.applications.*') ? 'active' : '' }}">
                    <i class="bi bi-person-plus"></i> Recruitment Driver
                </a>
                @endcan
                @can('contracts.view')
                <a href="{{ route('recruitment.contracts.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.contracts.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text"></i> Kontrak Mitra
                </a>
                @endcan
                @can('certificates.view')
                <a href="{{ route('recruitment.certificates.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.certificates.*') ? 'active' : '' }}">
                    <i class="bi bi-award"></i> Sertifikat Mitra
                </a>
                @endcan

                <div class="kb-nav-section">Lokasi &amp; Penugasan</div>
                @can('attendance.locations.manage')
                <a href="{{ route('attendance.locations.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.locations.*') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt"></i> Lokasi Absensi
                </a>
                <a href="{{ route('attendance.location-assignments.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.location-assignments.*') ? 'active' : '' }}">
                    <i class="bi bi-pin-map"></i> Penugasan Lokasi
                </a>
                @endcan

                <div class="kb-nav-section">Presensi</div>
                @can('attendance.schedules.manage')
                <a href="{{ route('attendance.schedules.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.schedules.*', 'attendance.schedule-assignments.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-week"></i> Jadwal Kerja
                </a>
                @endcan
                <a href="{{ route('attendance.clock.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.clock.*') ? 'active' : '' }}">
                    <i class="bi bi-fingerprint"></i> Absensi
                </a>
                @can('attendance.monitor')
                <a href="{{ route('attendance.monitoring.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.monitoring.*') ? 'active' : '' }}">
                    <i class="bi bi-activity"></i> Monitoring Absensi
                </a>
                @endcan
                @can('attendance.review')
                <a href="{{ route('attendance.review.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.review.*', 'attendance.corrections.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check"></i> Review Absensi
                </a>
                @endcan
                @can('attendance.reports')
                <a href="{{ route('attendance.reports.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan
                </a>
                @endcan
                <a href="{{ route('attendance.face.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.face.*') ? 'active' : '' }}">
                    <i class="bi bi-person-bounding-box"></i> Verifikasi Wajah
                </a>

                <div class="kb-nav-section">Sistem</div>
                @can('roles.manage')
                <a href="{{ route('roles.index') }}" class="kb-nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i> Manajemen Role
                </a>
                @endcan
                @can('settings.manage')
                <a href="{{ route('settings.index') }}" class="kb-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i> Pengaturan
                </a>
                @endcan
                @can('audit.view')
                <a href="{{ route('audit-logs.index') }}" class="kb-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> Audit Log
                </a>
                @endcan

            @elseif($isPimpinan)
                <div class="kb-nav-section">Monitoring &amp; Laporan</div>
                @can('attendance.monitor')
                <a href="{{ route('attendance.monitoring.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.monitoring.*') ? 'active' : '' }}">
                    <i class="bi bi-activity"></i> Monitoring Absensi
                </a>
                @endcan
                @can('attendance.reports')
                <a href="{{ route('attendance.reports.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan
                </a>
                @endcan
                <div class="kb-nav-section">Recruitment &amp; Kontrak Kerja Mitra Driver</div>
                @can('recruitment.view')
                <a href="{{ route('recruitment.applications.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.applications.*') ? 'active' : '' }}">
                    <i class="bi bi-person-plus"></i> Recruitment Driver
                </a>
                @endcan
                @can('contracts.view')
                <a href="{{ route('recruitment.contracts.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.contracts.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text"></i> Kontrak Mitra
                </a>
                @endcan
                @can('certificates.view')
                <a href="{{ route('recruitment.certificates.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.certificates.*') ? 'active' : '' }}">
                    <i class="bi bi-award"></i> Sertifikat Mitra
                </a>
                @endcan

            @else
                <div class="kb-nav-section">Absensi Driver</div>
                <a href="{{ route('attendance.clock.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.clock.*') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt-fill"></i> Absensi
                </a>
                <a href="{{ route('attendance.history.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.history.*', 'attendance.corrections.*') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i> Riwayat Absensi
                </a>
                <a href="{{ route('attendance.face.enroll') }}" class="kb-nav-link {{ request()->routeIs('attendance.face.*') ? 'active' : '' }}">
                    <i class="bi bi-person-bounding-box"></i> Registrasi Wajah
                </a>
                <a href="{{ route('recruitment.certificates.mine') }}" class="kb-nav-link {{ request()->routeIs('recruitment.certificates.*') ? 'active' : '' }}">
                    <i class="bi bi-award"></i> Sertifikat &amp; Kontrak
                </a>
                <div class="kb-nav-section">Akun</div>
                <a href="{{ route('profile.show') }}" class="kb-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <i class="bi bi-person-circle"></i> Profil
                </a>
                <a href="{{ route('password.change') }}" class="kb-nav-link {{ request()->routeIs('password.change*') ? 'active' : '' }}">
                    <i class="bi bi-key"></i> Pengaturan Password
                </a>
            @endif
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25 small text-secondary">
            <div class="text-truncate text-white fw-medium">{{ $authUser->name }}</div>
            <div class="text-truncate">{{ $authUser->getRoleNames()->implode(', ') }} · {{ $authUser->category?->name }}</div>
        </div>
    </aside>

    <div class="kb-main">
        <header class="kb-topbar">
            <div class="d-flex align-items-center gap-2">
                @if(! $isPengguna)
                    <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" data-kb-sidebar-toggle aria-label="Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                @else
                    <span class="kb-brand-mark d-lg-none" style="width: 32px; height: 32px; font-size: 0.9rem;">K</span>
                @endif
                <div>
                    <h1 class="h6 mb-0 fw-semibold">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <div class="text-muted" style="font-size: 0.78rem;">@yield('page_subtitle')</div>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-dark border d-none d-md-inline-flex align-items-center gap-1 fw-normal">
                    <i class="bi bi-clock text-primary"></i>
                    <span>{{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
                </span>

                <div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-sm-inline">{{ $authUser->username }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small">{{ $authUser->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $authUser->identity_number ?? 'Tanpa Nomor Identitas' }}</div>
                        </li>
                        <li><a class="dropdown-item small" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
                        @if($isPengguna)
                            <li><a class="dropdown-item small" href="{{ route('recruitment.certificates.mine') }}"><i class="bi bi-award me-2"></i>Sertifikat &amp; Kontrak Saya</a></li>
                        @endif
                        <li><a class="dropdown-item small" href="{{ route('password.change') }}"><i class="bi bi-key me-2"></i>Ganti Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item small text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="kb-content">
            @if(session('temp_password_once'))
                @php
                    $tpInfo = session('temp_password_info') ?? [
                        'name' => session('temp_password_user'),
                        'username' => null,
                        'identity_number' => null,
                        'phone' => null,
                        'password' => session('temp_password_once'),
                        'expires_at' => null,
                    ];
                    $loginUrl = route('login');
                    $copyLines = [
                        'Halo ' . ($tpInfo['name'] ?? 'Mitra KOBANTER') . ', akun KOBANTER Anda sudah aktif.',
                        'Link Login: ' . $loginUrl,
                    ];
                    if (! empty($tpInfo['username'])) {
                        $copyLines[] = 'Username: ' . $tpInfo['username'];
                    }
                    if (! empty($tpInfo['identity_number'])) {
                        $copyLines[] = 'No. Identitas: ' . $tpInfo['identity_number'];
                    }
                    $copyLines[] = 'Password Sementara: ' . ($tpInfo['password'] ?? session('temp_password_once'));
                    $copyLines[] = 'Catatan: Saat login pertama, Anda dapat memilih mengganti password atau tetap memakai password sementara ini' . (! empty($tpInfo['expires_at']) ? ' (berlaku untuk login pertama s/d ' . $tpInfo['expires_at'] . ').' : '.');
                    $copyMessage = implode("\n", $copyLines);

                    $waUrl = null;
                    if (! empty($tpInfo['phone'])) {
                        $digits = preg_replace('/\D+/', '', (string) $tpInfo['phone']);
                        if (str_starts_with($digits, '0')) {
                            $digits = '62' . substr($digits, 1);
                        }
                        if (strlen($digits) >= 9) {
                            $waUrl = 'https://wa.me/' . $digits . '?text=' . rawurlencode($copyMessage);
                        }
                    }
                @endphp
                <div class="alert alert-warning border-warning shadow-sm d-flex align-items-start gap-2" role="alert">
                    <i class="bi bi-shield-exclamation fs-5 mt-1"></i>
                    <div class="flex-grow-1">
                        <div class="fw-bold mb-1">Informasi Login Awal (Hanya Ditampilkan Sekali)</div>
                        <div class="small mb-2">
                            Serahkan langsung kepada <strong>{{ $tpInfo['name'] ?? session('temp_password_user') }}</strong>. Saat login pertama, pengguna dapat memilih mengganti password atau tetap memakai password sementara
                            @if(! empty($tpInfo['expires_at']))
                                (login pertama berlaku s/d <strong>{{ $tpInfo['expires_at'] }}</strong>).
                            @else
                                .
                            @endif
                        </div>

                        <div class="bg-white border rounded p-3 mb-2 small" style="max-width: 520px;">
                            <div class="row g-1">
                                @if(! empty($tpInfo['username']))
                                    <div class="col-5 text-muted">Username</div>
                                    <div class="col-7 font-monospace fw-bold user-select-all">{{ $tpInfo['username'] }}</div>
                                @endif
                                @if(! empty($tpInfo['identity_number']))
                                    <div class="col-5 text-muted">No. Identitas (Alternatif Login)</div>
                                    <div class="col-7 font-monospace fw-bold user-select-all">{{ $tpInfo['identity_number'] }}</div>
                                @endif
                                <div class="col-5 text-muted">Password Sementara</div>
                                <div class="col-7 font-monospace fw-bold fs-6 text-dark user-select-all">{{ $tpInfo['password'] ?? session('temp_password_once') }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-dark" id="kbCopyLoginBtn"
                                    data-copy-text="{{ $copyMessage }}">
                                <i class="bi bi-clipboard me-1"></i> Salin Info Login
                            </button>
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                                    <i class="bi bi-whatsapp me-1"></i> Kirim via WhatsApp
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <script>
                    (function () {
                        const btn = document.getElementById('kbCopyLoginBtn');
                        if (!btn) return;
                        btn.addEventListener('click', async function () {
                            const text = btn.getAttribute('data-copy-text') || '';
                            try {
                                if (navigator.clipboard && window.isSecureContext) {
                                    await navigator.clipboard.writeText(text);
                                } else {
                                    const ta = document.createElement('textarea');
                                    ta.value = text;
                                    document.body.appendChild(ta);
                                    ta.select();
                                    document.execCommand('copy');
                                    ta.remove();
                                }
                                btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin!';
                                setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard me-1"></i> Salin Info Login'; }, 2500);
                            } catch (e) {}
                        });
                    })();
                </script>
            @endif

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-x-circle-fill"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon me-1"></i> Terdapat kesalahan pada input:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-2 border-top bg-white text-muted small d-flex justify-content-between no-print">
            <span>&copy; {{ date('Y') }} {{ $orgName }}</span>
            <span>MVP Tahap 1 · Lokal Laragon</span>
        </footer>
    </div>
</div>

@if($isPengguna)
    <nav class="kb-bottom-nav d-lg-none no-print" aria-label="Navigasi Driver">
        <a href="{{ route('dashboard') }}" class="kb-bottom-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('dashboard') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
            <span>Beranda</span>
        </a>
        <a href="{{ route('attendance.history.index') }}" class="kb-bottom-nav-item {{ request()->routeIs('attendance.history.*', 'attendance.corrections.*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('attendance.history.*', 'attendance.corrections.*') ? 'bi-clock-fill' : 'bi-clock-history' }}"></i>
            <span>Riwayat</span>
        </a>
        <a href="{{ route('attendance.clock.index') }}" class="kb-bottom-nav-item kb-bottom-nav-cta {{ request()->routeIs('attendance.clock.*') ? 'active' : '' }}">
            <span class="kb-bottom-nav-cta-badge">
                <i class="bi bi-geo-alt-fill"></i>
            </span>
            <span>Absensi</span>
        </a>
        <a href="{{ route('attendance.face.enroll') }}" class="kb-bottom-nav-item {{ request()->routeIs('attendance.face.*') ? 'active' : '' }}">
            <i class="bi bi-person-bounding-box"></i>
            <span>Wajah</span>
        </a>
        <a href="{{ route('profile.show') }}" class="kb-bottom-nav-item {{ request()->routeIs('profile.*', 'password.change*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('profile.*', 'password.change*') ? 'bi-person-fill' : 'bi-person' }}"></i>
            <span>Profil</span>
        </a>
    </nav>
@endif

@stack('scripts')
</body>
</html>
