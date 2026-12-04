# Pembagian Soal Lebih Adil Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Soal SKD yang didapat peserta merata per sub-materi/kesulitan, tidak mengulang soal yang pernah dikerjakan, dan (opsional) sama untuk semua peserta satu event.

**Architecture:** Pool cache `QuestionPool` menyimpan peta `question_id => group_key` (bukan hanya daftar ID). Sampler baru mengalokasikan kuota per grup secara proporsional (largest remainder), lalu mendahulukan soal yang belum pernah dilihat user. Semua tetap dicek ulang ke database seperti sekarang.

**Tech Stack:** Laravel 13, Livewire 4, MySQL, cache `Cache::flexible`, PHPUnit/Pest (ikuti gaya `tests/Feature/DrillEditionTest.php`).

**Spec:** Audit pengacakan soal di percakapan ini (kelemahan 1 sampai 3 plus bias Mixed drill). Tidak ada dokumen spec terpisah.

## Global Constraints

- Jumlah soal tetap `ExamQuestionGeneratorService::COUNTS_BY_SUBJECT`: TWK 30, TIU 35, TKP 45 (total 110).
- Urutan blok tetap TWK, TIU, TKP; di dalam blok urutan acak.
- Soal peserta yang sudah mulai tidak berubah (snapshot `ExamAnswer` saat `startAttempt`).
- Tidak ada `ORDER BY RAND()` baru di jalur pool; fallback database lama tetap ada.
- Pool tetap boleh mati (`config('exam.question_pool') === false`): perilaku fallback harus tetap benar.
- Ujian tidak boleh gagal start hanya karena bank kecil: kalau soal belum-dilihat kurang, isi dengan soal yang pernah dilihat.

## Review Focus

- Bank per mapel tepat sama dengan kebutuhan (30/35/45): semua peserta dapat set yang sama, tidak error.
- Grup sub-materi sangat kecil (1 soal) atau soal tanpa `material_id`: tidak hilang, tidak membuat total kurang dari kebutuhan.
- Peserta baru tanpa riwayat: perilaku sama dengan sekarang, tanpa query tambahan yang mahal.
- Peserta dengan riwayat lebih besar dari bank: jatuh ke soal lama, tidak error.
- Cache lama (bentuk list ID) masih ada saat deploy: tidak boleh dibaca sebagai peta grup.

## Gerbang Keputusan (sebelum Task 1)

Jalankan dua query data produksi dari percakapan (bank per mapel/edisi/kesulitan dan per sub-materi). Putuskan:
1. Kunci grup SKD: `material_id` saja, atau `material_id|difficulty`. Default plan ini: `material_id|difficulty`.
2. Apakah sub-materi TKP berarti sub-aspek. Kalau tidak, grup TKP cukup `difficulty`.
3. Perlu Task 5 (set sama satu event) atau tidak.

---

### Task 1: Sampler berimbang di QuestionPool

**Files:**
- Modify: `app/Support/QuestionPool.php`
- Test: `tests/Unit/QuestionPoolBalancedTest.php`

**Interfaces:**
- Produces: `QuestionPool::map(string $type, string $scope, Closure $load): ?array` mengembalikan `array<int,string>` (question_id => group_key) atau null bila pool mati; cache key diberi akhiran `:map` agar tidak bentrok dengan `ids()`.
- Produces: `QuestionPool::sampleBalanced(array $groups, int $count, array $avoid = []): array` dengan `$groups` `array<int,string>`, `$avoid` `list<int>`, mengembalikan `list<int>` acak urutannya.

- [ ] **Step 1: Tulis test gagal** di `QuestionPoolBalancedTest`:
  - `test_quota_is_proportional_to_group_size`: grup A 60 soal, B 30, C 10, count 30 dipanggil 200 kali; rata-rata jumlah per grup A≈18, B≈9, C≈3 (toleransi ±1) dan setiap hasil tepat 30 ID unik.
  - `test_small_group_never_overfilled`: grup D 1 soal, count 30 dari bank 100; D muncul paling banyak 1 kali.
  - `test_avoid_ids_are_used_last`: bank 60, `$avoid` berisi 20 ID, count 30; hasil tidak memuat satu pun avoid.
  - `test_falls_back_to_avoided_when_unseen_not_enough`: bank 40, avoid 20, count 30; hasil 30 ID unik, memuat 10 avoid.
  - `test_count_equal_to_bank_returns_everything_shuffled`.
