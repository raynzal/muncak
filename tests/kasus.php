<?php
/**
 * MUNCAK — Kasus pengujian.
 *
 * Semua kasus bebas database: hanya memanggil fungsi murni di
 * includes/functions.php, ditambah pemeriksaan statis berkas PHP.
 * Kasus yang butuh MySQL sengaja tidak ada di sini (lihat docs/pengujian.md).
 */

// ---------------------------------------------------------------------------
// Escape & util teks
// ---------------------------------------------------------------------------

uji('e() meng-escape tag dan kutip', function (): void {
    pastikan_sama('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', e('<b>"x"</b>'));
    pastikan_sama('&amp;amp;', e('&amp;'));
});

uji('slugify() menormalkan teks', function (): void {
    pastikan_sama('gunung-prau', slugify('Gunung Prau'));
    pastikan_sama('jalur-candi-3', slugify('  Jalur Candi #3  '));
    pastikan_sama('', slugify('---'));
});

uji('csv_aman() menolak formula spreadsheet', function (): void {
    pastikan_sama("'=1+1", csv_aman('=1+1'));
    pastikan_sama("'+62", csv_aman('+62'));
    pastikan_sama("'-5", csv_aman('-5'));
    pastikan_sama("'@cmd", csv_aman('@cmd'));
    pastikan_sama('biasa', csv_aman('biasa'));
    pastikan_sama('', csv_aman(''));
});

uji('tanggal_indo() memformat dan menoleransi input salah', function (): void {
    pastikan_sama('26 Nov 2026', tanggal_indo('2026-11-26'));
    pastikan_sama('Kam, 26 Nov 2026', tanggal_indo('2026-11-26', true));
    pastikan_sama('-', tanggal_indo(null));
    pastikan_sama('-', tanggal_indo('0000-00-00'));
    pastikan_sama('-', tanggal_indo('bukan-tanggal'));
});

uji('rupiah() memformat nominal', function (): void {
    pastikan_sama('Rp 75.000', rupiah(75000));
    pastikan_sama('belum ditetapkan', rupiah(null));
});

// ---------------------------------------------------------------------------
// Status booking
// ---------------------------------------------------------------------------

uji('label & badge status booking lengkap', function (): void {
    foreach (['menunggu', 'dikonfirmasi', 'selesai', 'ditolak', 'dibatalkan', 'kedaluwarsa'] as $s) {
        pastikan(label_status_booking($s) !== '-', 'label kosong untuk ' . $s);
        pastikan(badge_status_booking($s) !== '', 'badge kosong untuk ' . $s);
    }

    pastikan_sama('tidak-ada', label_status_booking('tidak-ada'));
    pastikan_sama('-', label_status_booking(null));
});

uji('booking_boleh_transisi() hanya mengizinkan jalur sah', function (): void {
    pastikan(booking_boleh_transisi('menunggu', 'dikonfirmasi'));
    pastikan(booking_boleh_transisi('menunggu', 'ditolak'));
    pastikan(booking_boleh_transisi('dikonfirmasi', 'selesai'));
    pastikan(!booking_boleh_transisi('selesai', 'menunggu'), 'status final tidak boleh mundur');
    pastikan(!booking_boleh_transisi('ditolak', 'dikonfirmasi'), 'penolakan tidak boleh dibalik');
    pastikan(!booking_boleh_transisi('menunggu', 'selesai'), 'lompat status tidak boleh');
});

uji('booking_status_berikut() konsisten dengan aturan transisi', function (): void {
    $dariMenunggu = booking_status_berikut('menunggu');
    pastikan(isset($dariMenunggu['dikonfirmasi']), 'dikonfirmasi harus tersedia');
    pastikan(!isset($dariMenunggu['menunggu']), 'status sendiri tidak boleh jadi tujuan');

    foreach (['selesai', 'ditolak', 'dibatalkan', 'kedaluwarsa'] as $final) {
        pastikan_sama([], booking_status_berikut($final), 'status ' . $final . ' harus final');
    }
});

