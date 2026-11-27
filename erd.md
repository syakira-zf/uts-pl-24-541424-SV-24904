# ERD Catatan Penutupan Tugas

`users` dan `tasks` adalah tabel yang sudah ada. Fitur ini menambahkan tabel
`task_closing_notes`.

| Tabel | Kolom | Aturan |
| --- | --- | --- |
| `users` | `id` | Primary key pengguna. |
| `tasks` | `id` | Primary key tugas. |
| `tasks` | `user_id` | Foreign key wajib ke `users.id`. |
| `tasks` | `status` | Status tugas yang diperiksa saat catatan dibuat. |
| `task_closing_notes` | `id` | Primary key catatan. |
| `task_closing_notes` | `task_id` | Foreign key wajib ke `tasks.id`, unik, dan `ON DELETE CASCADE`. |
| `task_closing_notes` | `note` | String maksimal 250 karakter, wajib diisi. |
| `task_closing_notes` | `created_at`, `updated_at` | Timestamp Laravel. |

## Relasi

- Satu pengguna bisa memiliki banyak tugas.
- Satu tugas punya nol atau satu catatan penutupan.
- Satu catatan penutupan wajib terhubung ke satu tugas.

## Aturan

- Database membatasi satu catatan per tugas lewat `UNIQUE(task_id)`.
- Catatan ikut terhapus saat tugas induknya dihapus.
- Laravel memeriksa bahwa pengguna adalah pemilik tugas dan statusnya
  `completed` saat catatan dibuat. Laravel juga memangkas spasi di awal
  dan akhir lalu memvalidasi panjang catatan.