# Rencana Fitur Catatan Penutupan Tugas

| Langkah | Pesan commit | Selesai jika |
| --- | --- | --- |
| 1 | `docs: record P11b implementation plan` | `plan.md` mencatat enam langkah, pesan commit, dan kriteria selesai tiap langkah. |
| 2 | `docs: define task closing note requirements` | `PRD.md` punya empat bagian dan setiap kriteria punya hasil yang bisa diperiksa. |
| 3 | `docs: define closing note data and API contract` | `erd.md`, migrasi, dan `openapi.yaml` konsisten. Migrasi berjalan di database tes dan OpenAPI mendefinisikan request serta respons. |
| 4 | `test: reject closing notes for pending tasks` | Tes API menyiapkan tugas milik pengguna yang masih pending, mengharapkan HTTP 422, dan membuktikan catatan tidak tersimpan. Tes dijalankan sebelum endpoint dibuat dan gagal karena respons aktual masih 404. |
| 5 | `feat: implement task closing note API` | Tes dari langkah 4 lulus tanpa perubahan pada file tes. Tugas completed milik pengguna bisa menyimpan satu catatan dan membacanya lewat detail tugas. |
| 6 | `feat: show task closing notes in Vue` | Lewat Docker Compose, pemilik membuka detail tugas completed, menyimpan catatan, lalu masih melihat catatannya setelah halaman dimuat ulang. |