uji('sql_menahan_kuota() memuat aturan tunggu & alias', function (): void {
    $sql = sql_menahan_kuota();
    pastikan_mengandung("status IN ('dikonfirmasi','selesai')", $sql);
    pastikan_mengandung('INTERVAL ' . BATAS_TUNGGU_JAM, $sql);
    pastikan(str_contains(sql_menahan_kuota('b.'), 'b.created_at'));
});

uji('label_aktor_status() menyebut pelaku', function (): void {
    pastikan_sama('Pemesan', label_aktor_status('pemesan'));
    pastikan_sama('Sistem', label_aktor_status('sistem'));
    pastikan_mengandung('Admin', label_aktor_status('admin'));
    pastikan_mengandung('Budi', label_aktor_status('admin', 'Budi'));
});

// ---------------------------------------------------------------------------
// Pembayaran
// ---------------------------------------------------------------------------

uji('pembayaran_siap() menolak rekening contoh', function (): void {
    // Konfigurasi bawaan masih berawalan "ISI-" sehingga belum siap dipakai.
    $siap = pembayaran_siap();
    $adaNomorContoh = false;

    foreach (PEMBAYARAN_REKENING as $rek) {
        if (str_starts_with((string) $rek['nomor'], 'ISI-')) {
            $adaNomorContoh = true;
        }
    }

    if ($adaNomorContoh && PEMBAYARAN_QRIS_LABEL === '') {
        pastikan(!$siap, 'rekening contoh tidak boleh dianggap siap');
    }
});

uji('nominal_pembayaran() menghormati nominal belum ditetapkan', function (): void {
    if ((int) PEMBAYARAN_NOMINAL_PER_ORANG === 0) {
        pastikan_sama(null, nominal_pembayaran(3));
    } else {
        pastikan_sama(
            (int) PEMBAYARAN_NOMINAL_PER_ORANG * 3,
            nominal_pembayaran(3)
        );
    }
});

uji('label & badge status pembayaran', function (): void {
    foreach (['menunggu', 'diterima', 'ditolak', null] as $s) {
        pastikan(label_status_pembayaran($s) !== '', 'label pembayaran kosong');
        pastikan(badge_status_pembayaran($s) !== '', 'badge pembayaran kosong');
    }
});

uji('pembayaran_batas() dan pembayaran_terlambat()', function (): void {
    pastikan_sama(null, pembayaran_batas(null));

    $lama = ['created_at' => date('Y-m-d H:i:s', time() - ((int) PEMBAYARAN_BATAS_JAM + 1) * 3600)];
    $baru = ['created_at' => date('Y-m-d H:i:s')];

    pastikan(pembayaran_terlambat($lama, null), 'booking lewat batas harus terlambat');
    pastikan(!pembayaran_terlambat($baru, null), 'booking baru belum terlambat');
    pastikan(
        !pembayaran_terlambat($lama, ['status' => 'diterima']),
        'pembayaran diterima tidak lagi terlambat'
    );
});

// ---------------------------------------------------------------------------
// Notifikasi wa.me (tanpa API)
// ---------------------------------------------------------------------------

uji('wa_tautan() menormalkan nomor Indonesia', function (): void {
    pastikan_sama('https://wa.me/6281234567890', wa_tautan('0812-3456-7890'));
    pastikan_sama('https://wa.me/6281234567890', wa_tautan('+62 812 3456 7890'));
    pastikan_sama('https://wa.me/6281234567890', wa_tautan('81234567890'));
    pastikan_sama(null, wa_tautan('12345'));
    pastikan_sama(null, wa_tautan(null));
    pastikan_sama(null, wa_tautan(''));
});

uji('wa_tautan() menyandikan pesan', function (): void {
    $url = wa_tautan('081234567890', 'Halo, kode MNC-ABC123');
    pastikan($url !== null, 'URL tidak terbentuk');
    pastikan_mengandung('?text=', (string) $url);
    pastikan(!str_contains((string) $url, ' '), 'spasi harus tersandi');
});

