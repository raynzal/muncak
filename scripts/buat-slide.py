from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN
from pptx.enum.shapes import MSO_SHAPE

HUTAN = RGBColor(0x0B, 0x1D, 0x12)
HUTAN2 = RGBColor(0x12, 0x28, 0x1A)
ORANGE = RGBColor(0xE8, 0x86, 0x2E)
ORANGE_GELAP = RGBColor(0xA9, 0x57, 0x0F)
PASIR = RGBColor(0xF6, 0xF4, 0xEE)
TINTA = RGBColor(0x16, 0x21, 0x1C)
ABU = RGBColor(0x5C, 0x6A, 0x63)
PUTIH = RGBColor(0xFF, 0xFF, 0xFF)
GARIS = RGBColor(0xE2, 0xDE, 0xD2)
FONT = "Segoe UI"

prs = Presentation()
prs.slide_width = Inches(13.333)
prs.slide_height = Inches(7.5)
kosong = prs.slide_layouts[6]
TOTAL = 9
SHOTS = "C:/xampp/htdocs/muncak/docs/slide-shots/"


def latar(slide, warna):
    bg = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, 0, 0, prs.slide_width, prs.slide_height)
    bg.fill.solid()
    bg.fill.fore_color.rgb = warna
    bg.line.fill.background()
    bg.shadow.inherit = False


def kotak(slide, kiri, atas, lebar, tinggi, warna, garis=None, radius=False):
    bentuk = MSO_SHAPE.ROUNDED_RECTANGLE if radius else MSO_SHAPE.RECTANGLE
    s = slide.shapes.add_shape(bentuk, Inches(kiri), Inches(atas), Inches(lebar), Inches(tinggi))
    s.fill.solid()
    s.fill.fore_color.rgb = warna
    if garis:
        s.line.color.rgb = garis
        s.line.width = Pt(1)
    else:
        s.line.fill.background()
    s.shadow.inherit = False
    if radius:
        s.adjustments[0] = 0.08
    return s


def teks(slide, kiri, atas, lebar, tinggi, isi, ukuran=18, warna=TINTA, tebal=False,
         rata=PP_ALIGN.LEFT, spasi=1.15):
    tb = slide.shapes.add_textbox(Inches(kiri), Inches(atas), Inches(lebar), Inches(tinggi))
    tf = tb.text_frame
    tf.word_wrap = True
    tf.margin_left = tf.margin_right = 0
    tf.margin_top = tf.margin_bottom = 0
    for i, baris in enumerate(isi if isinstance(isi, list) else [isi]):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.alignment = rata
        p.line_spacing = spasi
        r = p.add_run()
        r.text = baris
        r.font.size = Pt(ukuran)
        r.font.bold = tebal
        r.font.color.rgb = warna
        r.font.name = FONT
    return tb


def nomor(slide, n):
    teks(slide, 11.5, 6.9, 1.3, 0.4, "{0} / {1}".format(n, TOTAL), 11, ABU, rata=PP_ALIGN.RIGHT)


# 1 — judul
s = prs.slides.add_slide(kosong)
latar(s, HUTAN)
kotak(s, 0.9, 1.5, 0.12, 2.45, ORANGE)
teks(s, 1.35, 1.45, 8.6, 1.0, "MUNCAK", 60, PUTIH, tebal=True)
teks(s, 1.35, 2.62, 9.4, 1.3,
     ["Informasi wisata alam & pemesanan tiket pendakian gunung",
      "Jawa Tengah — PHP Native + MySQL, tanpa framework"], 18, RGBColor(0xD8, 0xD3, 0xC4))
teks(s, 1.35, 4.3, 9.6, 0.5,
     "15 gunung   ·   69 jalur   ·   42 jadwal kuota   ·   15 foto", 20, ORANGE, tebal=True)
teks(s, 1.35, 6.45, 9, 0.4,
     "Dibuat untuk expo  ·  berjalan di XAMPP & shared hosting", 12, RGBColor(0x9A, 0xA8, 0x9E))

