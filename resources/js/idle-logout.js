import { Modal } from 'bootstrap';

/**
 * Logout otomatis saat pengguna tidak aktif (sleep/idle timeout).
 *
 * Kontrol utama tetap di server (middleware EnforceIdleTimeout).
 * Skrip ini hanya mempercepat UX dan mengirim heartbeat aktivitas.
 */
document.addEventListener('DOMContentLoaded', () => {
    const konfigurasi = window.KLINIK_SECURITY;

    if (!konfigurasi || !konfigurasi.idleTimeout) {
        return;
    }

    const batasDetik = Number(konfigurasi.idleTimeout);
    const peringatanDetik = Math.min(
        Number(konfigurasi.idleWarning || 60),
        Math.max(0, batasDetik - 1)
    );

    const modalEl = document.getElementById('idleLogoutModal');
    const countdownEl = document.getElementById('idleCountdown');
    const tombolTetap = document.getElementById('idleStay');
    const formLogout = document.getElementById('idleLogoutForm');
    const metaToken = document.querySelector('meta[name="csrf-token"]');
    const kunciAktivitas = 'klinik.security.activity';
    const kunciLogout = 'klinik.security.logout';

    const modal = modalEl ? new Modal(modalEl, {
        backdrop: 'static',
        keyboard: false,
    }) : null;

    let terakhirAktivitas = Date.now();
    let terakhirHeartbeat = 0;
    let peringatanTampil = false;
    let sudahLogout = false;

    const sekarangDetik = () => Math.floor(Date.now() / 1000);

    function catatAktivitas() {
        terakhirAktivitas = Date.now();

        try {
            localStorage.setItem(kunciAktivitas, String(terakhirAktivitas));
        } catch (error) {
            // localStorage bisa diblokir oleh kebijakan browser.
        }

        if (peringatanTampil) {
            sembunyikanPeringatan();
        }

        const selisihHeartbeat = (Date.now() - terakhirHeartbeat) / 1000;

        if (selisihHeartbeat >= 60) {
            kirimHeartbeat();
        }
    }

    function kirimHeartbeat() {
        terakhirHeartbeat = Date.now();

        fetch(konfigurasi.heartbeatUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': metaToken ? metaToken.content : '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ aktivitas: sekarangDetik() }),
        }).catch(() => {
            // Jika jaringan gagal, timer lokal tetap berjalan.
        });
    }

    function tampilkanPeringatan() {
        peringatanTampil = true;

        if (modal && countdownEl) {
            countdownEl.textContent = String(peringatanDetik);
            modal.show();
        }
    }

    function sembunyikanPeringatan() {
        peringatanTampil = false;

        if (modal) {
            modal.hide();
        }
    }

    function logoutOtomatis() {
        if (sudahLogout) {
            return;
        }

        sudahLogout = true;

        try {
            localStorage.setItem(kunciLogout, String(Date.now()));
        } catch (error) {
            // abaikan
        }

        if (formLogout) {
            formLogout.submit();

            return;
        }

        window.location.href = konfigurasi.loginUrl;
    }

    function periksaIdle() {
        const idleDetik = (Date.now() - terakhirAktivitas) / 1000;
        const sisaDetik = Math.ceil(batasDetik - idleDetik);

        if (sisaDetik <= 0) {
            logoutOtomatis();

            return;
        }

        if (sisaDetik <= peringatanDetik) {
            if (!peringatanTampil) {
                tampilkanPeringatan();
            }

            if (countdownEl) {
                countdownEl.textContent = String(sisaDetik);
            }
        }
    }

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((namaEvent) => {
        document.addEventListener(namaEvent, catatAktivitas, { passive: true });
    });

    if (tombolTetap) {
        tombolTetap.addEventListener('click', () => {
            catatAktivitas();
            kirimHeartbeat();
            sembunyikanPeringatan();
        });
    }

    // Saat laptop sleep lalu bangun, langsung cek apakah sesi sudah lewat batas.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            periksaIdle();
        }
    });

    // Sinkronisasi antar-tab: jika satu tab logout/aktif, tab lain mengikuti.
    window.addEventListener('storage', (event) => {
        if (event.key === kunciLogout) {
            logoutOtomatis();
        }

        if (event.key === kunciAktivitas && event.newValue) {
            const nilai = Number(event.newValue);

            if (!Number.isNaN(nilai) && nilai > terakhirAktivitas) {
                terakhirAktivitas = nilai;
                sembunyikanPeringatan();
            }
        }
    });

    setInterval(periksaIdle, 1000);
});