uji('wa_pesan_booking() memuat ringkasan pemesanan', function (): void {
    $pesan = wa_pesan_booking([
        'kode_booking'   => 'MNC-ABC23456',
        'gunung_nama'    => 'Merbabu',
        'jalur_nama'     => 'Suwanting',
        'tanggal'        => '2026-11-26',
        'jumlah_peserta' => 2,
        'status'         => 'menunggu',
        'nomor_simaksi'  => 'SIM-001',
    ]);

    pastikan_mengandung('MNC-ABC23456', $pesan);
    pastikan_mengandung('Merbabu', $pesan);
    pastikan_mengandung('26 Nov 2026', $pesan);
    pastikan_mengandung('SIM-001', $pesan);
    pastikan_mengandung('Menunggu Verifikasi', $pesan);
});

// ---------------------------------------------------------------------------
// Pembatasan laju (menulis ke storage/rate, lalu dibersihkan)
// ---------------------------------------------------------------------------

uji('ratelimit() memblokir setelah batas terlampaui', function (): void {
    $kunci = 'uji|' . bin2hex(random_bytes(8));
    $aturan = ['maks' => 2, 'jendela' => 60, 'kunci' => 60];

    pastikan_sama(0, ratelimit($kunci, $aturan), 'permintaan pertama harus lolos');
    pastikan_sama(0, ratelimit($kunci, $aturan), 'permintaan kedua harus lolos');
    pastikan(ratelimit($kunci, $aturan) > 0, 'permintaan ketiga harus diblokir');

    $dasar = rate_dir() . '/' . hash('sha256', $kunci);
    @unlink($dasar . '.json');
    @unlink($dasar . '.lock');
});

uji('rate_pesan() memberi jeda yang terbaca', function (): void {
    pastikan_mengandung('Coba lagi dalam', rate_pesan(90));
    pastikan_mengandung('1 menit', rate_pesan(10));
});

// ---------------------------------------------------------------------------
// Pemeriksaan statis berkas (tanpa mengeksekusi request)
// ---------------------------------------------------------------------------

uji('semua proses POST memakai CSRF', function (): void {
    foreach (berkas_php('proses') as $nama => $isi) {
        pastikan_mengandung('includes/functions.php', $isi, $nama);

        $menanganiPost = str_contains($isi, 'is_post()')
            || str_contains($isi, '$_POST')
            || str_contains($isi, 'csrf_require()');

        if ($menanganiPost) {
            pastikan_mengandung('csrf_require()', $isi, $nama);
        } else {
            // Endpoint baca-saja (mis. cek-kuota) wajib menolak metode selain GET.
            pastikan(
                str_contains($isi, 'REQUEST_METHOD'),
                $nama . ': endpoint non-POST harus memeriksa metode request'
            );
        }
    }
});

uji('halaman admin memasang gerbang login', function (): void {
    // login: gerbangnya sendiri. logout: hanya POST+CSRF. index: stub redirect
    // ke dashboard yang tetap digerbangi require_admin().
    // reset-password.php: justru untuk admin yang tidak bisa masuk — gerbangnya
    // adalah token sekali pakai di storage/reset/ (diperiksa di uji terpisah).
    $kecuali = ['admin/login.php', 'admin/logout.php', 'admin/index.php', 'admin/reset-password.php'];

    foreach (berkas_php('admin') as $nama => $isi) {
        if (in_array($nama, $kecuali, true)) {
            continue;
        }

        pastikan(
            str_contains($isi, 'require_admin()') || str_contains($isi, "require_role('"),
            $nama . ': tidak ada require_admin()/require_role()'
        );
    }

    // Stub index admin tidak boleh membuka halaman tanpa gerbang.
    $index = (string) file_get_contents(dirname(__DIR__) . '/admin/index.php');
    pastikan_mengandung("redirect('admin/dashboard.php')", $index, 'admin/index.php');
});

