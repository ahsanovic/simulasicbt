# Panduan Uji Beban Mode Ujian (produksi)

Tujuan: membuktikan bahwa server kuat menahan sekitar 851 peserta serentak (event 4: 214 + event 5: 637) di ruang Livewire sebelum ujian 2026-12-09.
Rancangan: `docs/superpowers/specs/2026-12-04-uji-beban-mode-ujian-design.md`.
Rencana: `docs/superpowers/plans/2026-12-04-uji-beban-mode-ujian.md`.

Ganti nilai berikut sebelum menyalin perintah:

| Penanda | Isi |
|---------|-----|
| `<DOMAIN>` | alamat aplikasi, lengkap dengan path dasar bila ada, tanpa garis miring di akhir (contoh `https://cbt.contoh.id`) |
| `<SESI_ID>` | ID sesi event uji (lihat langkah 4) |
| `<PIN>` | PIN SKD sesi event uji |

Server: `/var/www/docker-apps/simulasi-cbt/src`. Kontainer: `simulasicbt-app`, `simulasicbt-queue`, `simulasicbt-redis`.

## Aturan keselamatan

- Uji malam hari, di luar jam aplikasi lain. `center-db` dan `center-nginx` dipakai bersama pengadaan dan signer: beri tahu pengelolanya jam mulai, lama (sekitar 1,5 jam), dan cara menghubungi kamu.
- Alat berhenti sendiri bila error lebih dari 2% atau respons p95 lebih dari 3 detik (kode keluar 2). Jangan diulang sebelum penyebabnya ketemu; kirim hasilnya untuk dianalisis.
- Event 4 dan 5 tidak disentuh. Semua akun uji berawalan `loadtest_` dan hanya itu yang dihapus oleh `--cleanup`.
- Tidak ada deploy saat uji berjalan.
- Bila laporan alat memuat `LAPTOP JENUH` (event loop lag p95 di atas 200 ms), hasil tidak valid: bagi beban jadi dua gelombang (lihat tahap 2).

## 1. Persiapan laptop (PowerShell)

Versi Node harus 18 atau lebih.

```powershell
node -v
```

Gunakan kabel LAN bila ada, tutup aplikasi berat (browser dengan banyak tab, video), dan matikan mode tidur. Masuk ke folder repo:

```powershell
cd H:\simulasicbt\.claude\worktrees\graphify-ca-617f6e
```

## 2. Catat kondisi awal (PuTTY)

Jumlah akun peserta asli (catat angkanya; harus sama persis di langkah 11):

```bash
docker exec simulasicbt-app php artisan tinker --execute="echo App\Models\User::where('role','peserta')->where('username','not like','loadtest%')->count();"
```

Kesiapan sistem:

```bash
docker exec simulasicbt-app php artisan exam:preflight
```

Ruang disk:

```bash
df -h /
```

## 3. Pastikan kode terbaru ada di server

Akun uji memakai hash yang sama dengan peserta asli hanya bila perubahan `ExamLoadTestUsersCommand` sudah di-deploy. Tanpa itu login terukur lebih lambat daripada ujian sungguhan (hasil lebih pesimis, bukan salah).

```bash
cd /var/www/docker-apps/simulasi-cbt/src && git pull origin main
```
```bash
docker compose -f /var/www/docker-apps/simulasi-cbt/docker-compose.yml restart app queue
```

Bila situs 502 setelah restart, restart juga `center-nginx` (efek ke aplikasi lain: pemadaman singkat).

## 4. Buat event uji (admin web)

Di admin, buat event baru bernama "UJI BEBAN" dengan ujian dan jumlah soal sama seperti event asli, satu sesi berstatus aktif, dan PIN SKD. Catat ID sesi (`<SESI_ID>`) dan PIN (`<PIN>`). Jangan memakai event 4 atau 5.

## 5. Buat akun uji (PuTTY)

```bash
docker exec simulasicbt-app php artisan exam:loadtest-users <SESI_ID> --count=851
```

Hasil: akun `loadtest_001` sampai `loadtest_851`, kata sandi `loadtest123`.

## 6. Pemanasan

```bash
docker exec simulasicbt-app php artisan exam:warm
```
```bash
docker exec simulasicbt-app php artisan exam:preflight
```

## 7. Mulai pemantau server (jendela PuTTY kedua)

Buka satu jendela PuTTY lagi dan jalankan:

```bash
cd /var/www/docker-apps/simulasi-cbt/src && bash tools/loadtest/monitor.sh 10 > ~/monitor.csv
```

Lihat isi sebentar dari jendela pertama untuk memastikan kolom terisi (kolom kosong berarti sumbernya tidak terbaca di server; catat yang mana):

