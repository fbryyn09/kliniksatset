/**
 * Single Active Tab Per URL
 *
 * Generate tab ID unik per tab browser, sinkronkan ke server dan tab lain.
 * Saat URL sama dibuka di tab baru (browser sama), tab lama diarahkan ke login
 * sementara tab baru tetap aktif walau di-refresh.
 */
const kunciTabId = 'klinik.security.tab_id';
const kunciKicked = 'klinik.security.kicked';

function buatTabId() {
    return `tab_${Date.now()}_${Math.random().toString(36).substring(2, 11)}`;
}

const urlSaatIni = new URL(window.location.href);
const tabIdDariUrl = urlSaatIni.searchParams.get('tid');
let tabId = sessionStorage.getItem(kunciTabId);
const sudahDitendang = sessionStorage.getItem(kunciKicked) === '1';
const adalahTabBaru = !tabId || (tabIdDariUrl && tabId !== tabIdDariUrl);

if (adalahTabBaru) {
    tabId = buatTabId();
    sessionStorage.setItem(kunciTabId, tabId);
}

// URL tetap bersih: hapus tid bila ada.
if (tabIdDariUrl) {
    urlSaatIni.searchParams.delete('tid');
    window.history.replaceState({}, '', urlSaatIni.toString());
}

document.addEventListener('DOMContentLoaded', () => {
    const metaToken = document.querySelector('meta[name="csrf-token"]');
    const kunciLogoutTab = `klinik.security.active.${window.location.pathname}`;
    const tabAktifSaatIni = localStorage.getItem(kunciLogoutTab);
    const adalahHalamanAuth = !window.KLINIK_SECURITY;

    if (adalahHalamanAuth) {
        // Setelah benar-benar berada di halaman login, bersihkan flag kicked.
        if (sessionStorage.getItem(kunciKicked) === '1') {
            sessionStorage.removeItem(kunciKicked);
            sessionStorage.removeItem(kunciTabId);
        }
    } else {
        if (sudahDitendang) {
            window.location.replace(window.KLINIK_SECURITY?.loginUrl || '/login');
            return;
        }

        // Jika halaman terautentikasi terbuka dari URL yang sudah pernah dipakai tab lain,
        // atau di tab baru, daftarkan tab ini sebagai pemilik aktif di browser dan server.
        if (adalahTabBaru || tabAktifSaatIni !== tabId) {
            localStorage.setItem(kunciLogoutTab, tabId);

            // Beri tahu server bahwa tab ini adalah pemilik aktif terbaru untuk URL ini.
            fetch(window.location.href, {
                method: 'HEAD',
                headers: {
                    'X-Tab-Id': tabId,
                    'X-Tab-Takeover': '1',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            }).catch(() => {});
        }
    }

    window.addEventListener('storage', (event) => {
        if (event.key !== kunciLogoutTab || !event.newValue || event.newValue === tabId) {
            return;
        }

        // Tab lain sudah mengambil alih URL ini. Tandai tab ini sebagai ditendang.
        sessionStorage.setItem(kunciKicked, '1');
        sessionStorage.removeItem(kunciTabId);
        window.location.replace(window.KLINIK_SECURITY?.loginUrl || '/login');
    });

    // Intercept semua fetch request dan inject X-Tab-Id header.
    const originalFetch = window.fetch;

    window.fetch = function (resource, init = {}) {
        init.headers = init.headers || {};

        if (typeof init.headers.append === 'function') {
            init.headers.append('X-Tab-Id', tabId);
        } else {
            init.headers['X-Tab-Id'] = tabId;
        }

        return originalFetch(resource, init);
    };

    // Intercept XMLHttpRequest dan inject X-Tab-Id header.
    const originalOpen = XMLHttpRequest.prototype.open;
    const originalSend = XMLHttpRequest.prototype.send;

    XMLHttpRequest.prototype.open = function (...args) {
        this._tabId = tabId;

        return originalOpen.apply(this, args);
    };

    XMLHttpRequest.prototype.send = function (...args) {
        if (this._tabId) {
            this.setRequestHeader('X-Tab-Id', this._tabId);
        }

        return originalSend.apply(this, args);
    };

    // Inject tab ID ke form submit agar request non-AJAX tetap membawa identitas tab.
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form && form.tagName === 'FORM') {
            let inputTabId = form.querySelector('input[name="tid"]');

            if (!inputTabId) {
                inputTabId = document.createElement('input');
                inputTabId.type = 'hidden';
                inputTabId.name = 'tid';
                form.appendChild(inputTabId);
            }

            inputTabId.value = tabId;
        }
    });
});
