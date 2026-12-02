<?php

namespace App\Exports;

use App\Models\Laporan;
use App\Services\MultiSheetXlsxExport;

class LaporanXlsxExport
{
    public function __construct(
        protected ?string $startDate = null,
        protected ?string $endDate = null,
        protected ?string $dapurId = null,
        protected ?string $createdBy = null,
    ) {}

    public function generate(): string
    {
        $laporans = $this->query()->latest()->get();

        // Kelompokkan laporan per Kab/Kota -> Kecamatan -> Dapur, sama pola ekspor CCTV/Dapur.
        $grouped = [];
        foreach ($laporans as $laporan) {
            $dapur = $laporan->dapur;
            $kab = $dapur?->kabupaten_kota ?? '-';
            $kec = $dapur?->kecamatan ?? '-';
            $dapurNama = $dapur?->nama ?? '-';

            if (! isset($grouped[$kab])) {
                $grouped[$kab] = ['name' => $kab, 'groups' => []];
            }
            if (! isset($grouped[$kab]['groups'][$kec])) {
                $grouped[$kab]['groups'][$kec] = ['name' => $kec, 'groups' => []];
            }
            if (! isset($grouped[$kab]['groups'][$kec]['groups'][$dapurNama])) {
                $grouped[$kab]['groups'][$kec]['groups'][$dapurNama] = ['name' => $dapurNama, 'rows' => []];
            }

            $grouped[$kab]['groups'][$kec]['groups'][$dapurNama]['rows'][] = [
                'values' => [
                    $laporan->created_at->format('d/m/Y H:i:s'),
                    $laporan->createdBy->name ?? '-',
                    $laporan->status->value ?? $laporan->status,
                    $laporan->catatan ?? '-',
                    (string) ($laporan->latitude ?? '-'),
                    (string) ($laporan->longitude ?? '-'),
                ],
                'style' => null,
            ];
        }

        $columns = ['Tanggal', 'Pengawas', 'Status', 'Catatan', 'Latitude', 'Longitude'];
        $sheetList = array_values($grouped);

        return MultiSheetXlsxExport::generate($sheetList, 'laporan-inspeksi.xlsx', $columns);
    }

    protected function query()
    {
        $query = Laporan::with('createdBy', 'dapur');

        // Batas akses dioper dari controller: pengawas hanya laporan sendiri.
        if ($this->createdBy) {
            $query->where('created_by', $this->createdBy);
        }

        if ($this->dapurId) {
            $query->where('dapur_id', $this->dapurId);
        }

        if ($this->startDate) {
            $query->whereDate('created_at', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->whereDate('created_at', '<=', $this->endDate);
        }

        return $query;
    }
}