- [ ] **Step 2: Jalankan** `php artisan test tests/Unit/QuestionPoolBalancedTest.php`. Expected: FAIL (method belum ada).
- [ ] **Step 3: Implement `map()` dan `sampleBalanced()`.** Alokasi kuota = largest remainder atas ukuran grup di seluruh bank (bukan hanya kandidat bukan-avoid). Di dalam grup pilih ID acak, bukan-avoid dulu. Slot yang tak bisa diisi grup (kecil atau kehabisan unseen) diisi dari sisa bank, bukan-avoid dulu. Hasil di-`shuffle`.
- [ ] **Step 4: Jalankan test.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: add proportional question sampler with seen-avoidance to QuestionPool`.

---

### Task 2: Riwayat soal yang sudah dilihat

**Files:**
- Create: `app/Services/SeenQuestionService.php`
- Test: `tests/Feature/SeenQuestionServiceTest.php`

**Interfaces:**
- Produces: `SeenQuestionService::questionIds(int $userId): array` mengembalikan `list<int>` question_id dari `ExamAnswer` milik attempt `attempt_type = full` dengan status Submitted atau Expired milik user itu. Memakai indeks `exam_attempts(user_id, attempt_type, status)` yang sudah ada.

- [ ] **Step 1: Tulis test gagal:** `test_returns_questions_from_finished_full_attempts_only` (attempt in-progress, remedial, dan milik user lain tidak ikut), `test_returns_empty_for_new_user`.
- [ ] **Step 2: Jalankan** `php artisan test tests/Feature/SeenQuestionServiceTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** satu query `ExamAnswer::query()->whereHas('attempt', ...)->distinct()->pluck('question_id')`. Tanpa cache.
- [ ] **Step 4: Jalankan test.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: add SeenQuestionService for per-user question history`.

---

### Task 3: Pakai sampler berimbang di generator SKD

**Files:**
- Modify: `app/Services/ExamQuestionGeneratorService.php` (`generate`, `pickFromPool`, `pickFromDatabase`)
- Modify: `app/Services/ExamService.php:76` dan `:177` (teruskan riwayat)
- Test: `tests/Feature/ExamDistributionTest.php`

**Interfaces:**
- Consumes: `QuestionPool::map`, `QuestionPool::sampleBalanced` (Task 1), `SeenQuestionService::questionIds` (Task 2).
- Produces: `generate(string $difficulty = 'all', int|array|null $editions = null, array $avoidIds = []): Collection` (parameter ketiga baru, default kosong, jadi semua pemanggil lama tetap jalan).

- [ ] **Step 1: Tulis test gagal** di `ExamDistributionTest`:
  - `test_participants_get_every_material_proportionally`: bank TWK 3 sub-materi (60/30/10), 100 undian `generate()`; tiap hasil memuat 30 soal TWK dan jumlah per sub-materi ada di rentang ±1 dari 18/9/3.
  - `test_second_attempt_has_no_repeat_when_bank_is_twice_the_need`: bank 2×kebutuhan tiap mapel; undian kedua dengan `$avoidIds` hasil pertama tidak mengulang satu soal pun.
  - `test_still_starts_when_bank_exactly_matches_need`: bank tepat 30/35/45 dengan avoid penuh, hasil tetap 110 soal.
  - `test_database_fallback_also_balanced_and_respects_avoid`: matikan `exam.question_pool`, hasil tetap berimbang dan mengutamakan non-avoid.
  - `test_old_list_shaped_cache_is_ignored`: isi cache kunci lama berbentuk list, hasil tetap benar.
- [ ] **Step 2: Jalankan** `php artisan test tests/Feature/ExamDistributionTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.** Loader pool memakai `pluck(DB::raw("concat(material_id,'|',difficulty)"), 'id')` (atau grup hasil Gerbang Keputusan; `material_id` null jadi `0`). Jalur database memuat peta yang sama lalu memanggil `sampleBalanced` (tanpa `inRandomOrder`). Validasi ulang ke database tetap ada. Kunci scope pool diberi prefiks `v2:` agar cache lama tidak terbaca.
- [ ] **Step 4: Sambungkan `ExamService`.** `startAttempt` dan `resetAttempt` memanggil `generate($difficulty, $editions, app(SeenQuestionService::class)->questionIds($userId))`. Di `resetAttempt` userId = `$attempt->user_id`.
- [ ] **Step 5: Jalankan** `php artisan test tests/Feature/ExamDistributionTest.php tests/Feature/DrillEditionTest.php`, lalu seluruh suite. Expected: PASS. Kegagalan lama yang sudah dikenal (modal testimonial, filter Question/Import) harus identik dengan sebelum perubahan.
- [ ] **Step 6: Commit** `feat: balanced per-material SKD question draw that avoids already-seen questions`.

