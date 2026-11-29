# C2 · B Restructure — pindahkan badge keluar dari foto

## Perubahan
Badge kategori tidak lagi mengambang di atas foto; ia pindah ke badan kartu
sebagai baris meta di atas nama gunung (latar pasir, teks hutan). Untuk hero detail,
judul diberi pita gradien bawah yang lebih pekat (`.detail-hero::after` 70%) sehingga
teks putih punya latar stabil. Tautan aksi memakai warna teks gelap + garis bawah.

## Sebelum → sesudah
```
SEBELUM                        SESUDAH
┌──────────────┐               ┌──────────────┐
│ [Gunung Tinggi] foto        │              foto             │
│              │               ├──────────────┤
│  Nama        │               │ GUNUNG TINGGI · 3.428 mdpl  │
└──────────────┘               │ Nama                        │
                               └──────────────┘
```

## Komponen & berkas
`pages/gunung.php`, `pages/detail-gunung.php`, `assets/css/style.css`
(`.gunung-card`, `.gunung-badge`, `.detail-hero`).

## Usaha & risiko
±1,5 jam. Mengubah komposisi kartu yang sudah disetujui pemilik (foto + badge di atas
foto). Risiko: identitas visual kartu berubah. Effort 2/5.
