# AI — Panduan fitur AI (belum ada fitur AI aktif)

**Status**: tidak ada fitur AI di GENTA Pangan Banten saat ini · digabung dari `PROMPT_ENGINEERING.md`, `MEMORY_AND_CONTEXT.md`, dan `AI_EVALUATION_AND_BENCHMARKS.md` (2026-12-14, issue #125 — ketiganya panduan "kalau nanti ada fitur AI"). Tidak ada kode AI di `app/` sekarang.

---

## PROMPT_ENGINEERING — Panduan (belum ada fitur AI)

**Status**: tidak ada fitur AI aktif di GENTA Pangan Banten saat ini · 2026-11-18

Dokumen ini adalah panduan jika fitur AI ditambahkan nanti (mis. ringkasan otomatis laporan pengawasan, rekomendasi tindakan, atau chat asisten pengawas). Tidak ada kode AI di `app/` sekarang.

### Prinsip dasar (kalau dibangun)
- Prompt disimpan di `config/ai.php` atau `resources/ai/prompts/*.md`, di-version-control, bukan inline di controller.
- Template: system prompt (peran + konteks domain GENTA), few-shot contoh domain dapur Indonesia, instruksi output (JSON bila di-parse, plain text bila hanya ditampilkan).
- Selalu sebut zona waktu WIB dan terminologi domain (dapur, pengawas, MBG) di system prompt.

### Checklist sebelum merge fitur AI
- [ ] Tidak mengirim PII pengguna tanpa pseudonimisasi (email, nama pengawas boleh, tapi pertimbangkan masking).
- [ ] Timeout dan retry terbatas; hasil AI **tidak** mengubah status CCTV otomatis tanpa konfirmasi manusia.
- [ ] Output di-escape sebelum ditampilkan (mencegah HTML/JS injection dari model).
- [ ] Ada fallback ketika model tidak tersedia (tampilkan UI tanpa AI, bukan error).
- [ ] Ada evaluasi sebelum rilis (lihat bagian "AI_EVALUATION_AND_BENCHMARKS" di dokumen ini).

### Jangan lakukan
- Menggunakan LLM untuk memutuskan status kamera (itu sudah ditangani ffprobe).
- Menyimpan API key di repo.

---

## MEMORY_AND_CONTEXT — Memory (belum ada fitur AI)

**Status**: tidak ada fitur AI · 2026-11-18

"Memory" dalam konteks GENTA berarti penyimpanan konteks agar jawaban AI (jika nanti ada) konsisten antar sesi. Saat ini **belum ada** layer memory apapun — state aplikasi hanya di database relasional.

### Yang sudah ada (bukan AI, tapi "memory" sistem)
- `settings` (key-value pengaturan aplikasi).
- `fcm_tokens`, `personal_access_tokens`, `sessions`, `cache` (state ringan).
- `laporans` + `laporan_hasil` = riwayat tugas pengawas (bisa dipakai sebagai konteks kalau nanti ada ringkasan AI).

### Rancangan jika AI ditambahkan
1. **Short-term memory**: percakapan terakhir user (disimpan di tabel baru, TTL 24 jam, mis. `ai_messages`).
2. **Long-term memory**: ringkasan profil dapur/pengawas (tabel `ai_memories` atau hasil agregasi query langsung, tanpa tabel baru).
3. **Context retrieval**: ambil ±10 laporan terakhir + status kamera + anomali terbuka sebagai konteks (query, bukan vector DB — cukup untuk skala ini).
4. **Privacy**: memory hanya untuk user yang bersangkutan; admin bisa lihat (audit), pengawas hanya lihat miliknya.

### Jangan lakukan
- Menaruh PII user lain di konteks prompt pengawas.
- Membuat vector database / embedding service tanpa kebutuhan nyata (over-engineering untuk ±400 dapur).
- Menyimpan isi RTSP/token di memory apa pun.

---

## AI_EVALUATION_AND_BENCHMARKS — Evaluasi (belum ada fitur AI)

**Status**: tidak ada fitur AI · 2026-11-18

Belum ada model/LLM yang dipakai, jadi belum ada benchmark. Jika fitur AI ditambahkan, gunakan rubrik berikut.

### Rubrik evaluasi minimal (sebelum rilis)
| Aspek | Ukur | Ambang |
|---|---|---|
| Akurasi domain | jumlah jawaban benar pada ±50 pertanyaan domain dapur | ≥ 90% |
| Tidak berhalusinasi | klaim tidak didukung data pada set uji | 0 kritis |
| Format output | sesuai schema (JSON) bila diparse | 99% valid |
| Bahasa | Indonesia formal, tidak mengganti istilah domain | manual review |
| Latency | p95 response | < 4 detik |
| Biaya | rata-rata token per request | catat, tanpa ambang |

### Cara mengukur
- Set uji di `tests/fixtures/ai/` (belum ada; buat saat fitur ada).
- Script evaluasi: jalankan N pertanyaan, bandingkan dengan jawaban referensi; simpan hasil di `storage/app/ai-eval/` (gitignored).
- Untuk keputusan operasional (mis. prioritas anomaly), **manusia tetap penentu**; AI hanya menyarankan.

### Benchmark yang TIDAK berlaku di sistem ini
- Tidak ada benchmark vision (kamera dianalisis NVR/manusia, bukan LLM di sisi kita).
- Tidak ada fine-tuning; bila nanti ada, catat dataset (sumber, izin, tanggal, ukuran).
