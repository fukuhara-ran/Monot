# Architecture Decisions — Workspace ala Notion (MVP)

Draf 1 · 16 Desember 2026 · Sumber: PRD Workspace ala Notion (MVP)

## D1. Autentikasi (F1)

- Sesi Laravel bawaan (cookie, `web` middleware group). Tidak ada Sanctum.
- Register, login, logout memakai controller + Form Request standar; rute bernama.
- Registrasi otomatis membuat satu workspace dan menautkan user sebagai `owner`.
- Password hashing bcrypt; rate limit di endpoint auth.

## D2. Workspace tunggal & role

- Satu workspace untuk seluruh MVP. Tabel `workspaces`, `workspace_members(workspace_id, user_id, role)`.
- Role: `owner`, `editor` (MVP hanya dua; keduanya memiliki izin baca/tulis penuh; `owner` tidak dihapus dari workspace).
- Semua endpoint workspace dan koneksi WebSocket memeriksa membership sebelum lanjut; non-anggota → 403/404.

## D3. Hierarki page & trash (F2)

- `pages.parent_id` self-referencing; `position` integer untuk urutan pada level yang sama.
- Soft delete (`deleted_at`) memicu trash; menghapus page memindahkan seluruh sub-pohon ke trash (descendants di-tandai soft delete atomik).
- Restore mengembalikan page; jika parent sudah ter-trash, page dipulihkan sebagai root.
- Trash dilayani dari data soft-delete, tanpa tabel terpisah.

## D4. Token WebSocket (F8/F10)

- Laravel endpoint `POST /pages/{page}/realtime-token` → JWT singkat (5 menit), klaim: `sub` (user id), `wid` (workspace id), `pid` (page id), `exp`, `jti`.
- Ditandatangani kunci bersama (`HS256`) dari env, dibaca Hocuspocus.
- Hocuspocus `onAuthenticate` memverifikasi signature + expiry + bahwa `pid` pada URL dokumen sama dengan klaim `pid`, dan user masih anggota (cek via callback HTTP ke Laravel internal endpoint, cache 30 detik).
- Kedaluwarsa saat sesi panjang: client meminta token baru dan reconnect. Replay: token hanya mengizinkan dokumen `pid`-nya, jadi reuse terbatas pada page yang sama; `exp` membatasi jendela.

## D5. Protokol Yjs & persistensi (F4/F8)

- Sumber kebenaran isi: state Yjs per page (`Y.Doc`), disimpan sebagai binary update `page_contents.ydoc` (bytea).
- Hocuspocus menyimpan (debounce 2 detik setelah update terakhir) dan memanggil Laravel `POST /internal/pages/{page}/content` dengan payload `{ ydoc_base64, content_json }` (auth: shared secret service token).
- Laravel menyimpan `content_json` (JSONB) untuk cuplikan feed, list preview, dan pencarian. Restart Hocuspocus → muat `ydoc` dari Laravel saat dokumen dibuka pertama kali (`loadDocument`).
- Retry: Hocuspocus mencoba ulang POST gagal hingga 3× dengan backoff; idempoten karena payload adalah state penuh, bukan delta.

## D6. Database & testing

- Produksi: PostgreSQL (JSONB untuk `properties`, `schema`, `content_json`).
- Test unit/feature: SQLite in-memory (kompatibel karena kolom JSON disimpan sebagai TEXT di SQLite); pakai `json` column type agar lintas driver.
- Test E2E/integrasi realtime: Compose dengan PostgreSQL asli.
- Hocuspocus sendiri tetap butuh PostgreSQL-compatible storage — memakai Laravel sebagai storage backend (D5), bukan driver DB langsung.

## D7. Inventaris paket (diverifikasi 16 Des 2026)

| Paket | Versi | Lisensi | Peran |
| --- | --- | --- | --- |
| `@blocknote/core` | 0.58.0 | MPL-2.0 | Editor blok inti |
| `@blocknote/mantine` | 0.58.0 | MPL-2.0 | UI editor (slash menu, drag handle) |
| `yjs` | 13.6.33 | MIT | CRDT |
| `y-prosemirror` | 1.3.7 | MIT | Binding ProseMirror ↔ Yjs (dipasang eksplisit untuk bundling Vite) |
| `@hocuspocus/server` | 4.10.0 | MIT | Realtime server |
| `@hocuspocus/provider` | 4.10.0 | MIT | Realtime client |
| `react-markdown` | 10.1.0 | MIT | Markdown reader |
| `remark-gfm` | 4.0.1 | MIT | GFM |
| `rehype-sanitize` | 6.0.0 | MIT | Sanitasi HTML |
| `lucide-react` | 1.92.0 | ISC | Ikon |

Paket XL BlockNote tidak dipakai → tidak ada klausul lisensi komersial. Vue/AwesomeCSS dsb tidak relevan. Paket baru backend: tidak ada (auth sesi bawaan Laravel 13).

## D9. Status implementasi realtime (F8, per 16 Des 2026)

- Endpoint Laravel: `POST /pages/{page:uuid}/token` (`pages.token`, `PageTokenController` + `WsTokenIssuer`) menerbitkan JWT HS256 `{sub, wid, pid, jti, iss, iat, exp}` TTL default 120 detik (`services.ws`).
- Hocuspocus (`hocuspocus/src/server.ts`, entry `src/main.ts`) memverifikasi signature/expiry/`pid` vs nama dokumen `monot/{uuid}`, replay `jti` (Set FIFO 10k), dan membership via `/internal/memberships/check`; diverifikasi 6 test vitest (`hocuspocus/test/auth.test.ts`).
- Client (`resources/js/pages/pages/show.tsx`): `HocuspocusProvider` (yjs + @hocuspocus/provider) dengan `token` callback, `onStatus` → indikator koneksi (connecting/connected/disconnected), `onAuthenticationFailed` → `provider.authenticate()` memanggil ulang token callback untuk re-auth tanpa reconnect; BlockNote disiapkan via `withCollaboration` (fragment `document-store`, user awareness {name, color}), presence avatar peers dari awareness, kursor kolaboratif aktif.
- Persistensi Ydoc → Laravel (`POST /internal/pages/{id}/content`, ydoc bytea + debounce 2 detik) diuji round-trip restart di `tests/Feature/InternalPageContentTest.php` (5 test, task 25); content_json autosave PATCH 1 detik tetap dipertahankan sebagai proyeksi.
- Kolaborasi dua klien dibuktikan end-to-end di `hocuspocus/test/collaboration.test.ts` (task 26): dua `HocuspocusProvider` nyata ke server pada port acak, propagasi teks A→B terukur < 1 detik (~76 ms), edit bersamaan dua arah bergabung tanpa kehilangan teks.
- Caddy mem-proxypass `/realtime/*` → `hocuspocus:4444` (WebSocket).

## D8. Tooling aktual proyek (kunci konvensi)

- PHP 8.3, Laravel 13, Pest 4, Larastan 3, Pint, Wayfinder, Inertia-Laravel 3.
- Frontend: React 19, TypeScript 5.7, Tailwind 4 (Vite plugin `@tailwindcss/vite`), Vite via `vite-plus` (`vp build`, `vp dev`).
- Perintah: `composer test` (lint+types+pest), `npm run check`, `npm run types:check`, `npm run build`.
