# Urutan TIU per Sub-materi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Soal TIU (35 soal) muncul berurutan menurut 10 sub-materi yang ditetapkan, dengan setiap sub-materi ikut terwakili, dan soal di dalam tiap sub-materi dipilih acak dari bank.

**Architecture:** Pemilihan tetap lewat `QuestionPool::sampleBalanced` (kuota proporsional per sub-materi, soal lama dipakai terakhir) dengan tambahan jaminan minimal 1 soal per sub-materi. Setelah soal terpilih, blok TIU diurutkan ulang menurut daftar slug tetap; di dalam satu sub-materi urutannya acak. TWK dan TKP tidak berubah.

**Tech Stack:** Laravel 13, PHPUnit (gaya `tests/Feature/ExamDistributionTest.php`).

**Spec:** Permintaan di percakapan ini. Urutan slug TIU:
1. `analogi-verbal`, 2. `silogisme`, 3. `analitis` (Kemampuan Verbal)
4. `berhitung`, 5. `deret-angka`, 6. `perbandingan-kuantitatif`, 7. `soal-cerita` (Kemampuan Numerik)
8. `analogi-figural`, 9. `ketidaksamaan`, 10. `serial` (Kemampuan Figural)

## Global Constraints

- TIU tetap 35 soal; blok tetap berada di antara TWK (30) dan TKP (45).
- Slug sudah ada di `database/seeders/SubjectSeeder.php`; tidak ada migrasi dan tidak ada slug baru.
- Soal peserta yang sudah mulai tidak berubah (snapshot `ExamAnswer`).
- Pemilihan soal di dalam tiap sub-materi tetap acak.
- Fallback database (`exam.question_pool=false`) harus menghasilkan urutan yang sama dengan jalur pool.
- Bank pas-pasan (35 soal) tetap bisa mulai.

## Review Focus

- Soal TIU tanpa `material_id` atau di sub-materi yang tidak ada di daftar: dibuang ke ujung blok, tidak hilang.
- Sub-materi kosong di bank: dilewati tanpa error, kuotanya dibagi ke yang lain.
- Bank TIU hanya punya 3 sub-materi: tetap 35 soal.
- Sub-materi dengan 1 soal di bank: tampil tepat 1 kali.
- Urutan sort_order 1 sampai 110 tetap berkesinambungan (TIU = 31 sampai 65).

## Keputusan (sudah diambil)

Kuota tetap per sub-materi, total 35: analogi-verbal 3, silogisme 3, analitis 3, berhitung 4, deret-angka 4, perbandingan-kuantitatif 3, soal-cerita 3, analogi-figural 4, ketidaksamaan 4, serial 4. Diimplementasikan di `App\Support\TiuQuota` (`SLUGS` dan `pick()`), menggantikan Task 1 dan 2 di bawah (tanpa `minPerGroup`). Sub-materi yang bank-nya kurang dari kuota diisi dari sisa bank TIU.

---

### Task 1: Minimal satu soal per sub-materi di sampler

**Files:**
- Modify: `app/Support/QuestionPool.php` (`sampleBalanced`)
- Test: `tests/Unit/QuestionPoolBalancedTest.php`

**Interfaces:**
- Produces: `QuestionPool::sampleBalanced(array $groups, int $count, array $avoid = [], int $minPerGroup = 0): array`. Kuota tiap grup tidak kurang dari `min($minPerGroup, ukuran grup)`; selisihnya diambil dari grup yang kuotanya paling besar. Panggilan lama tanpa parameter keempat berperilaku sama seperti sekarang.

- [ ] **Step 1: Tulis test gagal:**
  - `test_min_per_group_keeps_tiny_groups_represented`: bank A 90, B 9, C 1, count 35, min 1; 100 kali, B dan C selalu muncul, total 35 unik.
  - `test_min_per_group_ignored_when_it_exceeds_count`: 10 grup, count 5, min 1; hasil 5 unik.
  - `test_min_per_group_never_exceeds_group_size`.
