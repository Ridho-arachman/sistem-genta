<!-- 4 stat-card ringkasan monitoring CCTV dapur -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <x-kepala-dapur::stat-card label="Total Dapur" :value="$stats['total_dapur']" note="Dapur yang ditugaskan ke Anda" icon="⌂" />
    <x-kepala-dapur::stat-card label="Kamera Online" :value="$stats['cctv_online'] . '/' . $stats['total_cctv']" icon="▣" value-class="text-green-800" icon-class="bg-green-100 text-green-800"
        :note="$stats['total_cctv'] > 0 ? number_format($stats['cctv_online'] / $stats['total_cctv'] * 100, 1, ',', '.') . '%' : '0%'" />
    <x-kepala-dapur::stat-card label="Kamera Offline" :value="$stats['cctv_offline']" icon="◌" value-class="text-red-800" icon-class="bg-red-100 text-red-800" note="Butuh penanganan" />
    <x-kepala-dapur::stat-card label="Maintenance" :value="$stats['cctv_maintenance']" icon="◐" value-class="text-yellow-800" icon-class="bg-yellow-100 text-yellow-800" note="Sedang perawatan" />
</div>
