/* ==========================================================================
   MUNCAK — JavaScript inti (vanilla, tanpa dependency)
   ========================================================================== */

(function () {
    'use strict';

    // Header mendapat latar lebih pekat saat halaman digulir.
    var header = document.getElementById('siteHeader');

    if (header) {
        var onScroll = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 12);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Gulir halus untuk tautan ber-atribut data-scroll.
    document.querySelectorAll('[data-scroll]').forEach(function (link) {
        link.addEventListener('click', function (ev) {
            var target = document.querySelector(link.getAttribute('data-scroll'));

            if (!target) {
                return;
            }

            ev.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            window.history.replaceState(null, '', link.getAttribute('href') || '#');
        });
    });

    // Segarkan sisa kuota tanpa memuat ulang halaman.
    // Hasil dari proses/cek-kuota.php dipakai hanya untuk menampilkan angka;
    // pemeriksaan akhir tetap dilakukan server saat booking disimpan.
    var tombolKuota = document.getElementById('segarkanKuota');
    if (tombolKuota) {
        tombolKuota.addEventListener('click', function () {
            var url = tombolKuota.getAttribute('data-url');
            var jalur = tombolKuota.getAttribute('data-jalur');
            var tanggal = tombolKuota.getAttribute('data-tanggal');
            if (!url || !jalur || !tanggal) {
                return;
            }

            var labelAsli = tombolKuota.innerHTML;
            tombolKuota.disabled = true;
            tombolKuota.innerHTML = '<i class="ri-loader-4-line me-1"></i>Memeriksa';

            fetch(url + '?jalur=' + encodeURIComponent(jalur) + '&tanggal=' + encodeURIComponent(tanggal), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (respons) { return respons.json(); })
                .then(function (data) {
                    if (!data || data.ok !== true) {
                        throw new Error('Data kuota tidak tersedia');
                    }

                    var nilai = document.getElementById('sisaKuota');
                    if (nilai) {
                        nilai.textContent = String(data.sisa);
                    }

                    var kotak = document.getElementById('sisaKuotaTeks');
                    if (kotak) {
                        kotak.textContent = data.bisa_pesan
                            ? 'Masih tersedia ' + data.sisa + ' tempat.'
                            : 'Kuota tanggal ini sudah penuh atau ditutup.';
                    }

                    var catatan = document.getElementById('sisaKuotaWaktu');
                    if (catatan) {
                        catatan.textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID')
                            + ' · ' + data.terpakai + ' dari ' + data.kuota_maks + ' terdaftar';
                    }
                })
                .catch(function () {
                    var kotak = document.getElementById('sisaKuotaTeks');
                    if (kotak) {
                        kotak.textContent = 'Gagal memperbarui. Muat ulang halaman untuk melihat angka terbaru.';
                    }
                })
                .then(function () {
                    tombolKuota.disabled = false;
                    tombolKuota.innerHTML = labelAsli;
                });
        });
    }

    // Parallax hero: foto gunung digeser lebih lambat daripada halaman.
    // Hanya memakai transform (bukan background-position) agar tidak memicu
    // repaint, dijalankan lewat requestAnimationFrame, dan dimatikan bila
    // pengunjung memilih mengurangi gerakan.
    var lapisParallax = document.querySelector('.hero-parallax');
    if (lapisParallax && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        var heroInduk = lapisParallax.parentElement;
        var menunggu = false;

        var geserParallax = function () {
            var gulir = window.pageYOffset || document.documentElement.scrollTop || 0;
            var tinggiHero = heroInduk ? heroInduk.offsetHeight : 0;

            if (tinggiHero > 0 && gulir < tinggiHero) {
                // Batas geser = ruang lebih 18% tinggi hero, dikali 2 sisi.
                var maksimal = tinggiHero * 0.18;
                var geser = Math.min(gulir * 0.4, maksimal);
                lapisParallax.style.transform = 'translate3d(0, ' + geser.toFixed(1) + 'px, 0)';
            }

            menunggu = false;
        };

        window.addEventListener('scroll', function () {
            if (!menunggu) {
                menunggu = true;
                window.requestAnimationFrame(geserParallax);
            }
        }, { passive: true });

        geserParallax();
    }

    // Tutup otomatis alert setelah 6 detik.
    document.querySelectorAll('.alert-dismissible').forEach(function (el) {
        window.setTimeout(function () {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 6000);
    });

    // Konfirmasi untuk aksi destruktif: <form data-konfirmasi="Yakin?">
    document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-konfirmasi'))) {
                ev.preventDefault();
            }
        });
    });
})();