# 2 — masalah
s = prs.slides.add_slide(kosong)
latar(s, PASIR)
teks(s, 0.9, 0.75, 9, 0.5, "MASALAH", 13, ORANGE_GELAP, tebal=True)
teks(s, 0.9, 1.15, 10.8, 1.0, "Calon pendaki harus ke basecamp hanya untuk tahu kuota", 32, TINTA, tebal=True)
kotak(s, 0.9, 2.45, 3.2, 0.05, ORANGE)
masalah = [
    ("Kuota tidak transparan", "Sisa tempat per tanggal baru diketahui setelah datang atau menelepon pengelola."),
    ("Informasi jalur tersebar", "Titik awal, status buka/tutup, dan persyaratan tersebar di banyak tempat."),
    ("Antrean & salah dokumen", "Pendaki datang tanpa KTP atau surat sehat, lalu pulang tanpa mendaki."),
]
for i, (judul, isi) in enumerate(masalah):
    x = 0.9 + i * 3.95
    kotak(s, x, 2.75, 3.6, 3.3, PUTIH, GARIS, radius=True)
    kotak(s, x, 2.75, 0.09, 3.3, ORANGE)
    teks(s, x + 0.35, 2.95, 3.0, 0.5, "0{0}".format(i + 1), 22, ORANGE, tebal=True)
    teks(s, x + 0.35, 3.45, 2.95, 0.9, judul, 16, TINTA, tebal=True)
    teks(s, x + 0.35, 4.3, 2.9, 1.6, isi, 12.5, ABU, spasi=1.3)
nomor(s, 2)

# 3 — solusi & alur
s = prs.slides.add_slide(kosong)
latar(s, HUTAN)
teks(s, 0.9, 0.7, 9, 0.5, "SOLUSI", 13, ORANGE, tebal=True)
teks(s, 0.9, 1.1, 11.6, 1.0, "Satu tempat: cek kuota, pesan, unggah dokumen, pantau status", 28, PUTIH, tebal=True)
langkah = [
    ("1", "Pilih gunung", "detail + jalur"),
    ("2", "Cek kuota", "sisa per tanggal"),
    ("3", "Isi peserta", "NIK + kontak darurat"),
    ("4", "Kode booking", "MNC-XXXXXXXX"),
    ("5", "Unggah dokumen", "KTP + surat sehat"),
]
for i, (no, judul, ket) in enumerate(langkah):
    x = 0.9 + i * 2.42
    kotak(s, x, 2.45, 2.15, 1.95, HUTAN2, RGBColor(0x24, 0x44, 0x30), radius=True)
    teks(s, x + 0.25, 2.6, 0.6, 0.4, no, 20, ORANGE, tebal=True)
    teks(s, x + 0.25, 3.05, 1.8, 0.5, judul, 14, PUTIH, tebal=True)
    teks(s, x + 0.25, 3.6, 1.8, 0.6, ket, 11, RGBColor(0xB9, 0xC4, 0xB9))
    if i < 4:
        teks(s, x + 2.17, 3.15, 0.25, 0.4, ">", 18, ORANGE)
teks(s, 0.9, 4.85, 11.6, 0.9,
     "Pengunjung tidak perlu ke basecamp untuk tahu sisa kuota — pengelola tetap memegang verifikasi akhir.",
     16, RGBColor(0xD8, 0xD3, 0xC4))
kotak(s, 0.9, 5.8, 11.5, 0.02, RGBColor(0x2A, 0x45, 0x33))
teks(s, 0.9, 6.0, 11.6, 0.8,
     "Penting: pemesanan di MUNCAK bukan izin masuk kawasan. SIMAKSI tetap dari pengelola taman nasional.",
     12, RGBColor(0x9A, 0xA8, 0x9E))
nomor(s, 3)