uji('setiap form POST punya token CSRF', function (): void {
    $folder = ['', 'pages', 'admin', 'proses', 'includes'];

    foreach ($folder as $f) {
        foreach (berkas_php($f) as $nama => $isi) {
            $jumlahForm = substr_count(strtolower($isi), 'method="post"');
            $jumlahCsrf = substr_count($isi, 'csrf_field()');

            pastikan(
                $jumlahCsrf >= $jumlahForm,
                $nama . ': ' . $jumlahForm . ' form POST, hanya ' . $jumlahCsrf . ' token CSRF'
            );
        }
    }
});

uji('folder unggahan terlindungi .htaccess', function (): void {
    foreach (['uploads/dokumen-pendaki', 'uploads/bukti-bayar', 'storage/login', 'storage/rate', 'storage/reset'] as $folder) {
        $berkas = dirname(__DIR__) . '/' . $folder . '/.htaccess';
        pastikan(is_file($berkas), $folder . '/.htaccess tidak ada');
        pastikan_mengandung('Deny from all', (string) file_get_contents($berkas), $folder);
    }
});

uji('halaman publik memuat bootstrap aplikasi', function (): void {
    foreach (berkas_php('pages') as $nama => $isi) {
        pastikan_mengandung('includes/functions.php', $isi, $nama);
    }
});

uji('skema database memuat tabel fitur tambahan', function (): void {
    $skema = (string) file_get_contents(dirname(__DIR__) . '/database/schema.sql');

    pastikan_mengandung('CREATE TABLE pembayaran', $skema);
    pastikan_mengandung('CREATE TABLE booking_status_log', $skema);
    pastikan_mengandung('nomor_simaksi', $skema);
});

uji('ekspor laporan memuat pembayaran & SIMAKSI', function (): void {
    $laporan = (string) file_get_contents(dirname(__DIR__) . '/admin/laporan.php');

    pastikan_mengandung('LEFT JOIN pembayaran', $laporan, 'CSV harus menyertakan pembayaran');
    pastikan_mengandung('Nomor SIMAKSI', $laporan, 'kolom SIMAKSI');
    pastikan_mengandung('Status Bayar', $laporan, 'kolom status bayar');
    pastikan_mengandung('Metode Bayar', $laporan, 'kolom metode bayar');
    pastikan_mengandung('csv_aman', $laporan, 'CSV wajib lewat csv_aman()');
    pastikan_mengandung('SELECT 1 FROM pembayaran LIMIT 1', $laporan, 'deteksi migrasi belum diimpor');
});

uji('migrasi memakai IF NOT EXISTS (aman diulang)', function (): void {
    $migrasi = (string) file_get_contents(dirname(__DIR__) . '/database/migrasi-fitur-tambahan.sql');

    pastikan_mengandung('CREATE TABLE IF NOT EXISTS pembayaran', $migrasi);
    pastikan_mengandung('CREATE TABLE IF NOT EXISTS booking_status_log', $migrasi);
});

// ---------------------------------------------------------------------------
// Akun pendaki & ulasan
// ---------------------------------------------------------------------------

uji('akun pendaki memakai password_hash & prepared statement', function (): void {
    $berkas = (string) file_get_contents(dirname(__DIR__) . '/includes/pengguna.php');

    pastikan_mengandung('password_hash(', $berkas, 'wajib hash password');
    pastikan_mengandung('password_verify(', $berkas, 'wajib verifikasi hash');
    pastikan_mengandung('session_secure_rotate()', $berkas, 'rotasi sesi setelah masuk');
    pastikan(
        substr_count($berkas, 'prepare(') >= 6,
        'query akun pendaki harus prepared statement'
    );
});

uji('ulasan hanya dari pesanan selesai/dikonfirmasi', function (): void {
    $ulasan = (string) file_get_contents(dirname(__DIR__) . '/includes/ulasan.php');

    pastikan_mengandung('ULASAN_STATUS_BOLEH', $ulasan);
    pastikan_mengandung('b.tanggal <= CURDATE()', $ulasan, 'tanggal pendakian harus sudah lewat');
    pastikan_mengandung('u.id IS NULL', $ulasan, 'cegah ulasan ganda');
    pastikan_mengandung('ulasan_sinkron_rating', $ulasan, 'rating gunung wajib disinkronkan');
});

