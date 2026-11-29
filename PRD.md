# PRD — Peminjaman Buku

## Masalah
Arsip Buku hanya mencatat judul dan stok. Tidak ada cara mencatat buku yang
sedang dibawa keluar, jadi angka stok di layar tidak sama dengan buku yang ada
di rak, dan tidak ada yang tahu kapan buku harus kembali.

## Penggunanya siapa
Staf arsip yang sudah login (akun seperti `admin@example.com`). Di versi ini
setiap akun meminjam atas namanya sendiri; belum ada tabel anggota atau peran.

## Out of scope
Denda keterlambatan, perpanjangan, reservasi/antrean, notifikasi jatuh tempo,
meminjamkan atas nama orang lain, pinjam banyak buku dalam satu permintaan,
dan laporan pinjaman seluruh pengguna.

## Aturan bisnis
- Masa pinjam tetap **7 hari**, dihitung server. Nilai dari klien diabaikan.
- Satu pengguna boleh punya **maksimal 3 pinjaman aktif** (belum dikembalikan).
- Pinjaman yang sudah dikembalikan **tidak** dihitung ke batas itu.
- Meminjam mengurangi stok 1; mengembalikan menambah stok 1.

## Acceptance criteria
| No | Skenario | Hasil yang diharapkan |
|----|----------|-----------------------|
| AC-1 | Pengguna sudah punya 3 pinjaman aktif lalu meminjam buku ke-4 | **422**, error di field `buku`; stok dan jumlah baris pinjaman tidak berubah |
| AC-2 | Meminjam buku dengan stok 0 | **409**; tidak ada pinjaman dibuat |
| AC-3 | Meminjam buku berstok, pengguna < 3 aktif | **201**; stok turun 1; `jatuh_tempo` = hari ini + 7 hari; `dikembalikan_pada` null |
| AC-4 | Pengguna meminjam buku yang masih ia pinjam | **409**. Pengguna lain tetap boleh meminjam buku itu (201) |
| AC-5 | Mengembalikan pinjaman aktif; lalu mengembalikan lagi | Pertama **200**, stok +1. Kedua **409**, stok tidak bertambah lagi |
| AC-6 | Mengembalikan pinjaman milik pengguna lain | **403**; stok tidak berubah. `GET /api/peminjaman` hanya memuat pinjaman milik sendiri |
| AC-7 | Punya 3 aktif, mengembalikan 1, lalu meminjam lagi | **201** (pinjaman yang dikembalikan tidak dihitung batas) |
| AC-8 | Menghapus buku yang pernah dipinjam | **409**; buku yang tidak pernah dipinjam tetap **200** |
| AC-9 | Memanggil endpoint peminjaman tanpa token | **401** |
| AC-10 | Di frontend: klik **Pinjam** lalu **Kembalikan** | Stok di tabel berubah, daftar "Pinjaman Saya" ikut berubah; pesan server tampil saat ditolak |
