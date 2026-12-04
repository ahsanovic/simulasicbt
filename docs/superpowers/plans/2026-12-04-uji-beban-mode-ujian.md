# Uji Beban Mode Ujian Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membuktikan dengan angka bahwa produksi kuat menahan 851 peserta serentak (event 4: 214, event 5: 637) di ruang Livewire, dan menemukan titik macet sebelum ujian 2026-12-09.

**Architecture:** Alat uji beban sudah ada (`tools/loadtest/exam-load.mjs`, memakai protokol Livewire yang sama dengan browser, tanpa browser) beserta pembuat akun (`php artisan exam:loadtest-users`). Rencana ini menambal tiga celah (akun uji memakai hash yang sama dengan peserta asli, aturan berhenti otomatis + pengukur kejenuhan laptop + submit serentak, pemantau sisi server) lalu menjalankan uji bertahap di produksi dan menulis laporan.

**Tech Stack:** Laravel 13, PHPUnit, Node 18+ (laptop Windows), bash (server, lewat PuTTY).

**Spec:** `docs/superpowers/specs/2026-12-04-uji-beban-mode-ujian-design.md`

## Global Constraints

- Uji di produksi, malam hari, dengan akun `loadtest_`; event 4 dan 5 tidak disentuh.
- Ruang Livewire (`client_room=false`, terkonfirmasi). Alat tidak menguji `ClientExamRoom`.
- Aturan berhenti: error lebih dari 2% atau respons p95 lebih dari 3 detik.
- Kriteria lulus: p95 di bawah 3 detik, error di bawah 2%, koneksi MySQL di bawah 120 (`max_connections` 151, dipakai bersama), tidak ada antrean menumpuk, aplikasi lain tetap sehat.
- `center-db` dan `center-nginx` dipakai bersama pengadaan dan signer: pengelolanya diberi tahu sebelum uji.
- Pembekuan kode hari ke-4 (2026-12-08); tidak ada deploy saat ujian.
- Akun uji selalu dibersihkan dengan `exam:loadtest-users --cleanup`.

## Review Focus

- Laptop jenuh lebih dulu daripada server, sehingga angka menyesatkan: alat harus melaporkan keterlambatan event loop-nya sendiri (Task 2).
- Hash akun uji lebih berat daripada peserta asli (yang sudah `exam:prepare-logins`): login terukur terlalu lambat (Task 1).
- Submit serentak saat waktu habis tidak pernah diuji karena peserta uji selesai di waktu berbeda-beda (Task 2, `--barrier`).
- Uji lupa dibersihkan: akun dan jawaban `loadtest_` menumpuk dan masuk rekap (Task 4 langkah cleanup + pemeriksaan jumlah).
- Peserta asli ikut terhapus oleh cleanup: sudah dilindungi awalan `loadtest_` yang dicek di PHP; pemeriksaan jumlah akun asli sebelum dan sesudah (Task 4).

---

### Task 1: Akun uji memakai hash Mode Ujian

**Files:**
- Modify: `app/Console/Commands/ExamLoadTestUsersCommand.php` (`seed`)
- Test: `tests/Feature/Admin/ExamLoadTestUsersCommandTest.php`

**Interfaces:**
- Consumes: `App\Support\ModeUjianPassword::hash(string): string`, `::needsRehash(string): bool`.
- Produces: akun `loadtest_NNN` yang kata sandinya di-hash dengan `ModeUjianPassword::hash`, jadi biaya login sama dengan peserta asli setelah `exam:prepare-logins`.

- [ ] **Step 1: Tulis test gagal** `test_loadtest_passwords_use_the_mode_ujian_hash`: jalankan `exam:loadtest-users` untuk satu sesi, `--count=3`; assert `ModeUjianPassword::needsRehash($user->password)` bernilai `false` dan `Hash::check('loadtest123', $user->password)` bernilai `true` untuk ketiga akun.
- [ ] **Step 2: Jalankan** `php artisan test tests/Feature/Admin/ExamLoadTestUsersCommandTest.php`. Expected: test baru FAIL, test lama PASS.
- [ ] **Step 3: Ubah `seed`** supaya `$password = ModeUjianPassword::hash((string) $this->option('password'))` menggantikan `Hash::make`.
- [ ] **Step 4: Jalankan test file itu.** Expected: semua PASS.
- [ ] **Step 5: Commit** `fix: hash loadtest accounts at the Mode Ujian cost so login timings match real participants`.

---

### Task 2: Alat uji: aturan berhenti, pengukur laptop, submit serentak, ringkasan

**Files:**
- Modify: `tools/loadtest/exam-load.mjs`

