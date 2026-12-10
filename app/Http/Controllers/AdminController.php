<?php

namespace App\Http\Controllers;

use App\Mail\UserInvitationMail;
use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Settings;
use App\Models\User;
use App\Services\MultiSheetXlsxExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class AdminController extends Controller
{
    /** Izin modul yang dapat diatur melalui Manajemen Pengguna. */
    const MODULE_PERMISSIONS = [
        'module.users' => 'Manajemen Pengguna',
        'module.dapur' => 'Dapur',
        'module.cctv' => 'CCTV',
        'module.cctv_anomalies' => 'Laporan Anomali CCTV',
        'module.reports' => 'Laporan & Inspeksi',
        'module.settings' => 'Pengaturan',
    ];

    /** Default izin modul per role (digunakan saat membuat/mengubah user). */
    const ROLE_MODULE_PERMISSIONS = [
        'admin' => [
            'module.users',
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
            'module.settings',
        ],
        'pimpinan' => [
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
        ],
        'pengawas' => [
            'module.reports',
        ],
        'kepala_dapur' => [
            'module.dapur',
            'module.cctv',
            'module.settings',
        ],
    ];

    /**
     * Default izin modul untuk role.
     */
    protected function defaultModulePermissions(string $role): array
    {
        return self::ROLE_MODULE_PERMISSIONS[$role] ?? [];
    }

    /**
     * Jaring pengaman: tolak perubahan yang membuat tidak ada satu pun user
     * yang masih punya izin `module.users`.
     */
    protected function guardLastUserAdmin(User $user, array $newPermissions): void
    {
        $hasModuleUsers = in_array('module.users', $newPermissions, true);
        $userHasModuleUsers = Permission::where('name', 'module.users')->where('guard_name', 'web')->exists() && $user->hasPermissionTo('module.users');

        if ($userHasModuleUsers && ! $hasModuleUsers) {
            $permission = Permission::where('name', 'module.users')->first();

            $remaining = $permission
                ? DB::table('model_has_permissions')
                    ->where('permission_id', $permission->id)
                    ->where('model_id', '!=', $user->getKey())
                    ->where('model_type', User::class)
                    ->count()
                : 0;

            if ($remaining === 0) {
                throw ValidationException::withMessages([
                    'permissions' => 'Tidak dapat mencabut izin Manajemen Pengguna: minimal harus tetap ada satu akun yang memiliki izin tersebut.',
                ]);
            }
        }
    }

    // User Management
    public function users(Request $request)
    {
        $query = User::with(['registeredBy', 'dapur', 'dapurs'])->latest();

        $query->active();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function exportUsers(Request $request)
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403);
        }

        $query = User::with(['registeredBy', 'dapur', 'dapurs'])->latest();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'active' => $query->whereNull('deleted_at'),
                'inactive' => $query->whereNull('deleted_at')->whereNull('email_verified_at'),
                'deleted' => $query->whereNotNull('deleted_at'),
                default => $query->whereNull('deleted_at'),
            };
        } else {
            $query->whereNull('deleted_at');
        }

        $users = $query->get();
        $format = $request->get('format', 'xlsx');
        $filename = 'data-user-'.now()->format('Ymd_His');

        if ($format === 'pdf') {
            return view('admin.users.print', compact('users', 'filename'));
        }

        $columns = ['Nama', 'Email', 'Role', 'Dapur', 'Akses', 'Status', 'Terdaftar'];
        $rows = [];
        foreach ($users as $u) {
            $rows[] = [
                'values' => [
                    $u->name,
                    $u->email,
                    $u->role_label ?? $u->role,
                    $u->dapur?->nama ?? ($u->dapurs->count() > 0 ? $u->dapurs->pluck('nama')->implode(', ') : '-'),
                    $u->access_description ?? '-',
                    $u->status_label,
                    $u->created_at->format('d/m/Y H:i'),
                ],
                'style' => null,
            ];
        }

        $sheetList = [['name' => 'User', 'groups' => [['name' => 'Semua User', 'rows' => $rows]]]];
        $xlsx = MultiSheetXlsxExport::generate($sheetList, $filename.'.xlsx', $columns);

        return response($xlsx)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
    }

    public function createUser()
    {
        $dapurs = Dapur::orderBy('nama')->with('kepalaDapur')->get();
        $dapurData = $dapurs->map(fn ($d) => [
            'id' => $d->id,
            'nama' => $d->nama,
            'wilayah' => $d->wilayah,
            'kabupaten_kota' => $d->kabupaten_kota,
            'kecamatan' => $d->kecamatan,
            'kepala_dapur_name' => $d->kepalaDapur ? $d->kepalaDapur->name : null,
            'kepala_dapur_id' => $d->kepalaDapur ? $d->kepalaDapur->id : null,
        ])->toArray();

        $divisiRoles = [
            'humas' => 'Humas',
            'sdm' => 'SDM',
            'organisasi' => 'Organisasi',
            'mitra' => 'Mitra',
        ];

        return view('admin.users.create', compact('dapurs', 'dapurData', 'divisiRoles'))
            ->with('kabupatenKota', config('banten.kabupaten_kota'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'role' => ['required', 'in:admin,pengawas,pimpinan,kepala_dapur,humas,sdm,organisasi,mitra'],
            'dapur_id' => ['nullable', 'exists:dapurs,id'],
            'dapur_ids' => ['nullable', 'array'],
            'dapur_ids.*' => ['exists:dapurs,id'],
            'kabupaten_kota' => ['nullable', 'string', Rule::in(config('banten.kabupaten_kota'))],
            'is_active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['in:module.users,module.dapur,module.cctv,module.cctv_anomalies,module.reports,module.settings'],
        ]); // Pesan khusus dapur_id/dapur_ids ada di blok role-specific di bawah (di sini nullable, jadi tak pernah memicu).

        // Role-specific validation
        if ($validated['role'] === 'kepala_dapur') {
            $request->validate([
                'dapur_id' => ['required', 'exists:dapurs,id'],
            ], [
                'dapur_id.required' => 'Dapur wajib dipilih untuk Kepala Dapur.',
            ]);

            // Check if dapur already has a kepala_dapur
            $existingKepala = User::where('role', 'kepala_dapur')
                ->where('dapur_id', $validated['dapur_id'])
                ->first();
            if ($existingKepala) {
                return back()->withErrors([
                    'dapur_id' => 'Dapur ini sudah memiliki Kepala Dapur: '.$existingKepala->name.'. Ubah atau hapus Kepala Dapur lama terlebih dahulu sebelum menetapkan Kepala Dapur baru.',
                ])->withInput();
            }
        }

        if ($validated['role'] === 'pengawas') {
            $kabupatenKota = $validated['kabupaten_kota'];
            $request->validate([
                'kabupaten_kota' => ['required', Rule::in(config('banten.kabupaten_kota'))],
                'dapur_ids' => ['required', 'array', 'min:1', 'max:5'],
                'dapur_ids.*' => [Rule::exists('dapurs', 'id')->where('kabupaten_kota', $kabupatenKota)],
            ], [
                'kabupaten_kota.required' => 'Kabupaten/Kota wajib dipilih untuk Pengawas.',
                'kabupaten_kota.in' => 'Kabupaten/Kota tidak valid.',
                'dapur_ids.required' => 'Minimal 1 dapur wajib dipilih untuk Pengawas.',
                'dapur_ids.min' => 'Minimal 1 dapur wajib dipilih untuk Pengawas.',
                'dapur_ids.max' => 'Maksimal 5 dapur yang boleh ditugaskan kepada satu Pengawas.',
            ]);
        }

        // Undangan: tidak ada password plaintext di UI. Jika tidak ada password,
        // set must_change_password=true agar user diarahkan ke form ganti password
        // melalui link reset password yang dikirim lewat email.
        $isUndangan = empty($validated['password']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $isUndangan ? Hash::make(Str::random(32)) : Hash::make($validated['password']),
            'role' => $validated['role'],
            'registered_by' => auth()->id(),
            'dapur_id' => $validated['dapur_id'] ?? null,
            'kabupaten_kota' => $validated['role'] === 'pengawas' ? ($validated['kabupaten_kota'] ?? null) : null,
            'is_active' => $validated['is_active'] ?? true,
            'must_change_password' => $isUndangan,
        ]);

        // Sync multi-dapur for pengawas
        if ($user->isPengawas() && ! empty($validated['dapur_ids'])) {
            $user->dapurs()->sync(array_map(fn ($id) => (string) $id, $validated['dapur_ids']));
        }

        // Kirim link reset password lewat email untuk undangan (tanpa password plaintext).
        if ($isUndangan) {
            $token = \Illuminate\Support\Facades\Password::createToken($user);
            $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email], false);
            Mail::to($user->email)->send(new UserInvitationMail($user, $resetUrl));
        }

        // Sync izin modul (default berdasarkan role, kecuali ditimpa admin)
        $newPermissions = $validated['permissions'] ?? $this->defaultModulePermissions($validated['role']);
        $this->guardLastUserAdmin($user, $newPermissions);
        $newPermissions = Permission::whereIn('name', $newPermissions)->where('guard_name', 'web')->pluck('name')->toArray();
        $user->syncPermissions($newPermissions);

        $statusMessage = $isUndangan
            ? 'User berhasil diundang. Link reset password telah dikirim ke email.'
            : 'User berhasil dibuat.';

        return redirect()->route('admin.users')->with('status', $statusMessage);
    }

    public function editUser(User $user)
    {
        if ($user->id === auth()->id()) {
            abort(403, 'Tidak bisa mengedit akun sendiri.');
        }
        if ($user->isAdmin()) {
            abort(403, 'Tidak bisa mengedit admin lain.');
        }

        $dapurs = Dapur::orderBy('nama')->with('kepalaDapur')->get();
        $dapurData = $dapurs->map(fn ($d) => [
            'id' => $d->id,
            'nama' => $d->nama,
            'wilayah' => $d->wilayah,
            'kabupaten_kota' => $d->kabupaten_kota,
            'kecamatan' => $d->kecamatan,
            'kepala_dapur_name' => $d->kepalaDapur ? $d->kepalaDapur->name : null,
            'kepala_dapur_id' => $d->kepalaDapur ? $d->kepalaDapur->id : null,
        ])->toArray();

        return view('admin.users.edit', compact('user', 'dapurs', 'dapurData'))
            ->with('kabupatenKota', config('banten.kabupaten_kota'));
    }

    public function updateUser(Request $request, User $user)
    {
        if ($user->id === auth()->id()) {
            abort(403);
        }
        if ($user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,pengawas,pimpinan,kepala_dapur,humas,sdm,organisasi,mitra'],
            'dapur_id' => ['nullable', 'exists:dapurs,id'],
            'dapur_ids' => ['nullable', 'array'],
            'dapur_ids.*' => ['exists:dapurs,id'],
            'kabupaten_kota' => ['nullable', 'string', Rule::in(config('banten.kabupaten_kota'))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['in:module.users,module.dapur,module.cctv,module.cctv_anomalies,module.reports,module.settings'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], [
            'dapur_id.required' => 'Dapur wajib dipilih untuk Kepala Dapur.',
            'dapur_ids.required' => 'Minimal 1 dapur wajib dipilih untuk Pengawas.',
            'dapur_ids.min' => 'Minimal 1 dapur wajib dipilih untuk Pengawas.',
        ]);

        // Role-specific validation
        if ($validated['role'] === 'kepala_dapur') {
            $request->validate([
                'dapur_id' => ['required', 'exists:dapurs,id'],
            ], [
                'dapur_id.required' => 'Dapur wajib dipilih untuk Kepala Dapur.',
            ]);

            // Check if dapur already has a kepala_dapur (other than this user)
            $existingKepala = User::where('role', 'kepala_dapur')
                ->where('dapur_id', $validated['dapur_id'])
                ->where('id', '!=', $user->id)
                ->first();
            if ($existingKepala) {
                return back()->withErrors([
                    'dapur_id' => 'Dapur ini sudah memiliki Kepala Dapur: '.$existingKepala->name.'. Ubah atau hapus Kepala Dapur lama terlebih dahulu sebelum menetapkan Kepala Dapur baru.',
                ])->withInput();
            }
        }

        if ($validated['role'] === 'pengawas') {
            $kabupatenKota = $validated['kabupaten_kota'];
            $request->validate([
                'kabupaten_kota' => ['required', Rule::in(config('banten.kabupaten_kota'))],
                'dapur_ids' => ['required', 'array', 'min:1', 'max:5'],
                'dapur_ids.*' => [Rule::exists('dapurs', 'id')->where('kabupaten_kota', $kabupatenKota)],
            ], [
                'kabupaten_kota.required' => 'Kabupaten/Kota wajib dipilih untuk Pengawas.',
                'kabupaten_kota.in' => 'Kabupaten/Kota tidak valid.',
                'dapur_ids.required' => 'Minimal 1 dapur wajib dipilih untuk Pengawas.',
                'dapur_ids.min' => 'Minimal 1 dapur wajib dipilih untuk Pengawas.',
                'dapur_ids.max' => 'Maksimal 5 dapur yang boleh ditugaskan kepada satu Pengawas.',
            ]);
        }

        $update = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'dapur_id' => $validated['dapur_id'] ?? null,
            'kabupaten_kota' => $validated['role'] === 'pengawas' ? ($validated['kabupaten_kota'] ?? null) : null,
            'is_active' => $validated['is_active'] ?? true,
        ];

        // Password baru dari form edit user.
        if ($validated['password'] ?? null) {
            $update['password'] = Hash::make($validated['password']);
        }

        $user->update($update);

        // Sync multi-dapur for pengawas
        if ($user->isPengawas()) {
            $user->dapurs()->sync(array_map(fn ($id) => (string) $id, $validated['dapur_ids'] ?? []));
        } elseif ($user->isKepalaDapur()) {
            // Kepala dapur hanya punya 1 dapur (dapur_id)
            $user->dapurs()->detach();
        }

        // Sync izin modul (default berdasarkan role, kecuali ditimpa admin)
        $newPermissions = $validated['permissions'] ?? $this->defaultModulePermissions($validated['role']);
        $this->guardLastUserAdmin($user, $newPermissions);
        $newPermissions = Permission::whereIn('name', $newPermissions)->where('guard_name', 'web')->pluck('name')->toArray();
        $user->syncPermissions($newPermissions);

        return redirect()->route('admin.users')->with('status', 'User berhasil diperbarui.');
    }

    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id()) {
            abort(403, 'Tidak bisa menghapus akun sendiri.');
        }
        if ($user->isAdmin()) {
            abort(403, 'Tidak bisa menghapus admin.');
        }

        $user->delete();

        return redirect()->route('admin.users')->with('status', 'User berhasil dihapus (soft delete).');
    }

    /**
     * Nonaktifkan akun: set is_active false, must_change_password false,
     * tanpa soft delete agar data tetap ada. Sesi lama akan dicabut pada
     * request berikutnya lewat middleware.
     */
    public function deactivateUser(User $user)
    {
        if ($user->id === auth()->id()) {
            abort(403, 'Tidak bisa menonaktifkan akun sendiri.');
        }
        if ($user->isAdmin()) {
            abort(403, 'Tidak bisa menonaktifkan admin.');
        }

        $user->deactivate();

        return redirect()->route('admin.users')->with('status', 'Akun berhasil dinonaktifkan. Sesi akan dicabut pada request berikutnya.');
    }

    // Archived Users (Soft Deleted)
    public function archivedUsers(Request $request)
    {
        $query = User::onlyTrashed()->with(['registeredBy', 'dapur', 'dapurs'])->latest();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users.archive', compact('users'));
    }

    public function restoreUser($id)
    {
        $user = User::withTrashed()->findOrFail($id);

        if ($user->isAdmin()) {
            abort(403, 'Tidak bisa restore admin.');
        }

        $user->restore();

        return redirect()->route('admin.users.archive')->with('status', 'User berhasil dipulihkan.');
    }

    public function forceDeleteUser($id)
    {
        $user = User::withTrashed()->findOrFail($id);

        if ($user->id === auth()->id()) {
            abort(403, 'Tidak bisa menghapus akun sendiri.');
        }
        if ($user->isAdmin()) {
            abort(403, 'Tidak bisa menghapus admin.');
        }

        $user->forceDelete();

        return redirect()->route('admin.users.archive')->with('status', 'User berhasil dihapus permanen.');
    }

    // Dashboard Stats
    public function dashboard()
    {
        $totalCctv = Cctv::count();
        $cctvOnline = Cctv::where('status', 'online')->count();
        $laporanHariIni = Laporan::whereDate('created_at', today())->count();
        $laporanHariIniSelesai = Laporan::whereDate('created_at', today())->where('status', 'diperiksa')->count();

        $stats = [
            'total_dapur' => Dapur::count(),
            'total_cctv' => $totalCctv,
            'cctv_online' => $cctvOnline,
            'anomaly_reports_open' => CctvAnomalyReport::count(),
            'laporan_hari_ini' => $laporanHariIni,
            'laporan_hari_ini_selesai' => $laporanHariIniSelesai,
            'total_pengawas' => User::where('role', 'pengawas')->active()->count(),
            'total_pimpinan' => User::where('role', 'pimpinan')->active()->count(),
            'total_kepala_dapur' => User::where('role', 'kepala_dapur')->active()->count(),
            'pengawas_without_dapur' => User::where('role', 'pengawas')
                ->active()
                ->whereDoesntHave('dapurs')
                ->count(),
            'kepala_dapur_without_dapur' => User::where('role', 'kepala_dapur')
                ->whereNull('dapur_id')
                ->count(),
        ];

        $dapurs = Dapur::withCount([
            'cctvs',
            'cctvs as cctvs_online_count' => fn ($q) => $q->where('status', 'online'),
        ])
            ->with(['users' => function ($q) {
                $q->where('role', 'kepala_dapur');
            }])
            ->get();

        // Pengawas assignment overview
        $pengawas = User::where('role', 'pengawas')
            ->with('dapurs')
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'email' => $p->email,
                    'dapur_count' => $p->dapurs->count(),
                    'dapur_names' => $p->dapurs->pluck('nama')->implode(', '),
                ];
            });

        $recentLaporans = Laporan::with('createdBy', 'dapur')
            ->latest()
            ->limit(10)
            ->get();

        $recentAnomalies = CctvAnomalyReport::with('cctv.dapur', 'admin')
            ->latest()
            ->limit(10)
            ->get();

        // Kandidat preview CCTV: prioritas yang punya stream key (stream_url/web_rtc_url
        // adalah accessor turunan dari stream_key, bukan kolom DB).
        $previewCctvs = Cctv::with('dapur')
            ->whereNotNull('stream_key')
            ->orderByRaw("CASE status WHEN 'online' THEN 1 WHEN 'maintenance' THEN 2 ELSE 3 END")
            ->latest('last_checked_at')
            ->limit(10)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'nama' => $c->nama ?? 'Kamera',
                'dapur' => $c->dapur?->nama ?? '-',
                'status' => $c->status,
                'stream_url' => $c->stream_url,
                'web_rtc_url' => $c->web_rtc_url,
                'show_url' => route('admin.cctvs.show', $c),
            ]);

        if ($previewCctvs->isEmpty()) {
            $previewCctvs = Cctv::with('dapur')->latest('last_checked_at')->limit(10)->get()->map(fn ($c) => [
                'id' => $c->id,
                'nama' => $c->nama ?? 'Kamera',
                'dapur' => $c->dapur?->nama ?? '-',
                'status' => $c->status,
                'stream_url' => $c->stream_url,
                'web_rtc_url' => $c->web_rtc_url,
                'show_url' => route('admin.cctvs.show', $c),
            ]);
        }

        // Aktivitas terbaru gabungan dari laporan dan anomali, diurutkan terbaru.
        // 4 tipe real (tanpa palsukan riwayat status kamera yang tidak ada di DB):
        //  1. Laporan inspeksi dikirim     ✓ hijau  (Laporan baru, status diperiksa)
        //  2. Temuan perlu tindak lanjut   ⚑ kuning (Laporan status temuan/tindak lanjut)
        //  3. Laporan inspeksi ditutup    ▤ ungu   (Laporan status selesai)
        //  4. Temuan anomali CCTV          ▣ biru   (CctvAnomalyReport baru)
        $activities = collect();
        foreach ($recentLaporans as $laporan) {
            $status = $laporan->status;
            if ($status === 'selesai') {
                $activities->push([
                    'type' => 'laporan_diperiksa',
                    'title' => 'Laporan inspeksi ditutup',
                    'subtitle' => ($laporan->createdBy?->name ?? 'Admin').' · '.($laporan->dapur?->nama ?? 'Dapur'),
                    'time' => $laporan->created_at,
                    'icon' => '▤',
                    'color' => 'purple',
                ]);
            } elseif (in_array($status, ['temuan', 'tindak lanjut'])) {
                $activities->push([
                    'type' => 'temuan_tindak_lanjut',
                    'title' => 'Temuan perlu tindak lanjut',
                    'subtitle' => ($laporan->createdBy?->name ?? 'Pengawas').' · '.($laporan->dapur?->nama ?? 'Dapur'),
                    'time' => $laporan->updated_at ?? $laporan->created_at,
                    'icon' => '⚑',
                    'color' => 'yellow',
                ]);
            } else {
                // 'diperiksa' (default) atau status lain: laporan baru dikirim.
                $activities->push([
                    'type' => 'laporan_dikirim',
                    'title' => 'Laporan inspeksi dikirim',
                    'subtitle' => ($laporan->createdBy?->name ?? 'Pengawas').' · '.($laporan->dapur?->nama ?? 'Dapur'),
                    'time' => $laporan->created_at,
                    'icon' => '✓',
                    'color' => 'green',
                ]);
            }
        }
        foreach ($recentAnomalies as $anomaly) {
            $activities->push([
                'type' => 'anomali_cctv',
                'title' => 'Temuan anomali CCTV',
                'subtitle' => ($anomaly->cctv?->dapur?->nama ?? 'Dapur').' · '.($anomaly->cctv?->nama ?? 'Kamera'),
                'time' => $anomaly->created_at,
                'icon' => '▣',
                'color' => 'blue',
            ]);
        }
        $recentActivities = $activities->sortByDesc('time')->take(4)->values();

        // Grafik aktivitas: laporan inspeksi 7 hari terakhir.
        $sevenDaysAgo = today()->subDays(6);
        $laporanPerHari = Laporan::whereDate('created_at', '>=', $sevenDaysAgo)
            ->selectRaw('DATE(created_at) as tanggal, COUNT(*) as jumlah')
            ->groupBy('tanggal')
            ->pluck('jumlah', 'tanggal')
            ->all();
        $chartLaporan = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = today()->subDays($i)->format('Y-m-d');
            $chartLaporan[$tgl] = (int) ($laporanPerHari[$tgl] ?? 0);
        }

        // Grafik komposisi: CCTV menurut status.
        $chartCctv = [
            'online' => Cctv::where('status', 'online')->count(),
            'offline' => Cctv::where('status', 'offline')->count(),
            'maintenance' => Cctv::where('status', 'maintenance')->count(),
        ];

        return view('admin.dashboard', compact('stats', 'dapurs', 'pengawas', 'recentLaporans', 'recentAnomalies', 'previewCctvs', 'recentActivities', 'chartLaporan', 'chartCctv'));
    }

    // Settings
    public function settings()
    {
        $settings = Settings::allKeyed();
        $general = Settings::group('general');

        // Filter office settings from general group
        $map = collect($general)->only(['office_lat', 'office_lng', 'office_address'])->toArray();

        // Filter branding settings from general group (they're stored in 'general' group in DB)
        $branding = collect($general)->only(['app_name_desktop', 'app_name_web', 'app_tagline'])->toArray();

        return view('admin.settings', compact('settings', 'branding', 'map', 'general'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'app_name_desktop' => ['required', 'string', 'max:100'],
            'app_name_web' => ['required', 'string', 'max:100'],
            'app_tagline' => ['nullable', 'string', 'max:150'],
            'office_lat' => ['required', 'numeric', 'between:-90,90'],
            'office_lng' => ['required', 'numeric', 'between:-180,180'],
            'office_address' => ['nullable', 'string', 'max:255'],
        ]);

        Settings::set('app_name_desktop', $validated['app_name_desktop']);
        Settings::set('app_name_web', $validated['app_name_web']);
        Settings::set('app_tagline', $validated['app_tagline'] ?? '');
        Settings::set('office_lat', $validated['office_lat']);
        Settings::set('office_lng', $validated['office_lng']);
        Settings::set('office_address', $validated['office_address'] ?? '');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengaturan berhasil disimpan.',
            ]);
        }

        return redirect()->route('admin.settings')->with('status', 'Pengaturan berhasil disimpan.');
    }

    // Profile Settings
    public function editProfile()
    {
        $user = auth()->user();

        return view('admin.settings.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $update = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($validated['password'] ?? null) {
            $update['password'] = Hash::make($validated['password']);
        }

        $user->update($update);

        return redirect()->route('admin.settings.profile')->with('status', 'Profil berhasil diperbarui.');
    }
}
