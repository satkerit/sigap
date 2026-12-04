import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/*
|--------------------------------------------------------------------------
| SweetAlert2 confirmation (CDN, externalized)
|--------------------------------------------------------------------------
| Dialog konfirmasi yang menarik untuk aksi destroy/cancel. Menangani
| `data-confirm` pada elemen. Library dimuat dari jsdelivr CDN lewat
| <head> (head.blade.php), bukan dibundel di app.js.
|
| Listener capture didaftarkan segera agar menangkap klik sebelum
| Livewire/Alpine. SweetAlert2 digunakan bila sudah siap; jika belum,
| fallback ke confirm() bawaan browser.
*/
document.addEventListener('click', function (e) {
    const target = e.target.closest('[data-confirm]');

    if (!target) {
        return;
    }

    e.stopPropagation();
    e.preventDefault();

    const message = target.getAttribute('data-confirm');

    const runAction = () => {
        if (target.getAttribute('wire:click')) {
            target.click();
        } else if (target.closest('form')) {
            target.closest('form').submit();
        } else {
            window.location.href = target.href || '#';
        }
    };

    if (!window.Swal || !window.Swal.fire) {
        if (confirm(message)) {
            runAction();
        }
        return;
    }

    Swal.fire({
        title: 'Konfirmasi',
        text: message,
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        // SweetAlert2 memusatkan popup lewat .swal2-container (fixed + flex).
        // Jangan override position popup; cukup atur tampilannya.
        customClass: {
            popup: 'swal-sigap',
            title: 'swal-sigap__title',
            htmlContainer: 'swal-sigap__text',
            confirmButton: 'swal-sigap__confirm',
            cancelButton: 'swal-sigap__cancel',
            actions: 'swal-sigap__actions',
        },
        // Animasi masuk: scale + fade halus, konsisten dengan tema.
        showClass: {
            popup: 'swal-sigap-in 0.25s cubic-bezier(0.34, 1.56, 0.64, 1)',
        },
        hideClass: {
            popup: 'swal-sigap-out 0.2s ease-in',
        },
    }).then((result) => {
        if (result.isConfirmed) {
            runAction();
        }
    });
}, true);

/*
|--------------------------------------------------------------------------
| ApexCharts (externalize)
|--------------------------------------------------------------------------
| ApexCharts ±575 kB dimuat dari CDN, bukan dibundel. Versi dikunci di sini
| agar tidak ikut ke dalam bundel aplikasi dan bisa di-cache browser lintas
| halaman. Halaman tanpa grafik tidak pernah mengunduhnya.
|
| URL dapat ditimpa lewat `window.__apexChartsUrl` (mis. untuk mode offline).
*/
const APEXCHARTS_VERSION = '4.4.0';
const APEXCHARTS_URL = `https://cdn.jsdelivr.net/npm/apexcharts@${APEXCHARTS_VERSION}/dist/apexcharts.min.js`;

let apexChartsPromise = null;

/** Pustaka asli hanya dianggap ada bila bukan pembungkus kita sendiri. */
const realApexCharts = () =>
    window.ApexCharts && !window.ApexCharts.__lazyWrapper ? window.ApexCharts : null;

const loadApexCharts = () => {
    const existing = realApexCharts();

    if (existing) {
        return Promise.resolve(existing);
    }

    apexChartsPromise ??= new Promise((resolve, reject) => {
        const url = window.__apexChartsUrl ?? APEXCHARTS_URL;

        const finalize = () => {
            const library = realApexCharts();

            // CDN menimpa window.ApexCharts dengan pustaka aslinya; kembalikan
            // pembungkus sebagai API global agar pemakaian tetap konsisten.
            window.ApexCharts = LazyApexChart;

            library
                ? resolve(library)
                : reject(new Error('ApexCharts tidak tersedia setelah pemuatan.'));
        };

        let script = document.querySelector('script[data-apexcharts-src]');

        if (!script) {
            script = document.createElement('script');
            script.src = url;
            script.async = true;
            script.dataset.apexchartsSrc = '';
            document.head.appendChild(script);
        }

        script.addEventListener('load', finalize, { once: true });
        script.addEventListener('error', () => reject(new Error(`Gagal mengunduh ApexCharts dari ${url}.`)), { once: true });
    });

    return apexChartsPromise;
};

/*
|--------------------------------------------------------------------------
| Pembungkus grafik (chart wrapper)
|--------------------------------------------------------------------------
| Menunda pembuatan instance sampai pustaka siap, lalu meneruskan pemanggilan
| metode umum ApexCharts. API `new ApexCharts(el, options)` dipertahankan agar
| komponen Alpine yang sudah ada tidak perlu diubah.
*/
class LazyApexChart {
    static __lazyWrapper = true;

    constructor(el, options) {
        this.destroyed = false;
        this.instance = null;
        this.ready = loadApexCharts()
            .then((ApexChartsLibrary) => {
                if (!this.destroyed) {
                    this.instance = new ApexChartsLibrary(el, options);
                }

                return this.instance;
            })
            .catch((error) => {
                console.error('Gagal memuat ApexCharts:', error);

                return null;
            });
    }

    /** Benar bila instance sudah terbentuk dan siap dipakai. */
    get isReady() {
        return this.instance !== null;
    }

    /** Jalankan callback setelah instance siap (tidak dipanggil bila gagal). */
    whenReady(callback) {
        return this.ready.then((instance) => (instance ? callback(instance) : undefined));
    }

    _call(method, args) {
        return this.ready.then((instance) => instance?.[method]?.(...args));
    }

    render() {
        return this._call('render', []);
    }

    updateOptions(...args) {
        return this._call('updateOptions', args);
    }

    updateSeries(...args) {
        return this._call('updateSeries', args);
    }

    appendData(...args) {
        return this._call('appendData', args);
    }

    appendSeries(...args) {
        return this._call('appendSeries', args);
    }

    addPoint(...args) {
        return this._call('addPoint', args);
    }

    toggleSeries(...args) {
        return this._call('toggleSeries', args);
    }

    showSeries(...args) {
        return this._call('showSeries', args);
    }

    hideSeries(...args) {
        return this._call('hideSeries', args);
    }

    zoomX(...args) {
        return this._call('zoomX', args);
    }

    dataURI(...args) {
        return this._call('dataURI', args);
    }

    setLocale(...args) {
        return this._call('setLocale', args);
    }

    destroy() {
        this.destroyed = true;

        return this._call('destroy', []).finally(() => {
            this.instance = null;
        });
    }
}

window.ApexCharts = LazyApexChart;

/** Factory ringkas: `const chart = window.createChart(el, options)`. */
window.createChart = (el, options) => new LazyApexChart(el, options);