- [ ] **Step 2: Jalankan** `php artisan test tests/Unit/QuestionPoolBalancedTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** pengangkatan kuota ke minimum setelah pembulatan, lalu kurangi dari grup berkuota terbesar sampai total sama dengan `$count`.
- [ ] **Step 4: Jalankan test.** Expected: PASS (termasuk 7 test lama).
- [ ] **Step 5: Commit** `feat: guarantee a minimum per group in the balanced sampler`.

---

### Task 2: Urutan blok TIU menurut slug

**Files:**
- Create: `app/Support/TiuOrder.php`
- Test: `tests/Unit/TiuOrderTest.php`

**Interfaces:**
- Produces: `TiuOrder::SLUGS` (konstanta array 10 slug sesuai urutan di atas).
- Produces: `TiuOrder::sort(array $questionIds, array $groups, array $materialSlugById): array` dengan `$groups` `array<int,string>` (id soal => `"materialId|difficulty"`), `$materialSlugById` `array<int,string>`; mengembalikan `list<int>`. Urutan: indeks slug di `SLUGS`; slug di luar daftar dan soal tanpa material (`0`) menyusul di akhir; di dalam satu sub-materi urutan acak.

- [ ] **Step 1: Tulis test gagal:**
  - `test_sorts_by_slug_order_and_shuffles_within`: soal dari 3 sub-materi dicampur; hasil mengelompok mengikuti urutan `SLUGS`, dan dalam 30 kali panggilan urutan di dalam satu sub-materi tidak selalu sama.
  - `test_unknown_or_missing_material_goes_last`.
  - `test_keeps_every_input_id_exactly_once`.
- [ ] **Step 2: Jalankan** `php artisan test tests/Unit/TiuOrderTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** `sort` dengan satu `usort` pada pasangan (indeks slug, angka acak yang dibuat sekali per soal).
- [ ] **Step 4: Jalankan test.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: add TIU sub-materi ordering helper`.

---

### Task 3: Pasang di generator SKD

**Files:**
- Modify: `app/Services/ExamQuestionGeneratorService.php` (`pickFromPool`, `pickFromDatabase`)
- Test: `tests/Feature/ExamDistributionTest.php`

**Interfaces:**
- Consumes: `QuestionPool::sampleBalanced(..., minPerGroup)` (Task 1), `TiuOrder::sort` (Task 2).
- Produces: untuk `SubjectCode::Tiu`, `sampleBalanced` dipanggil dengan `minPerGroup = 1` dan hasilnya diurutkan `TiuOrder::sort`; peta slug diambil satu query `Material::query()->where('subject_id', ...)->pluck('slug', 'id')`. TWK dan TKP tidak berubah.

- [ ] **Step 1: Tulis test gagal** (seed 10 materi TIU dengan slug sesuai daftar, bank 20 soal per materi):
  - `test_tiu_block_follows_the_slug_order`: 20 kali `generate()`, soal ke-31 sampai 65 jika dipetakan ke slug tidak pernah mundur terhadap `TiuOrder::SLUGS`.
  - `test_every_tiu_submateri_appears_at_least_once`.
  - `test_questions_inside_a_submateri_are_random`: dua undian tidak identik pada set per sub-materi dalam 20 percobaan.
  - `test_tiu_order_is_the_same_on_database_fallback` dengan `exam.question_pool=false`.
  - `test_tiu_with_questions_outside_the_slug_list_still_returns_35`: satu materi berslug lain; total TIU 35 dan soal materi itu ada di ujung blok.
  - `test_twk_and_tkp_blocks_are_unchanged`: sort_order 1 sampai 30 TWK, 66 sampai 110 TKP, tetap acak.
- [ ] **Step 2: Jalankan** `php artisan test tests/Feature/ExamDistributionTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** di kedua jalur pemilihan memakai satu helper privat `finishBlock(SubjectCode $code, array $picked, array $groups): array` yang hanya mengurutkan bila TIU.
- [ ] **Step 4: Jalankan** seluruh `tests/Feature/ExamDistributionTest.php`, `tests/Feature/DrillEditionTest.php`, lalu suite penuh. Expected: PASS; kegagalan lama (Duel/XP/streak, `OfflineEventRecoveryTest`) harus sama dengan sebelum perubahan.
- [ ] **Step 5: Commit** `feat: order TIU questions by sub-materi while keeping the draw random`.

---

## Self-Review

- Cakupan: urutan 10 slug (Task 2, 3), pemilihan acak per sub-materi (Task 1, 3), "lebih terbagi" lewat minimal 1 per sub-materi (Task 1).
- Konsistensi: `sampleBalanced(..., int $minPerGroup)` dan `TiuOrder::sort(array,array,array)` dipakai sama di Task 3.
- Proporsi: plan lebih pendek dari kodenya; tidak ada isi fungsi.
