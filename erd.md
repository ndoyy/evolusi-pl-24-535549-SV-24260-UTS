# ERD — Peminjaman Buku

Satu tabel baru: `peminjaman`. Tabel `users` dan `bukus` sudah ada.

```mermaid
erDiagram
    users ||--o{ peminjaman : "meminjam"
    bukus ||--o{ peminjaman : "dipinjam"

    users {
        bigint id PK
        string email UK
    }
    bukus {
        bigint id PK
        string isbn UK
        uint stok
    }
    peminjaman {
        bigint id PK
        bigint user_id FK "NOT NULL"
        bigint buku_id FK "NOT NULL"
        datetime dipinjam_pada "NOT NULL"
        date jatuh_tempo "NOT NULL"
        datetime dikembalikan_pada "NULL = masih aktif"
        bigint buku_aktif_id "generated, UK bersama user_id"
        timestamp created_at
        timestamp updated_at
    }
```

## Kolom `peminjaman`
| Kolom | Tipe | Aturan di database |
|-------|------|--------------------|
| id | bigint unsigned | PK |
| user_id | bigint unsigned | NOT NULL, FK → users.id, `ON DELETE RESTRICT` |
| buku_id | bigint unsigned | NOT NULL, FK → bukus.id, `ON DELETE RESTRICT` |
| dipinjam_pada | datetime | NOT NULL |
| jatuh_tempo | date | NOT NULL |
| dikembalikan_pada | datetime | **NULL** artinya pinjaman masih aktif |
| buku_aktif_id | bigint unsigned, *generated* | `CASE WHEN dikembalikan_pada IS NULL THEN buku_id END`; **UNIQUE (user_id, buku_aktif_id)** |
| created_at, updated_at | timestamp | nullable (bawaan Laravel) |

## Relasi
- `users` 1 — N `peminjaman` (satu pengguna banyak pinjaman).
- `bukus` 1 — N `peminjaman` (satu buku banyak pinjaman, dari waktu ke waktu).

## Aturan yang ditegakkan database
| Aturan | Cara |
|--------|------|
| Pinjaman wajib punya pengguna dan buku yang ada | FK + NOT NULL |
| Pengguna tidak boleh punya dua pinjaman **aktif** untuk buku yang sama | UNIQUE (user_id, buku_aktif_id). MySQL mengabaikan NULL pada unique, jadi pinjaman yang sudah dikembalikan (kolom bernilai NULL) tidak ikut terkunci, dan riwayat pinjam ulang tetap boleh |
| Buku/pengguna yang punya riwayat tidak terhapus diam-diam | `ON DELETE RESTRICT` |
| Stok tidak negatif | sudah ada: `bukus.stok` unsigned |

## Aturan yang tidak bisa ditegakkan database (dijaga aplikasi)
| Aturan | Dijaga di | Alasan |
|--------|-----------|--------|
| Maksimal 3 pinjaman aktif per pengguna | `PeminjamanController@store` dalam transaksi dengan `lockForUpdate` pada baris pengguna | Batas jumlah lintas baris tidak bisa dinyatakan dengan constraint biasa |
| Stok > 0 saat meminjam | sama, `lockForUpdate` pada baris buku | Dua permintaan bersamaan tidak boleh sama-sama mengambil stok terakhir |
| `jatuh_tempo` = pinjam + 7 hari | controller | Nilai dari klien tidak dipercaya |