```bash
tail -3 ~/monitor.csv
```

Hentikan dengan `Ctrl+C` setelah tahap 3 selesai.

## 8. Tahap 1: uji kecil (laptop, PowerShell)

Hanya memastikan semua jalur hidup. Lulus bila tidak ada error.

```powershell
node tools\loadtest\exam-load.mjs --base=<DOMAIN> --pin=<PIN> --users=50 --questions=5 --ramp=20 --out=tahap1.json
```

Setelah tahap ini, reset akun supaya tahap berikutnya mulai dari ujian baru (PuTTY):

```bash
docker exec simulasicbt-app php artisan exam:loadtest-users --cleanup
```
```bash
docker exec simulasicbt-app php artisan exam:loadtest-users <SESI_ID> --count=851
```

## 9. Tahap 2: uji penuh (laptop)

Sekitar tiga kali lebih rapat daripada kecepatan ujian asli (sengaja lebih berat). Berjalan sekitar 15 menit.

```powershell
node tools\loadtest\exam-load.mjs --base=<DOMAIN> --pin=<PIN> --users=851 --questions=40 --think=10-25 --ramp=60 --abort-error-pct=2 --abort-p95-ms=3000 --out=tahap2.json
```

Bila laporan memuat `LAPTOP JENUH`, ulangi dalam dua gelombang. Akun gelombang pertama 1 sampai 425, gelombang kedua mulai dari 426, dijalankan dari dua jendela PowerShell bersamaan:

```powershell
node tools\loadtest\exam-load.mjs --base=<DOMAIN> --pin=<PIN> --users=425 --start=1 --questions=40 --think=10-25 --ramp=60 --abort-error-pct=2 --abort-p95-ms=3000 --out=tahap2a.json
```
```powershell
node tools\loadtest\exam-load.mjs --base=<DOMAIN> --pin=<PIN> --users=426 --start=426 --questions=40 --think=10-25 --ramp=60 --abort-error-pct=2 --abort-p95-ms=3000 --out=tahap2b.json
```

Kegagalan di salah satu tahap tidak berarti server rusak; kirim angkanya untuk dianalisis. Reset akun seperti di akhir tahap 1 sebelum tahap 3.

## 10. Tahap 3: submit serentak (laptop)

Meniru saat waktu habis: semua peserta menjawab lalu menekan Selesai pada saat yang sama.

```powershell
node tools\loadtest\exam-load.mjs --base=<DOMAIN> --pin=<PIN> --users=851 --questions=10 --think=5-10 --ramp=30 --submit --barrier --abort-error-pct=2 --abort-p95-ms=3000 --out=tahap3.json
```

Aksi `selesai ujian` pada laporan adalah angka yang dicari: p95-nya harus di bawah 3 detik.

## 11. Bersihkan dan cocokkan

```bash
docker exec simulasicbt-app php artisan exam:loadtest-users --cleanup
```

Jumlah akun peserta asli harus sama dengan angka di langkah 2:

```bash
docker exec simulasicbt-app php artisan tinker --execute="echo App\Models\User::where('role','peserta')->where('username','not like','loadtest%')->count();"
```

Hapus event "UJI BEBAN" dari admin. Hentikan pemantau (`Ctrl+C` di jendela PuTTY kedua). Jalankan sekali lagi:

```bash
docker exec simulasicbt-app php artisan exam:preflight
```

## 12. Kirim hasil

Kirim: `tahap2.json` (atau `tahap2a/b.json`), `tahap3.json`, `~/monitor.csv`, dan keluaran `exam:preflight` sebelum dan sesudah. Dari server, ambil CSV lewat `cat ~/monitor.csv` lalu tempel, atau unduh dengan WinSCP.

## Cara membaca hasil

| Yang dilihat | Sehat | Tanda bahaya |
|--------------|-------|--------------|
| p95 `simpan & lanjutkan` | di bawah 3 detik | di atas 3 detik |
| p95 `kirim PIN (mulai ujian)` | di bawah 3 detik | menumpuk saat ramp |
| p95 `selesai ujian` (tahap 3) | di bawah 3 detik | di atas 3 detik |
| error total | di bawah 2% | lebih dari 2% |
| `mysql_threads_connected` | di bawah 120 (batas 151, dipakai bersama) | mendekati 151 |
| `fpm_running` dibanding `fpm_total` (48) | jauh di bawah 48 | terus mendekati 48 |
| `queue_len` | kecil, tidak naik terus | naik terus sepanjang uji |
| `redis_used_mb` | jauh di bawah 512 | mendekati 512 (noeviction) |
| `laptop (event loop lag)` p95 | di bawah 200 ms | di atas 200 ms: hasil tidak valid |