uji('halaman akun & tiket dijaga gerbang sesi', function (): void {
    $akun  = (string) file_get_contents(dirname(__DIR__) . '/pages/akun.php');
    $tiket = (string) file_get_contents(dirname(__DIR__) . '/pages/tiket.php');

    pastikan_mengandung('pengguna_require()', $akun);
    pastikan_mengandung("akses_booking", $tiket, 'tiket wajib memakai penanda sesi');
});

uji('skema & migrasi memuat tabel akun pendaki dan ulasan', function (): void {
    $skema   = (string) file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    $migrasi = (string) file_get_contents(dirname(__DIR__) . '/database/migrasi-akun-ulasan.sql');

    foreach (['CREATE TABLE pengguna', 'CREATE TABLE ulasan', 'pengguna_id'] as $jarum) {
        pastikan_mengandung($jarum, $skema, 'skema');
    }

    pastikan_mengandung('CREATE TABLE IF NOT EXISTS pengguna', $migrasi);
    pastikan_mengandung('CREATE TABLE IF NOT EXISTS ulasan', $migrasi);
    pastikan_mengandung('ADD COLUMN pengguna_id', $migrasi);
});

uji('bintang_html() menghasilkan lima ikon', function (): void {
    pastikan_sama(5, substr_count(bintang_html(3), 'ri-star-'));
    pastikan_sama(3, substr_count(bintang_html(3), 'ri-star-fill'));
    pastikan_sama(2, substr_count(bintang_html(3), 'ri-star-line'));
    pastikan_mengandung('aria-label', bintang_html(4), 'rating butuh label aksesibel');
});

uji('QR tiket dimuat dari pustaka lokal (tanpa CDN)', function (): void {
    $tiket = (string) file_get_contents(dirname(__DIR__) . '/pages/tiket.php');

    pastikan_mengandung('assets/vendor/qrcode/qrcode.js', $tiket);
    pastikan(is_file(dirname(__DIR__) . '/assets/vendor/qrcode/qrcode.js'), 'pustaka QR tidak ada');
    pastikan(
        !str_contains($tiket, 'http://') && !str_contains($tiket, 'https://cdn'),
        'tiket tidak boleh memuat pustaka dari luar'
    );
});

// ---------------------------------------------------------------------------
// Tahap admin lanjutan & FAQ
// ---------------------------------------------------------------------------

uji('kuota rentang menjaga batas peserta terdaftar', function (): void {
    $kuota = (string) file_get_contents(dirname(__DIR__) . '/admin/kuota.php');

    pastikan_mengandung("aksi === 'rentang'", $kuota);
    pastikan_mengandung('FOR UPDATE', $kuota, 'rentang menimpa wajib mengunci baris');
    pastikan_mengandung('lebih kecil dari peserta terdaftar', $kuota);
    pastikan_mengandung('62 hari', $kuota);
});

uji('aksi massal dibatasi dan hanya untuk status menunggu', function (): void {
    $dok = (string) file_get_contents(dirname(__DIR__) . '/admin/dokumen.php');
    $byr = (string) file_get_contents(dirname(__DIR__) . '/admin/pembayaran.php');

    pastikan_mengandung("status = 'disetujui'", $dok);
    pastikan_mengandung("AND status = 'menunggu'", $dok);
    pastikan_mengandung("status = 'diterima'", $byr);
    pastikan_mengandung("AND status = 'menunggu' AND bukti_file IS NOT NULL", $byr);
    pastikan_mengandung('data-massal', $dok);
    pastikan_mengandung('data-massal', $byr);
});

uji('halaman riwayat status dijaga gerbang admin', function (): void {
    $log = (string) file_get_contents(dirname(__DIR__) . '/admin/log.php');

    pastikan_mengandung('require_admin()', $log);
    pastikan_mengandung('booking_status_log', $log);
});

