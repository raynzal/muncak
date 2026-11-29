# C1: bilah admin meluber 60px di ponsel

## Problem
`.admin-bar .navbar` memaksa satu baris: brand + tag "Admin" + Menu + "Situs" + form
Keluar. Di 390px hasilnya `scrollWidth 450` vs `clientWidth 390` (pageScrollX 60) dan
tombol Keluar terpotong (`form.m-0` kanan=450). Terjadi di 8 halaman admin.

## Options considered
| Option | Idea | Weighted score (U / V / E) |
|---|---|---|
| A Minimal | bungkus baris + sembunyikan label di <576px | 48 / 42 / 46 |
| B Restructure | dua baris tetap: identitas, lalu aksi (Menu + Situs + Keluar) | 54 / 48 / 50 |
| C Convention | satu bilah tipis + satu menu untuk semua navigasi | 51 / 52 / 44 |

## Decision
**B**, dengan graft dari A: pada <576px label teks tombol sekunder ("Situs", "Keluar")
disembunyikan dan tinggal ikon ber-`aria-label`, sehingga baris kedua tetap muat.
Desktop ≥768px tidak berubah sama sekali (satu baris seperti sekarang).

## Why this is the best
- Against A: hanya menyembunyikan label membuat dua tombol jadi ikon tanpa teks di
  semua ukuran ponsel; B tetap memberi teks pada "Menu" (aksinya paling penting) dan
  hanya mengorbankan label sekunder lewat graft.
- Against C: memindahkan seluruh navigasi ke satu menu menambah satu klik untuk setiap
  perpindahan halaman di desktop, padahal desktop sudah baik.
- Norms: L6 (reflow, bukan overflow), I4 (target ≥44px), I6 (navigasi tetap terlihat).

## Implementation plan
1. `assets/css/style.css`: aturan `.admin-bar .navbar .container { flex-wrap: wrap }`,
   `.admin-bar-actions { flex: 1 1 100%; justify-content: space-between }` di
   `max-width: 767.98px`, dan `.admin-bar .btn-label { display: none }` di `max-width: 575.98px`.
2. `includes/navbar.php`: tambah kelas `admin-bar-actions`, bungkus label dalam
   `<span class="btn-label">`, lengkapi `aria-label`.
3. Tidak ada perubahan pada halaman lain.

## Test plan
- Pengukuran: `scrollWidth == clientWidth` di 8 halaman admin × 390/768.
- `button[type=submit]` (Keluar) `right ≤ innerWidth`.
- Ulang `layout-audit.js`, `pageScrollX` harus 0.