**Interfaces:**
- Produces opsi CLI baru, semuanya opsional:
  - `--abort-error-pct=2`: hentikan semua peserta bila persentase gagal dari seluruh aksi lebih dari nilai ini (dihitung tiap 10 detik, minimal 200 aksi sudah tercatat).
  - `--abort-p95-ms=3000`: hentikan bila p95 aksi `simpan & lanjutkan` dan `kirim PIN (mulai ujian)` lebih dari nilai ini pada jendela 30 detik terakhir.
  - `--barrier`: setelah menjawab semua soal, peserta menunggu sampai semua peserta yang masih hidup selesai menjawab, lalu semuanya memanggil `submitExam` bersamaan (butuh `--submit`).
  - `--out=<file.json>`: tulis ringkasan akhir (tiap aksi: n, ok, gagal, p50, p95, p99, max; error teratas; keterlambatan event loop; alasan berhenti) ke file.
- Produces baris laporan `laptop (event loop lag)` dengan p95 dan max dalam ms, diukur dengan `setInterval` 100 ms yang mencatat selisih dari jadwal.
- Perilaku bawaan tanpa opsi baru tidak berubah.

- [ ] **Step 1: Tambahkan pengukur event loop lag** ke `report()`; peringatan di laporan bila p95 lag lebih dari 200 ms: "laptop jenuh, hasil tidak valid".
- [ ] **Step 2: Tambahkan pemeriksa aturan berhenti** (interval 10 detik). Saat terpicu: set flag `aborted`, semua peserta keluar di titik jeda berikutnya, `report(true)` memuat alasan, proses keluar dengan kode 2.
- [ ] **Step 3: Tambahkan `--barrier`.** Implementasi dengan satu `Promise` bersama dan penghitung peserta yang masih berjalan; peserta yang gagal ikut dihitung selesai agar barrier tidak menggantung.
- [ ] **Step 4: Tambahkan `--out`.**
- [ ] **Step 5: Verifikasi sintaks dan perilaku.** Jalankan `node --check tools/loadtest/exam-load.mjs`. Lalu jalankan terhadap aplikasi lokal (`php artisan serve` dengan akun dari `exam:loadtest-users`, 20 akun) dengan `--abort-p95-ms=1 --out=hasil.json`. Expected: berhenti dengan kode 2, `hasil.json` berisi alasan berhenti dan baris lag laptop. Jalankan sekali lagi tanpa opsi abort dengan `--submit --barrier`. Expected: semua peserta selesai dan `selesai ujian` tercatat 20 kali.
- [ ] **Step 6: Commit** `feat: add abort rules, laptop-lag meter, submit barrier and JSON summary to the exam load test`.

---

### Task 3: Pemantau sisi server

**Files:**
- Create: `tools/loadtest/monitor.sh`

**Interfaces:**
- Produces: skrip bash yang dijalankan di server lewat PuTTY: `bash tools/loadtest/monitor.sh [interval_detik=10] > monitor.csv`. Satu baris CSV per sampel dengan kolom: `waktu, load1, cpu_app_pct, mem_app_mb, cpu_queue_pct, redis_used_mb, redis_clients, mysql_threads_connected, mysql_threads_running, fpm_proses_aktif, antrean_queue_default`.
- Sumber data (nama kontainer dari catatan produksi): `docker stats --no-stream simulasicbt-app simulasicbt-queue`, `docker exec simulasicbt-redis redis-cli info` serta `llen queues:default`, MySQL `SHOW GLOBAL STATUS LIKE 'Threads_%'` lewat `docker exec simulasicbt-app php artisan tinker --execute` atau klien mysql yang tersedia (pilih yang jalan; kata sandi tidak ditulis di skrip, dibaca dari `.env` kontainer), FPM dari hitungan proses `php-fpm: pool` di kontainer app.

- [ ] **Step 1: Tulis skrip.** Setiap sumber yang gagal dibaca menghasilkan kolom kosong, bukan menghentikan skrip.
- [ ] **Step 2: Verifikasi** `bash -n tools/loadtest/monitor.sh`; di server, jalankan 3 sampel (`timeout 35 bash tools/loadtest/monitor.sh 10`). Expected: 3 baris data, tidak ada kolom `tidak terbaca` kecuali yang memang tidak tersedia, dan skrip tidak menulis kata sandi ke berkas.
- [ ] **Step 3: Commit** `feat: add a server-side monitor script for exam load tests`.

---

### Task 4: Panduan jalannya uji (runbook)

**Files:**
- Create: `docs/uji-beban-mode-ujian.md`

**Interfaces:**
- Produces: satu panduan berisi perintah siap salin (PuTTY dan PowerShell laptop) untuk urutan berikut. Setiap perintah dalam blok kode sendiri.