uji('laporan memuat grafik tren tanpa pustaka luar', function (): void {
    $lap = (string) file_get_contents(dirname(__DIR__) . '/admin/laporan.php');

    pastikan_mengandung('tren-chart', $lap);
    pastikan(!str_contains($lap, 'chart.js'), 'tidak boleh menambah pustaka grafik');
});

uji('panduan memuat FAQ dan tetap tanpa kontak hardcode', function (): void {
    $panduan = (string) file_get_contents(dirname(__DIR__) . '/pages/panduan-booking.php');

    pastikan_mengandung('accordion-faq', $panduan);
    pastikan_mengandung('Pertanyaan yang sering diajukan', $panduan);
    pastikan_mengandung('KONTAK_WA_ADMIN', $panduan);
});

// ---------------------------------------------------------------------------
// Penolakan massal, grafik dashboard, pembersihan state
// ---------------------------------------------------------------------------

uji('penolakan massal mewajibkan alasan', function (): void {
    $dok = (string) file_get_contents(dirname(__DIR__) . '/admin/dokumen.php');
    $byr = (string) file_get_contents(dirname(__DIR__) . '/admin/pembayaran.php');

    pastikan_mengandung('massal_tolak', $dok);
    pastikan_mengandung('Alasan penolakan wajib diisi', $dok);
    pastikan_mengandung("SET status = 'ditolak', catatan_admin = ?", $dok);

    pastikan_mengandung('massal_tolak', $byr);
    pastikan_mengandung('Alasan penolakan wajib diisi', $byr);
    pastikan_mengandung("SET status = 'ditolak', catatan_admin = ?", $byr);
});

uji('pembersihan state runtime hanya menghapus berkas lama', function (): void {
    $fungsi = (string) file_get_contents(dirname(__DIR__) . '/includes/functions.php');
    $akun   = (string) file_get_contents(dirname(__DIR__) . '/admin/akun.php');

    pastikan_mengandung('function state_runtime_bersihkan', $fungsi);
    pastikan_mengandung('filemtime($berkas) < $batas', $fungsi);
    pastikan_mengandung('bersihkan_state', $akun);
    pastikan_mengandung('csrf_field()', $akun);
});

uji('dashboard memuat grafik tren ringkas', function (): void {
    $dash = (string) file_get_contents(dirname(__DIR__) . '/admin/dashboard.php');

    pastikan_mengandung('tren-chart--ringkas', $dash);
    pastikan_mengandung('Booking 14 hari terakhir', $dash);
});

// ---------------------------------------------------------------------------
// Polish UI/UX & checklist dokumen
// ---------------------------------------------------------------------------

uji('flash tampil sebagai toast yang aksesibel', function (): void {
    $header = (string) file_get_contents(dirname(__DIR__) . '/includes/header.php');
    $js     = (string) file_get_contents(dirname(__DIR__) . '/assets/js/script.js');
    $css    = (string) file_get_contents(dirname(__DIR__) . '/assets/css/style.css');

    pastikan_mengandung('toast-muncak', $header);
    pastikan_mengandung('data-toast', $header);
    pastikan_mengandung('aria-live', $header, 'toast butuh pengumuman pembaca layar');
    pastikan_mengandung('data-toast-tutup', $header);
    pastikan_mengandung('[data-toast]', $js);
    pastikan_mengandung('.toast-muncak', $css);
});

uji('status memuat & skeleton tersedia', function (): void {
    $js  = (string) file_get_contents(dirname(__DIR__) . '/assets/js/script.js');
    $css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/style.css');

    pastikan_mengandung('is-memuat', $js);
    pastikan_mengandung('skeleton-teks', $js);
    pastikan_mengandung('aria-busy', $js);
    pastikan_mengandung('prefers-reduced-motion', $css);
    pastikan_mengandung('.btn.is-memuat', $css);
});