---

### Task 4: Perbaiki bias Drill Mixed dan SKB

**Files:**
- Modify: `app/Services/DrillQuestionGeneratorService.php` (`selectMixedQuestions`)
- Modify: `app/Services/SkbExamService.php` (`pickQuestionsFromPool`, `startAttempt`)
- Test: `tests/Feature/DrillMixedTest.php`, `tests/Feature/SkbAvoidSeenTest.php`

**Interfaces:**
- Consumes: `QuestionPool::sampleBalanced` dengan grup tunggal `'all'` (tabel `skb_questions` tidak punya `material_id`), `SeenQuestionService` hanya untuk SKD, jadi SKB perlu query riwayat sendiri dari `SkbExamAnswer` (`skb_exam_attempts.user_id`); tambahkan method `questionIds` khusus SKB di `SkbExamService`, jangan mengubah signature publik lain.

- [ ] **Step 1: Tulis test gagal:** `test_mixed_drill_weak_picks_are_random_not_first_n` (seed 20 soal salah, `weakCount` 7; 50 undian harus menyentuh lebih dari 7 ID berbeda), `test_skb_second_attempt_prefers_unseen_questions`.
- [ ] **Step 2: Jalankan keduanya.** Expected: FAIL.
- [ ] **Step 3: Drill:** di `selectMixedQuestions` panggil `shuffle($weakIds)` sebelum `array_slice`, lalu hapus slice awal.
- [ ] **Step 4: SKB:** ambil ID yang sudah dikerjakan user pada jabatan itu, kirim sebagai `$avoid` ke `sampleBalanced`; jalur database ikut urutan yang sama.
- [ ] **Step 5: Jalankan test.** Expected: PASS.
- [ ] **Step 6: Commit** `fix: unbiased weak pick in mixed drill and seen-avoidance for SKB`.

---

### Task 5 (opsional, tunggu keputusan): Set soal sama untuk satu event

**Files:**
- Modify: `app/Services/ExamService.php`, `app/Livewire/Admin/Exams/Index.php`, `resources/views/livewire/admin/exams/index/form-modal.blade.php`
- Create: migrasi tabel `event_question_sets` (event_id, event_session_id nullable, question_ids json)
- Test: `tests/Feature/EventFixedSetTest.php`

**Interfaces:**
- Produces: setelan paket `settings['fixed_set'] = true`. Bila aktif dan `$eventId` ada, `startAttempt` mengambil set tersimpan (dibuat sekali lewat `generate()` saat peserta pertama mulai, dengan penguncian transaksi) dan hanya mengacak urutan di dalam blok per peserta.

- [ ] **Step 1: Tulis test gagal:** `test_all_participants_of_event_get_same_questions_in_different_order`, `test_editing_editions_after_set_created_does_not_change_set`, `test_two_simultaneous_starts_create_one_set`.
- [ ] **Step 2: Jalankan.** Expected: FAIL.
- [ ] **Step 3: Implement** migrasi, pembuatan set di dalam `DB::transaction` dengan `lockForUpdate`, checkbox "Set soal sama untuk semua peserta" di form paket, dan catatan di UI bahwa set dikunci setelah peserta pertama mulai.
- [ ] **Step 4: Jalankan test.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: optional fixed question set per event`.

---

## Di luar cakupan (sengaja)

- Mengacak urutan opsi A sampai E per peserta: pembahasan yang menyebut huruf opsi dan fitur 50:50 bisa rusak. Putuskan terpisah.
- Menyimpan "terakhir dilihat" untuk mengurutkan soal lama: tidak perlu selama bank cukup besar.

## Self-Review

- Cakupan: kelemahan 1 (Task 1, 3), 2 (Task 2, 3, 4 untuk SKB), 3 (Task 5), bias Mixed (Task 4). Opsi tidak diacak sengaja ditunda.
- Konsistensi tanda tangan: `sampleBalanced(array $groups, int $count, array $avoid = [])` dipakai identik di Task 1, 3, 4. `generate(..., array $avoidIds = [])` dipakai Task 3 dan ExamService.
- Proporsi: plan lebih pendek dari kode yang digambarkan, tanpa isi fungsi.
