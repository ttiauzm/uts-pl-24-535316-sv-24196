# PRD — Film Favorit Pribadi (Personal Favorite Films)

## Masalah
Daftar film di Letterbox terus bertambah, dan satu-satunya cara menyaringnya adalah
status tontonan. Pengguna tidak punya cara menandai film yang benar-benar paling
berarti baginya. Tanpa batas, "favorit" akan berubah menjadi daftar kedua yang sama
panjangnya dengan daftar utama. Fitur ini memberi setiap pengguna daftar pilihan
pendek: **paling banyak 5 film favorit**.

## Penggunanya siapa
Pengguna Letterbox yang sudah login (token Sanctum). Katalog film dipakai bersama,
tetapi **daftar favorit milik pribadi**: favorit satu pengguna tidak terlihat dan tidak
memengaruhi pengguna lain. Pengguna anonim tidak punya akses sama sekali.

## Aturan bisnis
- Satu pengguna maksimal **5** favorit; favorit ke-6 ditolak.
- Satu film hanya bisa difavoritkan satu kali oleh pengguna yang sama.
- Daftar favorit tiap pengguna independen (pengguna A penuh tidak menghalangi B).
- Menghapus favorit membebaskan satu slot.
- Menghapus film dari katalog ikut menghapus favoritnya.

## Out of scope
- Endpoint atau halaman khusus daftar favorit, pengurutan/peringkat favorit.
- Berbagi atau menampilkan favorit ke pengguna lain.
- Batas yang dapat diubah (angka 5 tetap) dan pengaturannya lewat UI.
- Kepemilikan film per pengguna dan otorisasi edit/hapus film.
- `is_favorite` pada respons `show`, `store`, `update` (hanya `GET /api/films`).
- Paginasi daftar film.

## Acceptance criteria
| ID | Kondisi → aksi | Hasil yang harus terjadi (bisa gagal) |
|---|---|---|
| AC-1 | User tanpa favorit → `POST /api/films/{film}/favorite` | 201; `favorites_count` = 1; 1 baris di `favorite_films` |
| AC-2 | User dengan 5 favorit → `POST` film ke-6 | **422**; pesan `Maksimal 5 film favorit.`; jumlah baris user tetap 5 |
| AC-3 | User memfavoritkan film yang sama dua kali | Kedua kalinya **409**; jumlah baris tetap 1 |
| AC-4 | A punya 5 favorit; B memfavoritkan film apa pun | B mendapat 201; baris A tetap 5; B tidak melihat favorit A (`is_favorite=false`) |
| AC-5 | User dengan 5 favorit → `DELETE` satu → `POST` film baru | DELETE 200; POST berikutnya 201 (slot terbebas) |
| AC-6 | Tanpa token: `POST`/`DELETE` favorite dan `GET /api/films` | Semua 401; tidak ada baris baru |
| AC-7 | `GET /api/films` oleh user dengan 2 favorit | Tiap film punya `is_favorite` boolean; `true` hanya untuk 2 film itu |
| AC-8 | `DELETE /api/films/{id}` pada film yang difavoritkan | Film terhapus dan baris `favorite_films` terkait ikut hilang (cascade) |
| AC-9 | Film tidak ada, atau `DELETE` film yang bukan favorit | 404 JSON dengan kunci `message` |