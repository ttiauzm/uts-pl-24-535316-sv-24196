# Plan — Film Favorit Pribadi (P11b)

Lima langkah, **satu langkah = satu commit**, berurutan. Tiap langkah dinyatakan
selesai atau gagal dari perintah di bagian "Verifikasi" miliknya sendiri.

## Langkah 1 — Dokumentasi dan perencanaan
- **Commit:** `docs: PRD, ERD, kontrak OpenAPI, dan plan fitur film favorit`
- **Berkas:** `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md` (tidak ada berkas lain).
- **Verifikasi:** `git show --stat HEAD` hanya memuat keempat berkas itu;
  `PRD.md` punya empat bagian dan ≥ 3 AC; `npx @redocly/cli lint openapi.yaml` lolos.
- **Selesai jika:** semua pemeriksaan di atas benar. **Gagal jika:** ada berkas
  `backend/` atau `frontend/` di commit ini, atau OpenAPI tidak valid.

## Langkah 2 — Tes penerimaan (harus MERAH)
- **Commit:** `test: tes penerimaan film favorit (merah)`
- **Berkas:** `backend/tests/Feature/Api/FavoriteApiTest.php` saja.
- **Isi tes** (satu per AC): `test_tanpa_token_favorit_ditolak_401` (AC-6),
  `test_user_menambah_favorit_201` (AC-1), `test_favorit_keenam_ditolak_422` (AC-2),
  `test_film_sama_dua_kali_ditolak_409` (AC-3), `test_favorit_antar_user_independen` (AC-4),
  `test_hapus_favorit_membebaskan_slot` (AC-5), `test_index_menandai_is_favorite_milik_sendiri` (AC-7),
  `test_hapus_film_ikut_menghapus_favoritnya` (AC-8), `test_film_tidak_ada_atau_bukan_favorit_404` (AC-9).
- **Aturan:** tiap tes memeriksa hasil positif (status dan isi tabel), supaya tidak
  hijau sebelum fitur ada.
- **Verifikasi:** `composer test` → hanya `FavoriteApiTest` yang gagal; tes lain
  (`AuthApiTest`, `FilmApiTest`, `HealthApiTest`, `ExampleTest`) tetap hijau.
- **Selesai jika:** screenshot merah diambil dan semua kegagalan ada di berkas baru.
  **Gagal jika:** ada tes baru yang sudah hijau, atau tes lama ikut merah.

## Langkah 3 — Backend: migrasi, model, API (jadi HIJAU)
- **Commit:** `feat(backend): endpoint favorit film dengan batas 5 per pengguna`
- **Berkas:** migrasi `favorite_films`, relasi di `User` dan `Film`, `FavoriteController`,
  rute di `routes/api.php`, `is_favorite` di `FilmController::index`.
- **Verifikasi:** `composer test` hijau seluruhnya; `git diff <commit-2> HEAD -- backend/tests`
  kosong (tes tidak diubah); `php artisan migrate:fresh` sukses di MySQL.
- **Selesai jika:** ketiga pemeriksaan lolos. **Gagal jika:** ada tes merah, atau
  `backend/tests` berubah.

## Langkah 4 — Frontend
- **Commit:** `feat(frontend): tombol favorit dan penghitung n/5 di daftar film`
- **Berkas:** `frontend/src/api/http.js` (`addFavorite`, `removeFavorite`),
  `frontend/src/views/FilmsView.vue`.
- **Verifikasi:** `npm run lint && npm test && npm run build` lolos di `frontend/`;
  bintang tampil sesuai `is_favorite`; pesan 422 muncul saat favorit ke-6.
- **Selesai jika:** perintah lolos dan perilaku UI terlihat. **Gagal jika:** build atau
  lint gagal, atau UI tidak menampilkan pesan batas.

## Langkah 5 — Verifikasi Docker dan laporan
- **Commit:** `docs: bukti docker compose dan laporan P11b`
- **Berkas:** `P11b_NIM_Nama.pdf` (dan bukti pendukung bila ada).
- **Verifikasi:** `docker compose up --build -d` lalu semua service `healthy`;
  login → 5 favorit sukses → favorit ke-6 = 422 (curl dan UI); `git log --oneline`
  cocok dengan lima langkah ini.
- **Selesai jika:** PDF memuat tes merah → hijau, git log, screenshot fitur berjalan,
  dan satu usulan yang ditolak/diubah. **Gagal jika:** salah satu bagian PDF kosong.