# ERD — Film Favorit Pribadi

Hanya satu tabel baru (`favorite_films`). Tabel `users` dan `films` tidak diubah.
Tabel bertanda † diinferensikan dari model dan validasi, jadi tipenya harus dicek di
migrasi sebelum Fase 3.

```mermaid
erDiagram
    USERS ||--o{ FAVORITE_FILMS : "memfavoritkan"
    FILMS ||--o{ FAVORITE_FILMS : "difavoritkan"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
    }
    FILMS {
        bigint id PK
        varchar title
        varchar director
        int year
        varchar status
        tinyint rating "nullable"
        text review "nullable"
    }
    FAVORITE_FILMS {
        bigint id PK
        bigint user_id FK
        bigint film_id FK
        timestamp created_at
    }
```

## Tabel baru: `favorite_films`
| Kolom | Tipe (MySQL 8.4) | Null? | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | Primary key |
| `user_id` | BIGINT UNSIGNED | NOT NULL | FK → `users.id` |
| `film_id` | BIGINT UNSIGNED | NOT NULL | FK → `films.id` |
| `created_at` | TIMESTAMP | NOT NULL | Default `CURRENT_TIMESTAMP`; tidak ada `updated_at` karena baris tidak pernah diubah |

### Constraint
| Nama | Jenis | Definisi | Tujuan |
|---|---|---|---|
| `PRIMARY` | PK | `id` | Identitas baris |
| `favorite_films_user_id_film_id_unique` | UNIQUE | `(user_id, film_id)` | Satu film hanya sekali per user (AC-3); indeks ini juga melayani `COUNT` per user |
| `favorite_films_user_id_foreign` | FK | `user_id → users.id` `ON DELETE CASCADE` | Favorit ikut hilang bila user dihapus |
| `favorite_films_film_id_foreign` | FK | `film_id → films.id` `ON DELETE CASCADE` | Favorit ikut hilang bila film dihapus (AC-8) |

### Relasi
- `users` 1—N `favorite_films` (satu user punya 0–5 baris).
- `films` 1—N `favorite_films` (satu film bisa difavoritkan banyak user).
- Efektifnya `users` M—N `films` lewat `favorite_films`. Di Eloquent:
  `User::favoriteFilms()` dan `Film::favoritedBy()` (`belongsToMany`).

## Tabel yang sudah ada (tidak diubah) †
- `users`: `id`, `name`, `email` (unik), `password`, `email_verified_at`, `remember_token`, timestamps.
- `films`: `id`, `title`, `director`, `year`, `status`, `rating` (null), `review` (null), timestamps.

## Aturan yang tidak bisa ditegakkan database
**Batas 5 favorit per user** adalah aturan lintas baris. MySQL 8.4 tidak dapat
mengekspresikannya sebagai `CHECK` atau `UNIQUE` biasa. Penegakannya ada di aplikasi:
di dalam transaksi, kunci baris `users` milik user (`SELECT ... FOR UPDATE`), hitung
baris `favorite_films`, lalu sisipkan hanya bila hitungannya < 5. Kunci mencegah dua
request bersamaan sama-sama lolos. Duplikat tetap dijaga constraint UNIQUE sebagai
lapis terakhir.

**Alternatif yang ditimbang:** kolom `slot` TINYINT (CHECK 1–5, UNIQUE `(user_id, slot)`)
sehingga batas 5 ditegakkan database sepenuhnya. Ditolak karena butuh logika
pengalokasian slot saat menghapus/menambah dan membuat skema lebih rumit untuk
manfaat yang kecil di skala tugas ini.