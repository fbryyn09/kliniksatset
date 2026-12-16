import 'bootstrap';
import './idle-logout';
import './single-tab';

/**
 * Jika halaman terautentikasi dipulihkan dari back-forward cache browser
 * (misalnya tombol back setelah logout), paksa reload agar server memeriksa
 * ulang sesi dan mengarahkan pengguna ke halaman login.
 */
window.addEventListener('pageshow', (event) => {
    if (event.persisted && window.KLINIK_SECURITY) {
        window.location.reload();
    }
});
