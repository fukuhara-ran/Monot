# PRD: Workspace ala Notion (MVP)

16 Desember 2026 · Draf 1

## 1. Tujuan

Aplikasi web untuk menulis page dan mengelola database, dengan tata letak dan interaksi semirip mungkin dengan Notion. Realtime, cepat dibangun, hemat resource. Nama, logo, ikon merek, dan aset Notion tidak dipakai.

Target awal (asumsi): tim kecil, maksimal 20 pengguna bersamaan, satu VPS 2 GB.

## 2. Lingkup MVP

**Masuk:** login, satu workspace, sidebar pohon page, add empty page, add empty database, list view, feed view, toggle list, markdown reader, realtime edit, edit tracking.

**Tidak masuk:** table, board, calendar view, formula, relation, komentar, AI, publik share, offline, aplikasi mobile native.

## 3. Kebutuhan fitur

| ID | Fitur | Selesai jika |
| --- | --- | --- |
| F1 | Auth | Register, login, logout; non-anggota ditolak dari workspace |
| F2 | Sidebar | Page bertingkat, buka/tutup, rename, hapus ke trash, restore |
| F3 | Empty page | Satu klik membuat page Untitled, kursor di judul, tersimpan otomatis |
| F4 | Editor | Slash menu, heading, paragraf, bullet, numbered, checklist, quote, code, divider, drag block |
| F5 | Toggle list | Bisa nested, buka/tutup, isi tidak hilang setelah reload |
| F6 | Empty database | Membuat database kosong berproperti Title; bisa tambah Text, Select, Date, Checkbox |
| F7 | List view | Baris berisi judul dan properti; klik membuka page; sort dan filter dasar |
| F8 | Feed view | Kartu berurutan terbaru, menampilkan judul, penulis, waktu, cuplikan isi; data sama dengan list |
| F9 | Markdown reader | Upload atau tempel .md, tampil read-only dengan GFM; tombol ubah jadi page |
| F10 | Realtime | Dua pengguna mengetik bersamaan tanpa kehilangan teks; kursor dan nama terlihat; perubahan tampil di bawah 1 detik pada jaringan normal |
| F11 | Edit tracking | Riwayat per page: siapa, kapan; lihat dan pulihkan snapshot |

## 4. Tech stack

| Lapisan | Pilihan |
| --- | --- |
| Backend | Laravel (PHP) versi stabil terbaru, Sanctum atau sesi bawaan |
| Frontend | Inertia, React, TypeScript, Tailwind, Vite |
| Editor | BlockNote (paket inti; cek lisensi sebelum memakai paket XL) |
| Realtime | Yjs dan Hocuspocus (service Node terpisah) |
| Database | PostgreSQL, properti dalam JSONB |
| Markdown | react-markdown, remark-gfm, rehype-sanitize |
| Queue dan cache | Driver database; Redis hanya jika terbukti perlu |
| Test | Pest, Vitest, Playwright |
| Deploy | Docker Compose: app, hocuspocus, postgres, Caddy |

## 5. Arsitektur dan data

Browser memanggil Laravel untuk auth, CRUD, dan izin. Editor tersambung ke Hocuspocus lewat WebSocket. Laravel menerbitkan token berumur pendek per page; Hocuspocus memverifikasinya sebelum membuka dokumen.

State Yjs adalah sumber kebenaran isi page. Hocuspocus menyimpannya (debounce 2 detik) dan mengirim salinan JSON block ke Laravel untuk cuplikan feed dan pencarian.

| Tabel | Kolom utama |
| --- | --- |
| users | id, name, email, password |
| workspaces, workspace\_members | workspace\_id, user\_id, role |
| pages | id (uuid), workspace\_id, parent\_id, database\_id, type, title, icon, position, properties jsonb, deleted\_at |
| page\_contents | page\_id, ydoc bytea, content\_json jsonb |
| databases | page\_id, schema jsonb |
| database\_views | database\_id, type (list, feed), config jsonb |
| page\_snapshots | page\_id, user\_id, ydoc bytea, created\_at |

Snapshot dibuat paling sering tiap 5 menit selama ada perubahan. Restore menulis isi lama sebagai perubahan baru, bukan menimpa state Yjs.

## 6. UI/UX

Acuan: tangkapan layar Notion buatan sendiri, disimpan di folder `design/reference/`, meliputi sidebar, page kosong, slash menu, database list, feed, dan toggle, dalam mode terang.

- Sidebar kiri sekitar 240px, bisa dilipat dan diubah lebarnya.
- Konten terpusat, lebar sekitar 700px, judul besar tanpa border.
- Handle drag dan tombol tambah muncul saat hover.
- Font sistem, warna netral, garis tipis. Semua nilai jadi design token.
- Ikon memakai Lucide.

Verifikasi: bandingkan screenshot Playwright pada 1440x900 dengan acuan. Sertakan gambar acuan di prompt hanya untuk model yang bisa membaca gambar.

## 7. Non-fungsional

- Halaman terbuka di bawah 2 detik.
- Total RAM semua service di bawah 1,5 GB.
- Otorisasi diperiksa di setiap endpoint dan koneksi WebSocket.
- HTML dari markdown disanitasi.
- Backup database harian dan uji restore.

## 8. Alur kerja AI (Zoo Code dan 9router)

| Mode | Combo | Tugas | Keluaran |
| --- | --- | --- | --- |
| Architect | GPT 6 luna, GLM 5.4 | Desain, pecah task | `docs/architecture.md`, `docs/tasks.md` |
| Ask | GLM 5.3 | Tanya kode dan konsep | Jawaban, tanpa ubah file |
| Code | GLM 5.3 flash | Kerjakan satu task | Kode dan test |
| Debug | Deepseek v4 pro | Cari akar masalah | Perbaikan dan test regresi |

Aturan:

1. Simpan PRD ini sebagai `docs/PRD.md`; buat `AGENTS.md` berisi stack, perintah test, dan konvensi.
2. Satu task per sesi, satu commit per task, ukuran kecil.
3. Task selesai hanya jika test lulus.
4. Jika Code gagal dua kali, pindah ke Debug atau Architect.
5. Jangan kirim isi `.env` atau data pengguna ke model.

Prompt awal untuk Architect:

> Baca docs/PRD.md. Buat docs/architecture.md dan docs/tasks.md. Pecah per milestone menjadi task kecil dengan file terkait dan kriteria selesai. Jangan tulis kode dulu.

## 9. Milestone

Estimasi kasar untuk satu orang dibantu AI, belum teruji.

| Milestone | Isi | Estimasi |
| --- | --- | --- |
| M0 | Setup, Docker, auth, token desain | 3 hari |
| M1 | Sidebar, page, editor, toggle | 1 minggu |
| M2 | Realtime dan izin WebSocket | 1 minggu |
| M3 | Database, list view, feed view | 1,5 minggu |
| M4 | Markdown reader, edit tracking | 1 minggu |
| M5 | Samakan UI, test, deploy | 1 minggu |

## 10. Risiko

| Risiko | Penanganan |
| --- | --- |
| UI 1:1 makan waktu | Kunci hanya layar MVP |
| BlockNote sulit dibuat persis | Uji tema di M1 sebelum lanjut |
| Sinkron Yjs dan database meleset | Test dua klien di M2 |
| Kode AI tidak konsisten | AGENTS.md, test, review diff |
| Terlalu mirip merek Notion | Nama dan identitas sendiri |
