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
    $kecuali = ['admin/login.php', 'admin/logout.php', 'admin/index.php'];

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
    foreach (['uploads/dokumen-pendaki', 'uploads/bukti-bayar', 'storage/login'] as $folder) {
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
