"""Potong tangkapan layar ke bagian penting dan samakan rasio 1.9:1 untuk slide."""
from PIL import Image
import os

SUMBER = "C:/xampp/htdocs/muncak/docs/slide-shots/"
RASIO = 1.9
# kiri/kanan 120..1480 aman untuk semua halaman (kontainer mulai x=140)
POTONG = {
    "01-beranda.png":      (120, 0, 1480, 716),     # navbar + hero + statistik
    "03-cek-kuota.png":    (120, 0, 1480, 716),     # navbar + form + hasil
    "05-peta.png":         (120, 0, 1480, 716),     # navbar + peta + daftar
    "04-jalur.png":        (120, 0, 1480, 716),     # navbar + judul + tabel
    "admin-dashboard.png": (120, 0, 1480, 716),
    "admin-booking.png":   (120, 0, 1480, 716),
}

for nama, (kiri, atas, kanan, bawah) in POTONG.items():
    im = Image.open(SUMBER + nama).convert("RGB")
    lebar = min(kanan, im.width) - kiri
    tinggi = min(bawah, im.height) - atas
    if lebar / tinggi > RASIO:          # terlalu lebar -> sempitkan
        lebar = int(tinggi * RASIO)
        kiri = kiri + (min(kanan, im.width) - kiri - lebar) // 2
    else:                               # terlalu tinggi -> pendekkan
        tinggi = int(lebar / RASIO)
        atas = atas + (min(bawah, im.height) - atas - tinggi) // 2
    hasil = im.crop((kiri, atas, kiri + lebar, atas + tinggi))
    hasil = hasil.resize((im.width, int(im.width / RASIO)), Image.LANCZOS)
    keluar = SUMBER + "potong-" + nama
    hasil.save(keluar, optimize=True)
    print(f"{nama}: -> {hasil.size} ({os.path.getsize(keluar)//1024} KB)")
