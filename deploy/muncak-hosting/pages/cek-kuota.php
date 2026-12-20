<?php
/**
 * MUNCAK — Cek kuota (publik).
 * Pengunjung memilih jalur dan tanggal; sisa kuota dihitung dari booking aktif.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo = db_soft();

$daftarJalur = [];
$opsiJalur   = [];
$hasil       = null;
$jalurDipilih = null;
$kalenderHari = [];
$tanggal     = (string) input('tanggal', '', $_GET);
$jalurId     = (int) input('jalur', '0', $_GET);
$gunungId    = (int) input('gunung', '0', $_GET);
$mendatang   = [];
$pesan       = null;

if ($pdo !== null) {
    try {
        $daftarJalur = $pdo->query(
            "SELECT j.id, j.nama, j.gunung_id, j.titik_awal, g.nama AS gunung_nama, g.slug AS gunung_slug
               FROM jalur j
               JOIN gunung g ON g.id = j.gunung_id
              WHERE g.status = 'aktif' AND j.status = 'buka'
              ORDER BY g.nama ASC, j.nama ASC"
        )->fetchAll();

        foreach ($daftarJalur as $j) {
            $opsiJalur[(int) $j['gunung_id']][] = [
                'id'     => (int) $j['id'],
                'nama'   => (string) $j['nama'],
                'gunung' => (string) $j['gunung_nama'],
            ];
        }

        if ($jalurId > 0) {
            foreach ($daftarJalur as $j) {
                if ((int) $j['id'] === $jalurId) {
                    $jalurDipilih = $j;
                    break;
                }
            }

            if ($jalurDipilih === null) {
                $pesan = 'Jalur yang kamu pilih tidak tersedia atau sedang ditutup.';
                $jalurId = 0;
            } else {
                $gunungId = (int) $jalurDipilih['gunung_id'];
            }
        }

        // Hasil untuk satu tanggal.
        if ($jalurId > 0 && $tanggal !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $tanggal);

            if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
                $pesan = 'Format tanggal tidak valid.';
            } else {
                $stmt = $pdo->prepare(
                    'SELECT kuota_maks, status, catatan FROM kuota WHERE jalur_id = ? AND tanggal = ? LIMIT 1'
                );
                $stmt->execute([$jalurId, $tanggal]);
                $baris = $stmt->fetch();

                if (!$baris) {
                    $pesan = 'Belum ada kuota yang dibuka untuk tanggal ini.';
                } else {
                    $terpakai = kuota_terpakai($pdo, $jalurId, $tanggal);
                    $sisa     = max(0, (int) $baris['kuota_maks'] - $terpakai);

                    $hasil = [
                        'tanggal'    => $tanggal,
                        'kuota_maks' => (int) $baris['kuota_maks'],
                        'terpakai'   => $terpakai,
                        'sisa'       => $sisa,
                        'status'     => (string) $baris['status'],
                        'catatan'    => $baris['catatan'],
                    ];
                }
            }
        }

        // Daftar ketersediaan mendatang untuk jalur terpilih.
        if ($jalurId > 0) {
            $stmt = $pdo->prepare(
                'SELECT k.tanggal, k.kuota_maks, k.status,
                        COALESCE((
                            SELECT SUM(b.jumlah_peserta)
                              FROM booking b
                             WHERE b.jalur_id = k.jalur_id
                               AND b.tanggal = k.tanggal
                               AND ' . sql_menahan_kuota('b') . '
                        ), 0) AS terpakai
                   FROM kuota k
                  WHERE k.jalur_id = ? AND k.tanggal >= CURDATE()
                  ORDER BY k.tanggal ASC
                  LIMIT 40'
            );
            $stmt->execute([$jalurId]);
            $mendatang = $stmt->fetchAll();

            // Kalender memakai hingga 31 hari; tabel rinci cukup 14 baris.
            $kalenderHari = array_slice($mendatang, 0, 31);
            $mendatang    = array_slice($mendatang, 0, 14);
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][CEK-KUOTA] ' . $e->getMessage());
        $pesan = 'Data kuota tidak dapat dimuat saat ini.';
    }
}

$page_title = 'Cek Kuota';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row g-4 g-lg-5">

            <div class="col-lg-5">
                <h1 data-aos="fade-up" class="section-title mb-1">Cek kuota pendakian</h1>
                <p data-aos="fade-up" class="section-lead mb-4">
                    Pilih jalur dan tanggal untuk melihat sisa kuota. Sisa kuota
                    dihitung dari pendaftaran yang masih aktif.
                </p>

                <?php if ($pesan !== null): ?>
                    <div data-aos="fade-up" class="alert alert-info py-2" role="alert">
                        <i class="ri-information-line me-1"></i><?= e($pesan) ?>
                    </div>
                <?php endif; ?>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                    <form method="get" action="<?= e(base_url('pages/cek-kuota.php')) ?>" id="formKuota" novalidate>
                        <div class="mb-3">
                            <label class="form-label" for="gunung">Gunung</label>
                            <select class="form-select" id="gunung" name="gunung">
                                <option value="0">Pilih gunung</option>
                                <?php foreach ($opsiJalur as $gid => $jalurList): ?>
                                    <option value="<?= (int) $gid ?>" <?= $gunungId === (int) $gid ? 'selected' : '' ?>>
                                        <?= e($jalurList[0]['gunung']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="jalur">Jalur</label>
                            <select class="form-select" id="jalur" name="jalur" required>
                                <option value="0">Pilih jalur</option>
                            </select>
                            <div class="form-text">Pilih gunung lebih dulu untuk melihat jalurnya.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="tanggal">Tanggal pendakian</label>
                            <input class="form-control" id="tanggal" name="tanggal" type="date"
                                   min="<?= e(date('Y-m-d')) ?>" value="<?= e($tanggal) ?>">
                        </div>

                        <button class="btn btn-muncak w-100" type="submit">
                            <i class="ri-search-line me-1"></i>Lihat sisa kuota
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <?php if ($hasil !== null): ?>
                    <?php
                    $penuh  = $hasil['status'] === 'tutup' || $hasil['sisa'] <= 0;
                    $warna  = $hasil['status'] === 'tutup' ? 'secondary' : ($penuh ? 'danger' : 'success');
                    ?>
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4" id="hasilKuota">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h2 class="h5 mb-1"><?= e((string) $jalurDipilih['gunung_nama']) ?></h2>
                                <p class="text-muted-muncak mb-0 text-md" >
                                    <?= e((string) $jalurDipilih['nama']) ?> &middot; <?= e(tanggal_indo($hasil['tanggal'], true)) ?>
                                </p>
                            </div>
                            <span class="badge text-bg-<?= e($warna) ?>">
                                <?php if ($hasil['status'] === 'tutup'): ?>
                                    Ditutup
                                <?php elseif ($penuh): ?>
                                    Kuota penuh
                                <?php else: ?>
                                    Tersedia
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <div data-aos="fade-up" class="kuota-angka">
                                    <span class="kuota-nilai"><?= e((string) $hasil['kuota_maks']) ?></span>
                                    <span class="kuota-label">Kuota</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div data-aos="fade-up" class="kuota-angka">
                                    <span class="kuota-nilai"><?= e((string) $hasil['terpakai']) ?></span>
                                    <span class="kuota-label">Terdaftar</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div data-aos="fade-up" class="kuota-angka kuota-angka--aksen">
                                    <span class="kuota-nilai" id="sisaKuota"><?= e((string) $hasil['sisa']) ?></span>
                                    <span class="kuota-label">Sisa</span>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($hasil['catatan'])): ?>
                            <p class="text-muted-muncak mt-3 mb-0 text-sm" >
                                <i class="ri-information-line me-1"></i><?= e((string) $hasil['catatan']) ?>
                            </p>
                        <?php endif; ?>

                        <hr style="border-color:var(--muncak-pasir-tua)">

                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <div>
                                <p class="mb-0 text-muted-muncak text-sm"  id="sisaKuotaTeks">
                                    <?php if ($penuh): ?>
                                        Pendaftaran untuk tanggal ini belum bisa dilakukan.
                                    <?php else: ?>
                                        Masih tersedia <?= e((string) $hasil['sisa']) ?> tempat.
                                    <?php endif; ?>
                                </p>
                                <p class="mb-0 text-muted-muncak text-xs"  id="sisaKuotaWaktu">
                                    Data kuota saat halaman dimuat.
                                </p>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                <button class="btn btn-outline-secondary" type="button" id="segarkanKuota"
                                        data-url="<?= e(base_url('proses/cek-kuota.php')) ?>"
                                        data-jalur="<?= (int) $jalurId ?>"
                                        data-tanggal="<?= e((string) $hasil['tanggal']) ?>">
                                    <i class="ri-refresh-line me-1"></i>Segarkan
                                </button>
                                <?php if (!$penuh): ?>
                                    <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $jalurDipilih['gunung_slug']))) ?>">
                                        Lihat jalur
                                    </a>
                                    <a class="btn btn-muncak" href="<?= e(base_url('pages/booking.php?jalur=' . (int) $jalurId . '&tanggal=' . urlencode($hasil['tanggal']))) ?>">
                                        Pesan <i class="ri-arrow-right-line ms-1"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php elseif ($jalurId === 0): ?>
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak h-100 d-flex align-items-center justify-content-center text-center py-5">
                        <div>
                            <i class="ri-calendar-check-line fs-2 text-muted-muncak d-block mb-2"></i>
                            <p class="mb-1">Sisa kuota akan tampil di sini.</p>
                            <p class="text-muted-muncak mb-0 text-sm" >
                                Pilih gunung, jalur, dan tanggal pendakian.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($jalurId > 0 && $kalenderHari !== []): ?>
                    <?php
                    $hariSingkat = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                    $petaHari    = [];

                    foreach ($kalenderHari as $k) {
                        $maksK = (int) $k['kuota_maks'];
                        $sisaK = max(0, $maksK - (int) $k['terpakai']);

                        if ((string) $k['status'] === 'tutup') {
                            $tone = 'tutup';
                            $teks = 'Ditutup';
                        } elseif ($sisaK <= 0) {
                            $tone = 'penuh';
                            $teks = 'Penuh';
                        } elseif ($maksK > 0 && $sisaK <= max(1, (int) round($maksK * 0.25))) {
                            $tone = 'terbatas';
                            $teks = 'Hampir penuh';
                        } else {
                            $tone = 'tersedia';
                            $teks = 'Tersedia';
                        }

                        $petaHari[(string) $k['tanggal']] = [
                            'sisa'  => $sisaK,
                            'tone'  => $tone,
                            'teks'  => $teks,
                        ];
                    }

                    $kosongAwal = (int) date('w', strtotime((string) $kalenderHari[0]['tanggal']));
                    ?>
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 mb-0">Kalender ketersediaan</h2>
                            <span class="text-muted-muncak text-xs">Pilih tanggal untuk melihat rinciannya</span>
                        </div>

                        <div class="kalender-kuota" role="list" aria-label="Kalender ketersediaan 30 hari">
                            <?php foreach ($hariSingkat as $h): ?>
                                <span class="kalender-kepala" aria-hidden="true"><?= e($h) ?></span>
                            <?php endforeach; ?>

                            <?php for ($i = 0; $i < $kosongAwal; $i++): ?>
                                <span class="kalender-sel kalender-kosong" aria-hidden="true"></span>
                            <?php endfor; ?>

                            <?php foreach ($kalenderHari as $k): ?>
                                <?php
                                $tgl  = (string) $k['tanggal'];
                                $info = $petaHari[$tgl];
                                $ts   = strtotime($tgl);
                                ?>
                                <a class="kalender-sel kalender-<?= e($info['tone']) ?>"
                                   role="listitem"
                                   href="<?= e(base_url('pages/cek-kuota.php?gunung=' . (int) $gunungId . '&jalur=' . (int) $jalurId . '&tanggal=' . urlencode($tgl))) ?>#hasilKuota"
                                   aria-label="<?= e(tanggal_indo($tgl, true)) ?>, <?= e($info['teks']) ?>, sisa <?= (int) $info['sisa'] ?> tempat"
                                   title="<?= e(tanggal_indo($tgl, true)) ?> — <?= e($info['teks']) ?> (sisa <?= (int) $info['sisa'] ?>)">
                                    <span class="kalender-tanggal"><?= e(date('j', $ts)) ?></span>
                                    <span class="kalender-sisa"><?= $info['tone'] === 'tutup' ? '&times;' : (int) $info['sisa'] ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <ul class="kalender-legenda">
                            <li><span class="kalender-titik kalender-tersedia"></span>Tersedia</li>
                            <li><span class="kalender-titik kalender-terbatas"></span>Hampir penuh</li>
                            <li><span class="kalender-titik kalender-penuh"></span>Penuh</li>
                            <li><span class="kalender-titik kalender-tutup"></span>Ditutup</li>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($jalurId > 0): ?>
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak p-0">
                        <div class="p-3 pb-2">
                            <h2 class="h6 mb-0">Ketersediaan mendatang</h2>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-admin align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th class="text-end">Kuota</th>
                                        <th class="text-end">Terdaftar</th>
                                        <th class="text-end">Sisa</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($mendatang === []): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted-muncak py-4">
                                            Belum ada jadwal kuota untuk jalur ini.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($mendatang as $m): ?>
                                        <?php
                                        $terpakaiM = (int) $m['terpakai'];
                                        $sisaM     = max(0, (int) $m['kuota_maks'] - $terpakaiM);
                                        ?>
                                        <tr>
                                            <td style="white-space:nowrap"><?= e(tanggal_indo((string) $m['tanggal'], true)) ?></td>
                                            <td class="text-end"><?= e((string) $m['kuota_maks']) ?></td>
                                            <td class="text-end"><?= e((string) $terpakaiM) ?></td>
                                            <td class="text-end <?= $sisaM <= 0 ? 'text-danger fw-semibold' : '' ?>">
                                                <?= e((string) $sisaM) ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $m['status'] === 'buka' && $sisaM > 0 ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                                    <?= $m['status'] === 'tutup' ? 'Ditutup' : ($sisaM > 0 ? 'Tersedia' : 'Penuh') ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<script>
// Isi pilihan jalur sesuai gunung yang dipilih (tanpa request tambahan).
(function () {
    var jalurPerGunung = <?= json_encode($opsiJalur, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var selectGunung = document.getElementById('gunung');
    var selectJalur = document.getElementById('jalur');
    var terpilih = <?= (int) $jalurId ?>;

    if (!selectGunung || !selectJalur) {
        return;
    }

    function isiJalur() {
        var gid = selectGunung.value;
        var daftar = jalurPerGunung[gid] || [];

        selectJalur.innerHTML = '';

        if (daftar.length === 0) {
            var kosong = document.createElement('option');
            kosong.value = '0';
            kosong.textContent = gid === '0' ? 'Pilih gunung lebih dulu' : 'Belum ada jalur buka';
            selectJalur.appendChild(kosong);
            return;
        }

        daftar.forEach(function (j) {
            var opsi = document.createElement('option');
            opsi.value = j.id;
            opsi.textContent = j.nama;
            if (j.id === terpilih) {
                opsi.selected = true;
            }
            selectJalur.appendChild(opsi);
        });
    }

    selectGunung.addEventListener('change', function () {
        terpilih = 0;
        isiJalur();
    });

    isiJalur();
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
