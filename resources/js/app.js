import './bootstrap';
import Alpine from 'alpinejs';

window.initSignatureCanvas = function (canvas, onUpdateCallback) {
    if (!canvas) return null;
    const ctx = canvas.getContext('2d');
    let drawing = false;
    let hasDrawn = false;

    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    const getPos = (e) => {
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / (rect.width || 1);
        const scaleY = canvas.height / (rect.height || 1);
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: (clientX - rect.left) * scaleX,
            y: (clientY - rect.top) * scaleY,
        };
    };

    const start = (e) => {
        e.preventDefault();
        drawing = true;
        hasDrawn = true;
        const p = getPos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    };

    const move = (e) => {
        if (!drawing) return;
        e.preventDefault();
        const p = getPos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    };

    const end = () => {
        if (!drawing) return;
        drawing = false;
        if (hasDrawn && typeof onUpdateCallback === 'function') {
            onUpdateCallback(canvas.toDataURL('image/png'));
        }
    };

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', end);

    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    window.addEventListener('touchend', end);

    return {
        clear() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hasDrawn = false;
            if (typeof onUpdateCallback === 'function') {
                onUpdateCallback('');
            }
        },
        toDataURL() {
            return hasDrawn ? canvas.toDataURL('image/png') : '';
        },
    };
};

window.createSpreadsheetZoom = function (storageKey = 'ag_spreadsheet_zoom') {
    const MIN_ZOOM = 70;
    const MAX_ZOOM = 150;
    const STEP = 10;
    let initial = 100;

    try {
        const saved = parseInt(localStorage.getItem(storageKey) || '100', 10);
        if (!Number.isNaN(saved) && saved >= MIN_ZOOM && saved <= MAX_ZOOM) {
            initial = Math.round(saved / STEP) * STEP;
        }
    } catch (_) {}

    return {
        tableZoom: initial,
        tableZoomScale: (initial / 100).toFixed(2),
        tableZoomMin: MIN_ZOOM,
        tableZoomMax: MAX_ZOOM,
        setTableZoom(val) {
            const clamped = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, Math.round(Number(val) / STEP) * STEP));
            this.tableZoom = clamped;
            this.tableZoomScale = (clamped / 100).toFixed(2);
            try {
                localStorage.setItem(storageKey, String(clamped));
            } catch (_) {}
        },
        zoomOut() {
            this.setTableZoom(this.tableZoom - STEP);
        },
        zoomIn() {
            this.setTableZoom(this.tableZoom + STEP);
        },
        resetZoom() {
            this.setTableZoom(100);
        },
    };
};

window.initJurnalGuruPwa = function () {
    const pathname = window.location.pathname || '/';
    const isStudentPortal = pathname === '/nilai-murid' || pathname.startsWith('/nilai-murid/');
    const pwaMeta = document.querySelector('meta[name="jurnalguru-pwa"][content="1"]');

    const state = {
        deferredPrompt: null,
        isStandalone: false,
        isIos: false,
        canPrompt: false,
    };

    const detectStandalone = () => {
        try {
            return (
                window.matchMedia('(display-mode: standalone)').matches ||
                window.navigator.standalone === true
            );
        } catch (_) {
            return false;
        }
    };

    const detectIos = () => {
        const ua = window.navigator.userAgent || '';
        return (
            /iPad|iPhone|iPod/.test(ua) ||
            (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1)
        );
    };

    const emitState = () => {
        state.isStandalone = detectStandalone();
        state.isIos = detectIos();
        state.canPrompt = Boolean(state.deferredPrompt);
        window.__jgPwaState = {
            isStandalone: state.isStandalone,
            isIos: state.isIos,
            canPrompt: state.canPrompt,
        };
        window.dispatchEvent(new CustomEvent('pwa-state-change', { detail: window.__jgPwaState }));
    };

    window.triggerJurnalGuruInstall = async function () {
        if (state.isStandalone) {
            return;
        }

        if (state.deferredPrompt) {
            const promptEvent = state.deferredPrompt;
            state.deferredPrompt = null;
            emitState();
            try {
                promptEvent.prompt();
                await promptEvent.userChoice;
            } catch (_) {}
            emitState();
            return;
        }

        window.dispatchEvent(
            new CustomEvent('open-pwa-install-guide', {
                detail: { isIos: state.isIos },
            })
        );
    };

    window.createPwaInstallWidget = function () {
        const initial = window.__jgPwaState || {
            isStandalone: detectStandalone(),
            isIos: detectIos(),
            canPrompt: false,
        };
        return {
            isStandalone: initial.isStandalone,
            isIos: initial.isIos,
            canPrompt: initial.canPrompt,
            init() {
                const sync = (e) => {
                    const detail = e && e.detail ? e.detail : window.__jgPwaState;
                    if (!detail) return;
                    this.isStandalone = Boolean(detail.isStandalone);
                    this.isIos = Boolean(detail.isIos);
                    this.canPrompt = Boolean(detail.canPrompt);
                };
                window.addEventListener('pwa-state-change', sync);
                sync();
            },
            install() {
                if (typeof window.triggerJurnalGuruInstall === 'function') {
                    window.triggerJurnalGuruInstall();
                }
            },
        };
    };

    // Jangan pernah mendaftarkan Service Worker atau prompt PWA di Portal Nilai Murid
    if (isStudentPortal || !pwaMeta) {
        return;
    }

    emitState();

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        state.deferredPrompt = e;
        emitState();
    });

    window.addEventListener('appinstalled', () => {
        state.deferredPrompt = null;
        state.isStandalone = true;
        window.__jgPwaState = {
            isStandalone: true,
            isIos: state.isIos,
            canPrompt: false,
        };
        window.dispatchEvent(new CustomEvent('pwa-state-change', { detail: window.__jgPwaState }));
    });

    try {
        const displayMedia = window.matchMedia('(display-mode: standalone)');
        if (typeof displayMedia.addEventListener === 'function') {
            displayMedia.addEventListener('change', emitState);
        }
    } catch (_) {}

    const isSecure =
        window.isSecureContext ||
        window.location.hostname === 'localhost' ||
        window.location.hostname === '127.0.0.1';

    if ('serviceWorker' in navigator && isSecure) {
        window.addEventListener('load', () => {
            navigator.serviceWorker
                .register('/sw.js', { scope: '/' })
                .catch(() => {});
        });
    }
};

window.initJurnalGuruPwa();

window.Alpine = Alpine;
Alpine.start();