uji('booking punya bar aksi lengket mobile dan sinkron jumlah peserta', function (): void {
    $booking = (string) file_get_contents(dirname(__DIR__) . '/pages/booking.php');
    $css     = (string) file_get_contents(dirname(__DIR__) . '/assets/css/style.css');

    pastikan_mengandung('bar-aksi-lengket', $booking);
    pastikan_mengandung('hitungPesertaLengket', $booking);
    pastikan_mengandung('page-booking', $booking);
    pastikan_mengandung('body.page-booking', $css);
});

uji('tabel admin memakai filter bar dan empty state seragam', function (): void {
    foreach (['gunung', 'jalur', 'kuota'] as $nama) {
        $isi = (string) file_get_contents(dirname(__DIR__) . '/admin/' . $nama . '.php');
        pastikan_mengandung('filter-bar', $isi, $nama);
    }

    $pembayaran = (string) file_get_contents(dirname(__DIR__) . '/admin/pembayaran.php');
    pastikan_mengandung('empty-state', $pembayaran);
});

uji('checklist dokumen wajib dipakai di akun & konfirmasi', function (): void {
    $fungsi      = (string) file_get_contents(dirname(__DIR__) . '/includes/functions.php');
    $akun        = (string) file_get_contents(dirname(__DIR__) . '/pages/akun.php');
    $konfirmasi  = (string) file_get_contents(dirname(__DIR__) . '/pages/konfirmasi.php');

    pastikan_mengandung('function dokumen_checklist_wajib', $fungsi);
    pastikan_mengandung('dokumen_checklist_wajib(', $akun);
    pastikan_mengandung('dokumen_wajib_kurang(', $konfirmasi);
});

uji('checklist dokumen melaporkan status yang benar', function (): void {
    $hasil = dokumen_checklist_wajib([
        ['jenis' => 'ktp', 'status' => 'disetujui'],
        ['jenis' => 'surat_sehat', 'status' => 'menunggu'],
        ['jenis' => 'surat_sehat', 'status' => 'ditolak'],
    ]);

    pastikan_sama('disetujui', $hasil['ktp']['status']);
    pastikan_sama('menunggu', $hasil['surat_sehat']['status'], 'menunggu menang atas ditolak');
    pastikan_sama('belum', $hasil['surat_izin']['status']);
    pastikan_sama(3, count($hasil));
});

// ---------------------------------------------------------------------------
// Aksi massal booking, kelola admin, reset password
// ---------------------------------------------------------------------------

uji('aksi massal booking menjaga aturan yang sama dengan aksi tunggal', function (): void {
    $booking = (string) file_get_contents(dirname(__DIR__) . '/admin/booking.php');

    pastikan_mengandung("'massal_konfirmasi', 'massal_tolak', 'massal_selesai'", $booking);
    pastikan_mengandung('booking_boleh_transisi((string) $b[\'status\'], $tujuan)', $booking);
    pastikan_mengandung('dokumen_wajib_kurang($pdo, $idB)', $booking, 'konfirmasi massal wajib cek dokumen');
    pastikan_mengandung('Alasan penolakan wajib diisi', $booking);
    pastikan_mengandung("(string) \$b['tanggal'] > date('Y-m-d')", $booking, 'selesai massal cek tanggal');
    pastikan_mengandung('riwayat_status_catat(', $booking);
    pastikan_mengandung('FOR UPDATE', $booking);
});

uji('kelola admin khusus superadmin dan menjaga superadmin terakhir', function (): void {
    $kelola = (string) file_get_contents(dirname(__DIR__) . '/admin/kelola-admin.php');

    pastikan_mengandung("require_role('superadmin')", $kelola);
    pastikan_mengandung('jumlah_superadmin_aktif', $kelola);
    pastikan_mengandung('minimal satu superadmin aktif', $kelola);
    pastikan_mengandung('Tidak bisa menonaktifkan akunmu sendiri', $kelola);
    pastikan_mengandung('tidak bisa diubah', $kelola);
    pastikan_mengandung('password_hash(', $kelola);
    pastikan_mengandung('admin_reset_buat(', $kelola);
});

