<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    /**
     * Pegawai CRUD untuk divisi SDM (web, butuh login + izin module.pegawai).
     * - SDM & admin: akses penuh CRUD + import/export.
     * - Pimpinan: read-only (index, show) jika punya izin module.pegawai.
     * - Role lain: 403.
     */
    public function __construct()
    {
        $this->authorizePegawai();
    }

    /**
     * Gate akses modul pegawai.
     */
    protected function authorizePegawai(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Akses ditolak. Harus login.');
        }

        $hasPermission = $user->hasModulePermission('module.pegawai');
        $isSdm = $user->isSdm();
        $isAdmin = $user->isAdmin();
        $isPimpinan = $user->isPimpinan();

        // Admin: akses penuh tanpa perlu izin module.pegawai.
        // SDM: akses penuh dengan izin module.pegawai.
        // Pimpinan: read-only dengan izin module.pegawai.
        // Role lain: 403.
        if ($isAdmin) {
            $this->pegawaiAccess = ['full' => true, 'readOnly' => false];

            return;
        }

        if (! $hasPermission) {
            abort(403, 'Akses ditolak. Izin modul Pegawai diperlukan.');
        }

        $this->pegawaiAccess = [
            'full' => $isSdm,
            'readOnly' => $isPimpinan,
        ];
    }

    /**
     * Cek apakah akses tulis diizinkan.
     */
    protected function allowWrite(): void
    {
        if (! $this->pegawaiAccess['full']) {
            abort(403, 'Akses ditolak. Hanya SDM dan admin yang dapat mengubah data pegawai.');
        }
    }

    public function index(Request $request)
    {
        if (! ($this->pegawaiAccess['full'] || $this->pegawaiAccess['readOnly'])) {
            abort(403);
        }

        $query = Pegawai::query()->aktif()->orderBy('nama', 'asc');

        $search = $request->query('search', '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        $status = $request->query('status_kepegawaian', '');
        if (in_array($status, ['pns', 'pppk', 'kontrak', 'lainnya'], true)) {
            $query->where('status_kepegawaian', $status);
        }

        $pegawais = $query->paginate(10)->withQueryString();

        return view('sdm.pegawai.index', [
            'pegawais' => $pegawais,
            'search' => $search,
            'status' => $status,
            'pegawaiAccess' => $this->pegawaiAccess,
        ]);
    }

    public function create()
    {
        $this->allowWrite();

        return view('sdm.pegawai.create');
    }

    public function store(Request $request)
    {
        $this->allowWrite();

        $validated = $this->validatePegawai($request);

        $foto = null;
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto')->store('pegawai', 'public');
        }

        $pegawai = Pegawai::create(array_merge($validated, [
            'foto' => $foto,
        ]));

        return redirect()->route('ruang.sdm.pegawai.show', $pegawai)
            ->with('status', 'Pegawai berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai)
    {
        if (! ($this->pegawaiAccess['full'] || $this->pegawaiAccess['readOnly'])) {
            abort(403);
        }

        return view('sdm.pegawai.show', compact('pegawai'));
    }

    public function edit(Pegawai $pegawai)
    {
        $this->allowWrite();

        return view('sdm.pegawai.edit', compact('pegawai'));
    }

    public function update(Request $request, Pegawai $pegawai)
    {
        $this->allowWrite();

        $validated = $this->validatePegawai($request, $pegawai->id);

        $foto = $pegawai->foto;
        if ($request->hasFile('foto')) {
            if ($pegawai->foto) {
                Storage::disk('public')->delete($pegawai->foto);
            }
            $foto = $request->file('foto')->store('pegawai', 'public');
        }

        $pegawai->update(array_merge($validated, [
            'foto' => $foto,
        ]));

        return redirect()->route('ruang.sdm.pegawai.show', $pegawai)
            ->with('status', 'Pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai)
    {
        $this->allowWrite();

        if ($pegawai->foto) {
            Storage::disk('public')->delete($pegawai->foto);
        }
        $pegawai->delete();

        return redirect()->route('ruang.sdm.pegawai.index')
            ->with('status', 'Pegawai berhasil dihapus.');
    }

    /**
     * Form impor data pegawai dari Excel/CSV.
     */
    public function importForm()
    {
        $this->allowWrite();

        return view('sdm.pegawai.import');
    }

    /**
     * Impor data pegawai dari file Excel/CSV.
     * Baris yang gagal divalidasi dilaporkan tanpa menggagalkan seluruh impor.
     */
    public function import(Request $request)
    {
        $this->allowWrite();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:2048'],
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();

        if ($extension === 'csv') {
            $handle = fopen($file->getRealPath(), 'r');
            $header = fgetcsv($handle);
            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = array_combine($header, $row);
            }
            fclose($handle);
        } else {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray(null, true, true, true);
            $header = array_shift($rows);
        }

        $success = 0;
        $failed = [];
        $rowNumber = 1;

        foreach ($rows as $row) {
            $rowNumber++;
            $data = array_change_key_case(array_map('trim', $row), CASE_LOWER);

            $validator = Validator::make($data, [
                'nama' => ['required', 'string', 'max:255'],
                'nip' => ['nullable', 'string', 'max:20', Rule::unique('pegawais', 'nip')],
                'jabatan' => ['nullable', 'string', 'max:255'],
                'unit' => ['nullable', 'string', 'max:255'],
                'status_kepegawaian' => ['nullable', Rule::in(['pns', 'pppk', 'kontrak', 'lainnya'])],
                'email' => ['nullable', 'email', 'max:255'],
                'telepon' => ['nullable', 'string', 'max:20'],
                'tanggal_masuk' => ['nullable', 'date'],
                'user_id' => ['nullable', 'exists:users,id'],
            ]);

            if ($validator->fails()) {
                $failed[] = [
                    'row' => $rowNumber,
                    'nama' => $data['nama'] ?? '-',
                    'errors' => $validator->errors()->all(),
                ];

                continue;
            }

            Pegawai::create($validator->validated());
            $success++;
        }

        return back()->with([
            'import_success' => $success,
            'import_failed' => count($failed),
            'import_errors' => $failed,
        ]);
    }

    /**
     * Ekspor data pegawai ke Excel.
     */
    public function export()
    {
        $this->allowWrite();

        $pegawais = Pegawai::aktif()->orderBy('nama', 'asc')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Pegawai');

        $headers = [
            'A' => 'Nama',
            'B' => 'NIP',
            'C' => 'Jabatan',
            'D' => 'Unit',
            'E' => 'Status Kepegawaian',
            'F' => 'Email',
            'G' => 'Telepon',
            'H' => 'Tanggal Masuk',
            'I' => 'User ID',
        ];

        $row = 1;
        foreach ($headers as $col => $label) {
            $sheet->setCellValue($col.$row, $label);
        }
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);

        $row = 2;
        foreach ($pegawais as $pegawai) {
            $sheet->setCellValue('A'.$row, $pegawai->nama);
            $sheet->setCellValue('B'.$row, $pegawai->nip ?? '-');
            $sheet->setCellValue('C'.$row, $pegawai->jabatan ?? '-');
            $sheet->setCellValue('D'.$row, $pegawai->unit ?? '-');
            $sheet->setCellValue('E'.$row, $pegawai->status_kepegawaian ?? '-');
            $sheet->setCellValue('F'.$row, $pegawai->email ?? '-');
            $sheet->setCellValue('G'.$row, $pegawai->telepon ?? '-');
            $sheet->setCellValue('H'.$row, $pegawai->tanggal_masuk?->format('Y-m-d') ?? '-');
            $sheet->setCellValue('I'.$row, $pegawai->user_id ?? '-');
            $row++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new XlsxWriter($spreadsheet);
        $filename = 'data-pegawai-'.now()->format('Ymd_His').'.xlsx';

        return (new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        }))->withHeaders([
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Unduh template impor pegawai (Excel).
     */
    public function downloadTemplate()
    {
        $this->allowWrite();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Pegawai');

        $headers = [
            'A' => 'nama',
            'B' => 'nip',
            'C' => 'jabatan',
            'D' => 'unit',
            'E' => 'status_kepegawaian',
            'F' => 'email',
            'G' => 'telepon',
            'H' => 'tanggal_masuk',
            'I' => 'user_id',
        ];

        $row = 1;
        foreach ($headers as $col => $label) {
            $sheet->setCellValue($col.$row, $label);
        }
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);

        // Contoh baris data
        $sheet->setCellValue('A2', 'Contoh Nama Pegawai');
        $sheet->setCellValue('B2', '1234567890');
        $sheet->setCellValue('C2', 'Kepala Bagian');
        $sheet->setCellValue('D2', 'SDM');
        $sheet->setCellValue('E2', 'pns');
        $sheet->setCellValue('F2', 'contoh@example.com');
        $sheet->setCellValue('G2', '08123456789');
        $sheet->setCellValue('H2', '2020-01-15');
        $sheet->setCellValue('I2', '');

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new XlsxWriter($spreadsheet);
        $filename = 'template-data-pegawai.xlsx';

        return (new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        }))->withHeaders([
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Validasi input pegawai (create/update).
     */
    protected function validatePegawai(Request $request, ?string $exceptId = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:20', Rule::unique('pegawais', 'nip')->ignore($exceptId)],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:255'],
            'status_kepegawaian' => ['nullable', Rule::in(['pns', 'pppk', 'kontrak', 'lainnya'])],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:20'],
            'tanggal_masuk' => ['nullable', 'date'],
            'user_id' => ['nullable', 'exists:users,id'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