# 4 — fitur
s = prs.slides.add_slide(kosong)
latar(s, PASIR)
teks(s, 0.9, 0.7, 9, 0.5, "FITUR", 13, ORANGE_GELAP, tebal=True)
teks(s, 0.9, 1.1, 11, 0.9, "Untuk pendaki, dan untuk pengelola", 30, TINTA, tebal=True)
kolom = [
    ("Pengunjung", [
        "Daftar 15 gunung berfoto + 69 jalur: jarak, estimasi, status",
        "Peta sketsa dari koordinat asli, tanpa layanan peta eksternal",
        "Cek sisa kuota per tanggal, bisa disegarkan tanpa reload",
        "Pemesanan dengan data peserta lengkap + kode booking",
        "Unggah KTP & surat sehat, pantau status, batalkan sendiri",
    ]),
    ("Pengelola", [
        "Buka kuota per jalur & tanggal, pantau terpakai dan sisa",
        "Verifikasi booking dan dokumen: setujui, tolak, beri catatan",
        "Perbaiki data peserta bila ada salah ketik NIK",
        "Kelola gunung & jalur: foto, koordinat, buka/tutup",
        "Laporan per periode + ekspor CSV, dua peran admin",
    ]),
]
for i, (judul, butir) in enumerate(kolom):
    x = 0.9 + i * 6.1
    kotak(s, x, 2.15, 5.75, 4.2, PUTIH, GARIS, radius=True)
    kotak(s, x, 2.15, 5.75, 0.08, ORANGE)
    teks(s, x + 0.4, 2.4, 5.0, 0.5, judul, 19, TINTA, tebal=True)
    teks(s, x + 0.4, 2.98, 5.0, 3.1, ["–   " + b for b in butir], 12.5, ABU, spasi=1.55)
nomor(s, 4)

# 5 — tampilan pengunjung
def slide_gambar(judul_kecil, judul, gambar, catatan, gelap):
    s = prs.slides.add_slide(kosong)
    latar(s, HUTAN if gelap else PASIR)
    warna_label = ORANGE if gelap else ORANGE_GELAP
    warna_judul = PUTIH if gelap else TINTA
    warna_ket = RGBColor(0xC9, 0xD1, 0xC8) if gelap else ABU
    warna_kaki = RGBColor(0x9A, 0xA8, 0x9E) if gelap else ABU
    teks(s, 0.9, 0.62, 9, 0.45, judul_kecil, 13, warna_label, tebal=True)
    teks(s, 0.9, 0.98, 11.5, 0.7, judul, 28, warna_judul, tebal=True)
    lebar = 5.75
    tinggi = lebar / 1.9
    for i, (berkas, ket) in enumerate(gambar):
        x = 0.9 + i * (lebar + 0.13)
        pic = s.shapes.add_picture(SHOTS + berkas, Inches(x), Inches(1.92), width=Inches(lebar))
        pic.line.color.rgb = RGBColor(0x2A, 0x45, 0x33) if gelap else GARIS
        pic.line.width = Pt(1)
        teks(s, x, 1.92 + tinggi + 0.14, lebar, 0.55, ket, 11, warna_ket, spasi=1.25)
    teks(s, 0.9, 6.9, 11.5, 0.4, catatan, 11, warna_kaki)
    return s


s = slide_gambar(
    "TAMPILAN PENGUNJUNG", "Yang dilihat calon pendaki",
    [("potong-01-beranda.png", "Beranda: foto parallax, statistik langsung dari database"),
     ("potong-03-cek-kuota.png", "Cek kuota: pilih jalur & tanggal, sisa tempat langsung tampil")],
    "Semua halaman berjalan di XAMPP tanpa layanan pihak ketiga.", True)
nomor(s, 5)

# 6 — peta & jalur
s = slide_gambar(
    "TAMPILAN PENGUNJUNG", "Peta sebaran dan data jalur",
    [("potong-05-peta.png", "Peta sketsa dari koordinat asli, penanda bernomor anti-tumpuk"),
     ("potong-04-jalur.png", "Tabel 69 jalur: titik awal, jarak, estimasi, status")],
    "Tanpa layanan peta eksternal, jadi tetap tampil di koneksi lambat dan shared hosting.", True)
nomor(s, 6)