uji('reset password admin memakai token sekali pakai', function (): void {
    $token = admin_reset_buat(7, 60);
    $info  = admin_reset_cari($token);

    pastikan($info !== null, 'token baru harus ditemukan');
    pastikan_sama(7, $info['admin_id']);
    pastikan(admin_reset_cari(str_repeat('a', 64)) === null, 'token tak dikenal harus ditolak');
    pastikan(admin_reset_cari('bukan-token') === null, 'token tidak berformat harus ditolak');

    admin_reset_hapus($token);
    pastikan(admin_reset_cari($token) === null, 'token yang dihapus tidak boleh berlaku lagi');

    // Tautan reset tidak boleh membocorkan token di nama berkas.
    $berkas = admin_reset_dir() . '/' . hash('sha256', $token) . '.json';
    pastikan(!is_file($berkas), 'berkas token harus sudah terhapus');
});

uji('halaman reset password dijaga token, bukan sesi', function (): void {
    $reset = (string) file_get_contents(dirname(__DIR__) . '/admin/reset-password.php');

    pastikan_mengandung('admin_reset_cari($token)', $reset);
    pastikan_mengandung('admin_reset_hapus($token)', $reset);
    pastikan_mengandung('csrf_require()', $reset);
    pastikan_mengandung('RATE_RESET', $reset);
    pastikan(!str_contains($reset, 'require_admin()'), 'reset harus bisa dibuka tanpa login');
});

// ---------------------------------------------------------------------------
// Promo mitra sewa perlengkapan
// ---------------------------------------------------------------------------

uji('mitra sewa perlengkapan: data valid & tautan luar aman', function (): void {
    $mitra = mitra_camping();

    pastikan($mitra !== null, 'config/mitra.php harus aktif & URL https');
    pastikan(str_starts_with((string) $mitra['url'], 'https://'), 'URL mitra wajib https');
    pastikan(!empty($mitra['item']), 'daftar item tidak boleh kosong');
    pastikan(str_starts_with((string) $mitra['wa'], 'https://wa.me/'), 'tautan WA wajib https://wa.me/');

    foreach ($mitra['item'] as $item) {
        pastikan(!empty($item['nama']) && (int) $item['harga'] > 0, 'item harus punya nama & harga');
    }
});

uji('promo mitra hanya tautan keluar, tanpa aset atau API dari domain mitra', function (): void {
    $partial = (string) file_get_contents(dirname(__DIR__) . '/includes/promo-mitra.php');
    $fungsi  = (string) file_get_contents(dirname(__DIR__) . '/includes/functions.php');
    $config  = (string) file_get_contents(dirname(__DIR__) . '/config/mitra.php');

    pastikan_mengandung('rel="noopener noreferrer sponsored"', $partial);
    pastikan_mengandung('target="_blank"', $partial);
    pastikan_mengandung('mitra_camping()', $partial);

    // Server tidak boleh mengambil apa pun dari situs mitra.
    foreach ([$partial, $config] as $isi) {
        pastikan(!str_contains($isi, 'file_get_contents'), 'tanpa fetch dari server');
        pastikan(!str_contains($isi, 'curl_init'), 'tanpa curl');
        pastikan(!str_contains($isi, '<img'), 'tanpa memuat gambar dari domain mitra');
    }

    pastikan_mengandung('function mitra_camping', $fungsi);
    pastikan_mengandung("str_starts_with((string) \$data['url'], 'https://')", $fungsi);
});

uji('promo mitra dipasang di beranda, booking, panduan, detail gunung, footer', function (): void {
    $peta = [
        'index.php'               => 'promo-mitra',
        'pages/booking.php'       => 'promo-mitra.php',
        'pages/panduan-booking.php' => 'promo-mitra.php',
        'pages/detail-gunung.php' => 'promo-mitra.php',
        'pages/konfirmasi.php'   => 'promo-mitra.php',
        'includes/footer.php'     => 'mitra_camping()',
    ];

    foreach ($peta as $berkas => $jarum) {
        $isi = (string) file_get_contents(dirname(__DIR__) . '/' . $berkas);
        pastikan_mengandung($jarum, $isi, $berkas);
    }
});
