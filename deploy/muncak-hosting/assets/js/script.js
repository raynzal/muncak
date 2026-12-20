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

            // Tanda memuat pada angka sisa kuota selama permintaan berjalan.
            var angkaSisa = document.getElementById('sisaKuota');
            if (angkaSisa) {
                angkaSisa.classList.add('skeleton-teks');
                angkaSisa.setAttribute('aria-busy', 'true');
            }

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

                    if (angkaSisa) {
                        angkaSisa.classList.remove('skeleton-teks');
                        angkaSisa.removeAttribute('aria-busy');
                    }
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

    // ------------------------------------------------------------------
    // Mode gelap: tombol [data-tema-toggle]
    // Pilihan disimpan di localStorage; tanpa pilihan, tema mengikuti
    // preferensi sistem. Atribut dipasang di <html> (data-bs-theme) sehingga
    // komponen Bootstrap ikut berganti tanpa CSS tambahan.
    // ------------------------------------------------------------------
    var akar = document.documentElement;
    var tombolTema = document.querySelectorAll('[data-tema-toggle]');

    var temaSekarang = function () {
        return akar.getAttribute('data-bs-theme') === 'dark' ? 'gelap' : 'terang';
    };

    var gambarTema = function () {
        var gelap = temaSekarang() === 'gelap';

        tombolTema.forEach(function (btn) {
            btn.setAttribute('aria-pressed', gelap ? 'true' : 'false');
            btn.setAttribute('aria-label', gelap ? 'Matikan mode gelap' : 'Aktifkan mode gelap');
            btn.setAttribute('title', gelap ? 'Mode terang' : 'Mode gelap');

            var ikon = btn.querySelector('[data-tema-ikon]');
            if (ikon) {
                ikon.className = gelap ? 'ri-sun-line' : 'ri-moon-line';
            }
        });
    };

    var pasangTema = function (tema) {
        if (tema === 'gelap') {
            akar.setAttribute('data-bs-theme', 'dark');
        } else {
            akar.setAttribute('data-bs-theme', 'light');
        }
        gambarTema();
    };

    tombolTema.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var baru = temaSekarang() === 'gelap' ? 'terang' : 'gelap';
            pasangTema(baru);
            try {
                localStorage.setItem('muncak-tema', baru);
            } catch (e) { /* mode privat: pilihan tidak disimpan */ }
        });
    });

    gambarTema();

    // ------------------------------------------------------------------
    // Tampilkan/sembunyikan password: tombol [data-lirik-sandi="id-input"]
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-lirik-sandi]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-lirik-sandi'));
            if (!input) {
                return;
            }

            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            btn.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');

            var ikon = btn.querySelector('i');
            if (ikon) {
                ikon.className = tampil ? 'ri-eye-off-line' : 'ri-eye-line';
            }
        });
    });

    // ------------------------------------------------------------------
    // Kekuatan password: input [data-ukur-sandi]
    // Hanya petunjuk visual di sisi klien; validasi sebenarnya tetap di server.
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-ukur-sandi]').forEach(function (input) {
        var kotak = input.closest('form') ? input.closest('form').querySelector('[data-sandi-kuat]') : null;
        var teks = input.closest('form') ? input.closest('form').querySelector('[data-sandi-teks]') : null;
        var palang = kotak ? kotak.querySelectorAll('span') : [];

        var nilai = function () {
            var v = input.value || '';
            var skor = 0;

            if (v.length >= 8) { skor++; }
            if (v.length >= 12) { skor++; }
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) { skor++; }
            if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) { skor++; }
            if (/^(.)\1+$/.test(v)) { skor = 0; }

            var tingkat = Math.min(3, Math.ceil(skor / 2));

            palang.forEach(function (bar, i) {
                bar.className = i < tingkat ? 'isi-' + tingkat : '';
            });

            if (teks) {
                teks.textContent = v === ''
                    ? 'Minimal 8 karakter. Gabungkan huruf dan angka.'
                    : ['Password terlalu lemah.', 'Password cukup.', 'Password kuat.', 'Password sangat kuat.'][tingkat];
            }
        };

        input.addEventListener('input', nilai);
        nilai();
    });

    // ------------------------------------------------------------------
    // QR tiket: [data-tiket][data-qr] -> SVG di [data-qr-target]
    // Memakai pustaka lokal assets/vendor/qrcode (tanpa CDN).
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-tiket][data-qr]').forEach(function (kartu) {
        var target = kartu.querySelector('[data-qr-target]');
        var teks = kartu.getAttribute('data-qr');

        if (!target || !teks || typeof window.qrcode !== 'function') {
            return;
        }

        try {
            var qr = window.qrcode(0, 'M');
            qr.addData(teks);
            qr.make();
            target.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, alt: 'QR tiket' });
        } catch (e) {
            target.innerHTML = '<p class="text-sm mb-0">QR tidak dapat dibuat. Tunjukkan kode booking secara manual.</p>';
        }
    });

    // Tombol cetak tiket.
    document.querySelectorAll('[data-cetak]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // Tandai kolom pertama yang tidak sah agar pengguna langsung diarahkan.
    document.querySelectorAll('form[novalidate]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var salah = form.querySelector(':invalid');
            if (salah && typeof salah.focus === 'function') {
                window.setTimeout(function () { salah.focus(); }, 0);
            }
        });
    });

    // ------------------------------------------------------------------
    // Aksi massal admin: <form id="x" data-massal> dengan kotak centang
    // di luar form yang terhubung lewat atribut form="x".
    // Menghitung pilihan dan menonaktifkan tombol bila belum ada yang dipilih.
    // ------------------------------------------------------------------
    document.querySelectorAll('form[data-massal]').forEach(function (form) {
        if (!form.id) {
            return;
        }

        var kotak = document.querySelectorAll('input[form="' + form.id + '"][name="ids[]"]');
        var label = form.querySelector('[data-massal-jumlah]');
        var tombol = form.querySelectorAll('button[type="submit"]');

        var segarkan = function () {
            var n = 0;

            kotak.forEach(function (k) {
                if (k.checked) {
                    n++;
                }
            });

            if (label) {
                label.textContent = n + ' dipilih';
            }

            tombol.forEach(function (t) {
                t.disabled = n === 0;
            });
        };

        kotak.forEach(function (k) {
            k.addEventListener('change', segarkan);
        });

        // Menekan Enter di kolom alasan tidak boleh ikut menyetujui; arahkan
        // ke tombol tolak (tombol pertama di DOM adalah setujui/terima).
        var alasan = form.querySelector('input[name="alasan_massal"]');
        if (alasan) {
            alasan.addEventListener('keydown', function (ev) {
                if (ev.key !== 'Enter') {
                    return;
                }

                ev.preventDefault();

                var tolak = form.querySelector('button[name="aksi"][value$="tolak"]');
                if (tolak && !tolak.disabled) {
                    tolak.click();
                }
            });
        }

        segarkan();
    });

    // Tombol salin (mis. tautan reset password admin): [data-salin="id-input"].
    document.querySelectorAll('[data-salin]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var input = document.getElementById(tombol.getAttribute('data-salin'));
            if (!input) {
                return;
            }

            var status = tombol.closest('.card-muncak')
                ? tombol.closest('.card-muncak').querySelector('[data-salin-status]')
                : null;

            var berhasil = function (pesan) {
                if (status) {
                    status.textContent = pesan;
                    window.setTimeout(function () { status.textContent = ''; }, 4000);
                }
            };

            var salinLama = function () {
                input.select();
                input.setSelectionRange(0, input.value.length);
                try {
                    document.execCommand('copy');
                    berhasil('Tautan disalin.');
                } catch (e) {
                    berhasil('Salin manual: pilih teks lalu Ctrl+C.');
                }
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value)
                    .then(function () { berhasil('Tautan disalin.'); })
                    .catch(salinLama);
            } else {
                salinLama();
            }
        });
    });

    // ------------------------------------------------------------------
    // Toast flash: tutup manual atau otomatis (pesan bahaya lebih lama).
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-toast]').forEach(function (toast) {
        var tutup = function () {
            toast.classList.add('is-hilang');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        };

        var tombolTutup = toast.querySelector('[data-toast-tutup]');
        if (tombolTutup) {
            tombolTutup.addEventListener('click', tutup);
        }

        window.setTimeout(tutup, toast.classList.contains('toast-muncak--danger') ? 9000 : 6000);
    });

    // ------------------------------------------------------------------
    // Status memuat pada tombol kirim: cegah klik ganda dan tampilkan spinner.
    // Tombol tidak di-disable agar nilai name/value (mis. aksi) tetap terkirim.
    // ------------------------------------------------------------------
    document.querySelectorAll('form').forEach(function (form) {
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') {
            return;
        }

        form.addEventListener('submit', function (ev) {
            if (ev.defaultPrevented) {
                return;
            }

            if (form.dataset.dikirim === '1') {
                ev.preventDefault();
                return;
            }

            form.dataset.dikirim = '1';
            form.setAttribute('aria-busy', 'true');

            var tombol = ev.submitter || form.querySelector('button[type="submit"]');
            if (tombol && !tombol.hasAttribute('data-tanpa-memuat')) {
                tombol.classList.add('is-memuat');
            }
        });
    });
})();