# 7 — panel pengelola
s = slide_gambar(
    "PANEL PENGELOLA", "Verifikasi booking dan dokumen",
    [("potong-admin-dashboard.png", "Dashboard: ringkasan data, pemesanan menunggu"),
     ("potong-admin-booking.png", "Booking: status berjenjang, pencarian, saringan")],
    "Hanya bisa diakses setelah login; dua peran: superadmin (data induk) dan admin (verifikasi).", False)
nomor(s, 7)

# 7 — sistem
s = prs.slides.add_slide(kosong)
latar(s, PUTIH)
teks(s, 0.9, 0.7, 9, 0.5, "SISTEM", 13, ORANGE_GELAP, tebal=True)
teks(s, 0.9, 1.1, 11.2, 0.9, "Kuota tidak bisa ditembus atau dikarang", 30, TINTA, tebal=True)
poin = [
    ("Anti over-booking", "Transaksi database dengan kunci baris (SELECT ... FOR UPDATE)."),
    ("Kuota dari data nyata", "Dihitung dari peserta booking aktif, bukan penghitung manual."),
    ("Kedaluwarsa 24 jam", "Booking tanpa verifikasi otomatis melepas slot."),
    ("Batas per email", "Maksimal 2 pemesanan aktif dan jeda 45 detik."),
    ("Dokumen wajib", "Konfirmasi ditolak bila KTP/surat sehat belum masuk."),
    ("Login dibatasi", "5 gagal jadi 5 menit, 10 gagal jadi 30 menit, per akun + IP."),
]
for i, (judul, isi) in enumerate(poin):
    x = 0.9 + (i % 3) * 3.95
    y = 2.2 + (i // 3) * 2.0
    kotak(s, x, y, 3.6, 1.7, PASIR, GARIS, radius=True)
    teks(s, x + 0.3, y + 0.22, 3.0, 0.4, judul, 14, TINTA, tebal=True)
    teks(s, x + 0.3, y + 0.68, 3.0, 0.9, isi, 11, ABU, spasi=1.3)
teks(s, 0.9, 6.45, 11.6, 0.5,
     "Plus: CSRF di setiap formulir, escaping output, unggahan divalidasi, dokumen tidak bisa diakses publik.",
     12, ABU)
nomor(s, 8)

# 9 — penutup
s = prs.slides.add_slide(kosong)
latar(s, HUTAN)
kotak(s, 0.9, 1.5, 0.12, 1.8, ORANGE)
teks(s, 1.35, 1.45, 10.5, 0.9, "Siap dicoba", 42, PUTIH, tebal=True)
teks(s, 1.35, 2.35, 10.6, 1.2,
     ["Data 15 gunung & 69 jalur sudah terisi, 42 jadwal kuota terbuka,",
      "dan akun admin siap untuk simulasi pemesanan."], 16, RGBColor(0xD8, 0xD3, 0xC4))
siap = [
    ("Sudah ada", ["Info gunung & jalur", "Peta sketsa", "Cek kuota", "Pemesanan + dokumen", "Panel admin + laporan"]),
    ("Belum ada", ["Pembayaran online", "Email otomatis", "Penerbitan SIMAKSI", "Riwayat status booking", "Uji di hosting"]),
]
for i, (judul, butir) in enumerate(siap):
    x = 1.35 + i * 5.6
    warna = ORANGE if i == 0 else RGBColor(0x8A, 0x9A, 0x8F)
    teks(s, x, 3.95, 4.8, 0.4, judul.upper(), 12, warna, tebal=True)
    teks(s, x, 4.35, 4.8, 1.9, ["–   " + b for b in butir], 13, RGBColor(0xC9, 0xD1, 0xC8), spasi=1.5)
teks(s, 1.35, 6.6, 10.5, 0.5, "MUNCAK  ·  Informasi & Pemesanan Pendakian Gunung",
     12, RGBColor(0x9A, 0xA8, 0x9E))
nomor(s, 9)

prs.save("C:/xampp/htdocs/muncak/slides-muncak.pptx")
print("tersimpan")
