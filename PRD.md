# Catatan Penutupan Tugas

## Masalah

Tugas yang sudah selesai di SyakiraTask hanya menampilkan status. Pengguna belum punya tempat khusus untuk mencatat hasil akhir, misalnya “Laporan sudah dikumpulkan ke LMS”.

## Penggunanya siapa

Pengguna SyakiraTask yang sudah login dan ingin mencatat hasil akhir tugas miliknya.

## Out of scope

Edit dan hapus catatan secara terpisah, lampiran, notifikasi, serta berbagi catatan ke pengguna lain.

## Acceptance criteria

1. Pemilik tugas berstatus `completed` bisa menyimpan catatan berisi 1–250 karakter setelah spasi di awal dan akhir dihapus. API mengembalikan `201`. Catatan tampil pada halaman detail dan tetap tampil setelah halaman dimuat ulang.
2. Jika tugas masih `pending` atau `in_progress`, pengiriman catatan yang valid ditolak dengan `422` dan catatan tidak tersimpan.
3. Jika tugas `completed` sudah punya catatan, percobaan kedua dengan isi valid ditolak dengan `409` dan isi catatan awal tetap sama.
4. Jika catatan kosong, hanya berisi spasi, atau melebihi 250 karakter, API mengembalikan `422`.
5. Pengiriman tanpa login mengembalikan `401`. Jika pengguna sudah login tetapi ID tugas tidak ada atau tugas milik pengguna lain, API mengembalikan `404`.