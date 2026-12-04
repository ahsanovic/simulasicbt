# Uji Beban Mode Ujian (produksi) — Rancangan

Tanggal: 2026-12-04. Ujian resmi: 2026-12-09 (5 hari lagi).

## Maksud

Event 4 (214 peserta) dan event 5 (637 peserta) berjalan serentak, total sekitar 851 peserta, hampir dua kali ujian Oktober (420, lancar). Ujian menentukan nasib peserta. Sebelum hari-H, buktikan dengan angka bahwa server kuat menahan 851 peserta, dan temukan titik macet selagi masih ada waktu memperbaikinya.

## Tujuan

- Mengukur perilaku server produksi pada 851 peserta serentak: login, mulai ujian, mengerjakan, submit.
- Menemukan titik macet (PHP-FPM, MySQL, Redis, antrean, hash password) sebelum hari ujian.
- Menghasilkan satu laporan pendek: angka, titik macet, saran perbaikan.

## Bukan tujuan / anti-tujuan

- Tidak mengubah kode aplikasi di dalam rancangan ini. Perbaikan, kalau perlu, dibahas terpisah setelah ada hasil.
- Tidak menyentuh event 4 dan 5 maupun data peserta asli.
- Tidak boleh membuat aplikasi lain di server bersama (pengadaan, signer) terganggu. Uji yang menjatuhkan mereka dianggap gagal.
- Tidak menguji ruang ujian browser (`EXAM_CLIENT_ROOM`). Ujian akan memakai ruang Livewire (`client_room=false` di produksi, terkonfirmasi lewat `config:show exam`).

## Kendala

- Produksi: `/var/www/docker-apps/simulasi-cbt`, kontainer `simulasicbt-app`; `center-db` (MySQL 8.0, max_connections 151) dan `center-nginx` dipakai bersama aplikasi lain.
- FPM static 48 child, OPcache 256MB, Redis 512mb noeviction, queue `redis`.
- Penghasil beban dijalankan dari laptop pengguna (keputusan pengguna). Batas laptop (CPU, bandwidth) harus ikut diukur supaya hasilnya tidak menipu.
- Dilarang deploy saat ujian; jendela uji dan perbaikan harus selesai sebelum pembekuan kode hari ke-4.

## Pendekatan yang dipertimbangkan

- A. Skrip HTTP untuk jalur JSON saja: tidak cocok, ruang Livewire menyimpan jawaban lewat Livewire.
- B. Uji di staging: tidak dipilih, spesifikasinya belum tentu sama.
- C. Uji di produksi pada malam hari dengan akun `loadtest_`, dibersihkan sesudahnya: **dipilih pengguna**, karena hanya ini yang mengukur batas server sebenarnya.

## Keputusan pengguna

- Uji dijalankan di produksi (C).
- Penghasil beban dijalankan dari laptop pengguna.
- Event 4 dan 5 berjalan serentak.

## Pilihan saya (silakan dikoreksi)

- Event dan sesi uji terpisah; akun `loadtest_` lewat `exam:loadtest-users <session> --count=851`; dibersihkan dengan `--cleanup`.
- Empat fase: login serentak, mulai ujian serentak dengan PIN, mengerjakan (jawaban tiap 20-60 detik selama sekitar 20 menit), submit serentak.
- Aturan berhenti otomatis: error lebih dari 2% atau respons p95 lebih dari 3 detik.
- Jadwal malam hari; pengelola aplikasi lain diberi tahu.
- Pemantauan server (CPU/RAM kontainer, koneksi MySQL, memori Redis, antrean, log slow request di Kesehatan Sistem) dikumpulkan dari server pada saat uji, bukan hanya dari laptop.
- Kriteria lulus: p95 di bawah 3 detik, error di bawah 2%, koneksi MySQL di bawah 120, tidak ada antrean menumpuk, aplikasi lain tetap sehat.
- Sebelum hari-H jalankan juga `exam:prepare-logins` untuk event 4 dan 5, `exam:warm`, dan `exam:preflight`.

## Diserahkan ke pembangun

- Pilihan alat penghasil beban (k6 atau setara) yang jalan baik di laptop Windows; cara meniru alur login, PIN, dan pembaruan Livewire (snapshot, CSRF).
- Cara memastikan laptop sendiri bukan penyempit (pantau CPU dan bandwidth laptop; kalau perlu bagi beban jadi dua gelombang).
- Format laporan.