- [ ] **Step 1: Tulis panduan dengan urutan ini:**
  1. **Persiapan laptop:** Node 18+ (`node -v`), kabel LAN bila ada, tutup aplikasi berat, nonaktifkan mode tidur.
  2. **Pemberitahuan** ke pengelola pengadaan dan signer (jam uji, lama, cara menghubungi bila ada gangguan).
  3. **Catat kondisi awal:** jumlah akun nyata sebelum uji (`User::where('role','peserta')->where('username','not like','loadtest%')->count()`), hasil `exam:preflight`, ruang disk.
  4. **Buat event uji** lewat admin (soal, jadwal, sesi terbuka, PIN) dengan ujian dan jumlah soal sama seperti event asli; catat ID sesinya.
  5. **Akun uji:** `exam:loadtest-users <sesi> --count=851`.
  6. **Pemanasan:** `exam:warm`, lalu `exam:preflight`.
  7. **Mulai pemantau** di server (Task 3).
  8. **Tahap 1, uji kecil:** `--users=50 --questions=5 --ramp=20`. Lulus bila tidak ada error; ini hanya memastikan semua jalan.
  9. **Tahap 2, uji penuh:** `--users=851 --questions=40 --think=10-25 --ramp=60 --abort-error-pct=2 --abort-p95-ms=3000 --out=tahap2.json` (kira-kira tiga kali lebih rapat daripada kecepatan ujian asli, sengaja lebih berat).
  10. **Tahap 3, submit serentak:** `--users=851 --questions=10 --think=5-10 --ramp=30 --submit --barrier --out=tahap3.json`.
  11. **Bersihkan:** `exam:loadtest-users --cleanup`; hapus event uji; cocokkan jumlah akun nyata dengan langkah 3 (harus sama).
  12. **Hentikan pemantau**, simpan `monitor.csv` dan `tahap*.json`.
  13. **Bila ada aturan berhenti terpicu:** jangan ulangi sebelum penyebab ditemukan; kirim hasil untuk dianalisis.
- [ ] **Step 2: Verifikasi** semua perintah di panduan dijalankan pada lingkungan lokal (kecuali yang khusus server) dan menghasilkan keluaran yang dijelaskan; nama kontainer dan path cocok dengan catatan produksi.
- [ ] **Step 3: Commit** `docs: add the Mode Ujian load test runbook`.

---

### Task 5: Pelaksanaan dan laporan (bersama pengguna)

**Files:**
- Create: `docs/superpowers/reports/2026-12-0X-hasil-uji-beban.md` (X = tanggal uji)

**Interfaces:**
- Consumes: `tahap2.json`, `tahap3.json`, `monitor.csv`, hasil `exam:preflight` sebelum dan sesudah, log slow request dari halaman Kesehatan Sistem.
- Produces: laporan satu halaman: tabel hasil per aksi, grafik atau ringkasan sumber daya server, daftar titik macet berurutan menurut dampak, verdict lulus atau tidak terhadap kriteria Global Constraints, dan daftar perbaikan yang disarankan (dengan perkiraan usaha).

- [ ] **Step 1: Jalankan tahap 1 sampai 3** mengikuti panduan Task 4 (pengguna menjalankan perintah; hasil dikirim ke sini).
- [ ] **Step 2: Analisis** hasil terhadap kriteria lulus; bila gagal, tentukan penyebab dari `monitor.csv` (FPM penuh, koneksi MySQL, Redis, antrean, atau laptop).
- [ ] **Step 3: Tulis laporan** dengan isi di atas.
- [ ] **Step 4: Usulkan perbaikan** (bila ada) sebagai rencana terpisah, dikerjakan hari ke-3 saja bila kecil dan teruji.
- [ ] **Step 5: Ulangi tahap 2** setelah perbaikan; simpan angka sebelum dan sesudah.
- [ ] **Step 6: Commit laporan** `docs: add the Mode Ujian load test report`.

---

## Jadwal

| Hari | Tanggal | Kerja |
|------|---------|-------|
| 1 | 12-04 | Task 1-4 (kode dan panduan), deploy kecil Task 1 ke server |
| 2 | 12-05 | Malam: tahap 1-3 di produksi (Task 5) |
| 3 | 12-06 | Perbaikan hasil temuan, ulang tahap 2 |
| 4 | 12-07 | Pembekuan kode 12-08; cleanup dan pemeriksaan akhir (`exam:prepare-logins` event 4 dan 5, `exam:warm`, `exam:preflight`) |
| 5 | 12-08 | Cadangan waktu, tanpa deploy |
| H | 12-09 | Ujian: tim jaga, Kesehatan Sistem dipantau |

## Self-Review

- Cakupan spec: event uji terpisah (Task 4), empat fase login/mulai/mengerjakan/submit (Task 4 tahap 2-3, `--barrier`), metrik server (Task 3), aturan berhenti (Task 2), jadwal malam dan pemberitahuan (Task 4 langkah 2), laporan (Task 5), pengukuran laptop (Task 2).
- Koreksi terhadap spec: spec menyerahkan pembuatan alat penghasil beban ke pembangun, padahal alatnya sudah ada; rencana ini memakainya dan hanya menambal.
- Konsistensi: nama opsi (`--abort-error-pct`, `--abort-p95-ms`, `--barrier`, `--out`) sama di Task 2 dan Task 4; `ModeUjianPassword::hash` sama di Task 1.
- Proporsi: tidak ada isi fungsi; hanya tanda tangan, opsi, dan perintah.
