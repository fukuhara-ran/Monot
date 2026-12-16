# Tasks — Traceability PRD F1–F11

Draf 1 · 16 Desember 2026 · Kebijakan keputusan: `docs/architecture.md`

Matriks ini memetakan setiap fitur PRD ke task implementasi kecil dan test penerimaannya. Angka pada kolom "Task" merujuk daftar backlog utama.

| Fitur PRD | Kebutuhan kunci | Modul | Task | Acceptance test |
| --- | --- | --- | --- | --- |
| F1 Auth | Register/login/logout; non-anggota ditolak | Laravel sesi, membership | 1–3, 12–13 | Feature: auth flow; guest redirect; non-member 403/404 |
| F2 Sidebar | Page bertingkat, buka/tutup, rename, hapus ke trash, restore | Inertia shell, sidebar, pages CRUD | 3, 14–16, 17–18 | Feature: hierarchy/trash/restore; E2E: sidebar aksi |
| F3 Empty page | 1 klik → Untitled, kursor judul, autosave | pages CRUD, editor shell | 16, 18 | E2E: klik add page → focus judul; reload tetap ada |
| F4 Editor | Slash menu, 8 tipe blok, drag block | BlockNote core+mantine | 19–20 | E2E: sisipkan tiap blok, drag reorder; persistensi |
| F5 Toggle list | Nested, buka/tutup, isi tetap setelah reload | BlockNote toggle + Ydoc | 21 | E2E: isi nested toggle tetap setelah refresh |
| F6 Empty database | Title properti; tambah Text/Select/Date/Checkbox | databases schema validator | 27–28 | Feature: tambah tiap tipe properti; validasi nilai |
| F7 List view (subset M3) | Render item, klik buka | list view kanonis | 29 | E2E: item tampil sesuai properti; klik → page |
| F8 Realtime | Dua klien, kursor/nama, <1 detik, tanpa kehilangan teks | Yjs + Hocuspocus + token | 4–5, 22–26 | E2E dua browser; pengukuran latensi |
| F9 Feed view (subset M3) | Item terbaru + penulis/waktu | feed view | 30 | E2E: urutan terbaru, metadata benar |
| F10 Markdown reader | .md read-only GFM, sanitasi | react-markdown pipeline | 31–32 | Security test: script/link berbahaya diblok |
| F11 Edit tracking | Siapa, kapan; restore snapshot | page_snapshots | 33–34 | Feature: interval 5 menit, attribution, restore |

## Out-of-scope guard

table, board, calendar view, formula, relation, komentar, AI, publik share, offline, mobile native — tidak boleh muncul di UI maupun schema; diverifikasi pada task akhir (40–41).

## Non-fungsional penerimaan

- Halaman terbuka < 2 detik → task 37.
- RAM semua service < 1,5 GB (target 20 user) → task 37.
- Otorisasi di setiap endpoint + WebSocket → F1/F8 tests.
- Sanitasi HTML markdown → F10 tests.
- Backup harian + uji restore → task 38–39.

## Urutan eksekusi

1. Task 7–11: fondasi (traceability, docs, Compose, Hocuspocus, Caddy).
2. Task 12–18: auth + skema + sidebar + page kosong (M0–M1).
3. Task 19–26: editor + realtime (M1–M2).
4. Task 27–34: database view, markdown, edit tracking (M3–M4).
5. Task 35–41: test stack, performa, operasional, release (M5).

## Status progres (16 Desember 2026)

| Kelompok task | Status | Catatan |
| --- | --- | --- |
| 1–18 (auth, workspace, skema, sidebar, page kosong) | ✅ Selesai | Pest 31 test; verifikasi di `tests/Feature/` |
| 19–21 (editor BlockNote, konten persist, toggle) | ✅ Selesai | `pages/show.tsx`, autosave PATCH 1 detik, content_json |
| 22 (token endpoint) | ✅ Selesai | `pages.token` + `WsTokenIssuer`, 3 test |
| 23 (verifikasi token Hocuspocus) | ✅ Selesai | `authenticateToken()`, 6 test vitest |
| 24 (Yjs client + presence + status koneksi) | ✅ Selesai | `HocuspocusProvider` + `withCollaboration` di `show.tsx` |
| 25 (persistensi Ydoc restart/retry) | ✅ Selesai | `/internal/pages/{id}/ydoc|content` + shared secret, 5 test; `csrf->except('/internal/*')` |
| 26 (bukti kolaborasi 2 klien) | ✅ Selesai | `hocuspocus/test/collaboration.test.ts`: propagasi < 1s (terukur 76 ms), edit bersamaan tanpa kehilangan teks |
| 27–41 | ⬜ Belum | database view, markdown, snapshot, E2E, ops |
