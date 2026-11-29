# Plan — Peminjaman Buku

Dokumen (PRD.md, erd.md, openapi.yaml, plan.md) di-commit **lebih dulu**, di luar
enam langkah ini. Setiap langkah di bawah = **satu commit** dengan awalan `[L<n>]`.
Tiap langkah bisa dicek selesai/gagal sendiri tanpa membuka langkah lain.
Perintah tes dijalankan dari folder `backend/` (frontend: `frontend/`).

## L1 — Tabel `peminjaman`, model, factory
- Isi: migrasi `create_peminjaman_table`, model `Peminjaman`, `PeminjamanFactory`,
  `tests/Feature/PeminjamanSkemaTest.php`.
- **Selesai jika:** `php artisan migrate:fresh` berhasil, `php artisan test --filter=PeminjamanSkemaTest`
  hijau (unique pinjaman aktif ganda ditolak DB, pinjam ulang setelah kembali boleh, FK menolak buku_id yang tidak ada).
- **Gagal jika:** migrasi error, atau salah satu tes skema merah.

## L2 — Tes MERAH untuk `POST /api/buku/{id}/pinjam` (AC-1, AC-2, AC-3, AC-4, AC-9)
- Isi: hanya `tests/Feature/PinjamBukuTest.php`. Tidak ada kode aplikasi.
- **Selesai jika:** `php artisan test --filter=PinjamBukuTest` **merah** karena rute belum ada
  (respons 404 padahal diharapkan 201/409/422/401). Screenshot merah diambil di sini.
- **Gagal jika:** tes langsung hijau (berarti tesnya tidak menguji apa-apa) atau error sintaks.

## L3 — Kode `POST /api/buku/{id}/pinjam` → tes L2 HIJAU
- Isi: `PeminjamanController@store`, rute, relasi di model. **File tes tidak disentuh.**
- **Selesai jika:** `php artisan test --filter=PinjamBukuTest` hijau, dan `git diff L2..L3 -- tests/` kosong.
- **Gagal jika:** ada tes merah, atau file tes ikut berubah.

## L4 — Pengembalian dan daftar pinjaman saya (AC-5, AC-6, AC-7, AC-9)
- Isi: `PeminjamanController@kembali` dan `@index`, dua rute, `tests/Feature/KembalikanBukuTest.php`.
- **Selesai jika:** `php artisan test` (seluruh backend) hijau, termasuk tes baru.
- **Gagal jika:** ada tes merah, termasuk tes lama.

## L5 — Buku yang pernah dipinjam tidak bisa dihapus (AC-8)
- Isi: guard di `BukuController@destroy` (409), relasi `Buku::peminjaman()`, `tests/Feature/HapusBukuBerpinjamanTest.php`.
- **Selesai jika:** `php artisan test` hijau; `DELETE` buku berriwayat → 409, buku tanpa riwayat → 200.
- **Gagal jika:** DELETE buku berriwayat masih 500/200.

## L6 — Frontend: tombol Pinjam dan panel "Pinjaman Saya" (AC-10)
- Isi: perubahan `BukuView.vue`, `src/views/__tests__/Peminjaman.spec.js`, bagian README.
- **Selesai jika:** `npm test` di `frontend/` hijau; lewat `docker compose up --build`, klik Pinjam di
  http://localhost:8080/buku menurunkan stok dan menambah baris di "Pinjaman Saya"; klik Kembalikan membalikkannya.
- **Gagal jika:** `npm test` merah, atau tombol tidak mengubah stok di layar.
