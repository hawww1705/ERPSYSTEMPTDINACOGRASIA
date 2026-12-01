import './bootstrap';
import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;
window.refreshIcons = () => createIcons({ icons });

// Page cleanup hooks (for ApexCharts, event listeners, etc. during SPA swaps)
window.__erpCleanups = [];
window.__erpRegisterCleanup = (fn) => {
    if (typeof fn === 'function') window.__erpCleanups.push(fn);
};
window.__erpRunCleanups = () => {
    while (window.__erpCleanups.length) {
        const fn = window.__erpCleanups.pop();
        try { fn(); } catch (_) {}
    }
};

// Global Toast Store
Alpine.store('toasts', {
    items: [],
    add(message, type = 'success', title = null) {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type, title });
        setTimeout(() => this.remove(id), 4500);
    },
    remove(id) {
        this.items = this.items.filter(item => item.id !== id);
    }
});

// Global Theme & Layout Store
Alpine.store('ui', {
    dark: localStorage.getItem('dinaco_theme') === 'dark',
    sidebarCollapsed: localStorage.getItem('dinaco_sidebar') === 'collapsed',
    mobileSidebarOpen: false,
    commandOpen: false,

    init() {
        this.applyTheme();
    },

    toggleTheme() {
        this.dark = !this.dark;
        localStorage.setItem('dinaco_theme', this.dark ? 'dark' : 'light');
        this.applyTheme();
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.dark } }));
    },

    applyTheme() {
        document.documentElement.classList.toggle('dark', this.dark);
    },

    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('dinaco_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
        setTimeout(() => window.DinacoRouter?.positionSidebarPill(true), 310);
    }
});

// Count-up KPI helper
Alpine.data('countUp', (targetValue = 0, format = 'number', prefix = '', suffix = '') => ({
    display: '',
    target: Number(targetValue) || 0,
    init() {
        const duration = 760;
        const startTime = performance.now();
        const step = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = this.target * eased;
            this.display = this.formatValue(progress < 1 ? current : this.target);
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        };
        requestAnimationFrame(step);
    },
    formatValue(val) {
        if (format === 'currency') {
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }
        if (format === 'compact_currency') {
            if (val >= 1_000_000_000) {
                return 'Rp ' + (val / 1_000_000_000).toFixed(2).replace('.', ',') + ' M';
            }
            if (val >= 1_000_000) {
                return 'Rp ' + (val / 1_000_000).toFixed(1).replace('.', ',') + ' Jt';
            }
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }
        return `${prefix}${Math.round(val).toLocaleString('id-ID')}${suffix}`;
    }
}));

// Global Command Palette (Ctrl+K)
Alpine.data('commandPalette', (searchUrl) => ({
    query: '',
    loading: false,
    results: [],
    quickLinks: [
        { title: 'Dashboard Utama', subtitle: 'Ringkasan KPI & analitik harian', url: '/dashboard', badge: 'Utama', icon: 'layout-dashboard' },
        { title: 'Katalog Produk', subtitle: 'Paquito, Azano, Shunton & OEM', url: '/master/products', badge: 'Master', icon: 'sparkles' },
        { title: 'Formula / BOM', subtitle: 'Resep produk & kalkulasi HPP otomatis', url: '/bom', badge: 'Formula', icon: 'flask-conical' },
        { title: 'Work Order Produksi', subtitle: 'Jadwal produksi & status 1-klik', url: '/production', badge: 'Produksi', icon: 'factory' },
        { title: 'Quality Control', subtitle: 'Inspeksi batch aroma, tekstur, berat', url: '/qc', badge: 'QC', icon: 'shield-check' },
        { title: 'Purchase Order & GRN', subtitle: 'Pembelian bahan baku & penerimaan', url: '/purchasing', badge: 'Pembelian', icon: 'shopping-bag' },
        { title: 'Stok & Batch FEFO', subtitle: 'Pantau batch & kedaluwarsa per gudang', url: '/inventory', badge: 'Inventori', icon: 'boxes' },
        { title: 'Sales Order & Invoice', subtitle: 'Penjualan retail, online & mitra OEM', url: '/sales/orders', badge: 'Penjualan', icon: 'receipt' },
        { title: 'Laporan Bisnis (PDF / Excel)', subtitle: 'Penjualan, stok, produksi, HPP & AR/AP', url: '/reports', badge: 'Laporan', icon: 'bar-chart-3' },
    ],
    init() {
        window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                Alpine.store('ui').commandOpen = !Alpine.store('ui').commandOpen;
                if (Alpine.store('ui').commandOpen) {
                    this.$nextTick(() => this.$refs.cmdInput?.focus());
                }
            } else if (e.key === 'Escape' && Alpine.store('ui').commandOpen) {
                Alpine.store('ui').commandOpen = false;
            }
        });
    },
    async search() {
        const q = this.query.trim();
        if (q.length < 2) {
            this.results = [];
            return;
        }
        this.loading = true;
        try {
            const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                this.results = data.items || [];
            }
        } catch (err) {
            console.error(err);
        } finally {
            this.loading = false;
            this.$nextTick(() => window.refreshIcons());
        }
    }
}));

// Smooth Interactive SPA-Like Module Router (Persistent Glass Shell + Hover Prefetch + Spring Pill)
const DinacoRouter = {
    cache: new Map(),
    cacheTtlMs: 12000,
    navigating: false,
    hoverTimer: null,
    activeController: null,

    init() {
        const main = document.getElementById('erp-main-content');
        if (!main) return;

        main.addEventListener('animationend', () => {
            main.classList.remove('page-enter', 'is-entering');
        }, { once: true });

        this.positionSidebarPill(false);
        this.applyStagger(main);

        // Click interception for seamless internal navigation
        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const link = e.target.closest('a[href]');
            if (!link || !this.shouldInterceptLink(link)) return;

            e.preventDefault();
            this.navigate(link.href, { pushState: true, clickedLink: link });
        });

        // Hover prefetching for instant 0ms perceived transitions
        document.addEventListener('pointerenter', (e) => {
            const link = e.target?.closest?.('a[href]');
            if (!link || !this.shouldInterceptLink(link)) return;
            clearTimeout(this.hoverTimer);
            this.hoverTimer = setTimeout(() => this.prefetch(link.href), 55);
        }, true);

        document.addEventListener('pointerleave', (e) => {
            if (e.target?.closest?.('a[href]')) {
                clearTimeout(this.hoverTimer);
            }
        }, true);

        // Smooth GET filter/search form submissions inside main workspace
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form || form.method.toLowerCase() !== 'get') return;
            if (!form.closest('#erp-main-content')) return;
            if (form.hasAttribute('data-no-spa')) return;

            const action = form.getAttribute('action') || window.location.pathname;
            const url = new URL(action, window.location.origin);
            if (!this.isSpaPath(url)) return;

            e.preventDefault();
            const params = new URLSearchParams(new FormData(form));
            for (const [k, v] of [...params.entries()]) {
                if (v === '') params.delete(k);
            }
            url.search = params.toString();
            this.navigate(url.toString(), { pushState: true });
        });

        // Clear cache on any POST/PUT/DELETE submit so fresh data loads
        document.addEventListener('submit', (e) => {
            if (e.target?.method?.toLowerCase() !== 'get') {
                this.cache.clear();
            }
        });

        // Browser Back / Forward support
        window.addEventListener('popstate', () => {
            this.navigate(window.location.href, { pushState: false });
        });

        window.addEventListener('resize', () => this.positionSidebarPill(false));
    },

    isSpaPath(url) {
        if (url.origin !== window.location.origin) return false;
        const p = url.pathname;
        if (p === '/login' || p === '/logout') return false;
        if (p.endsWith('/pdf') || p.endsWith('/excel') || p.startsWith('/reports/pdf') || p.startsWith('/reports/excel')) return false;
        return true;
    },

    shouldInterceptLink(link) {
        if (link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return false;
        const target = link.getAttribute('target');
        if (target && target !== '_self') return false;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return false;

        try {
            const url = new URL(link.href, window.location.origin);
            return this.isSpaPath(url);
        } catch (_) {
            return false;
        }
    },

    async prefetch(href) {
        const now = Date.now();
        const existing = this.cache.get(href);
        if (existing && (now - existing.time) < this.cacheTtlMs) return;

        try {
            const res = await fetch(href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-ERP-SPA': '1' },
                credentials: 'same-origin'
            });
            if (res.ok && res.headers.get('content-type')?.includes('text/html') && !res.url.endsWith('/login')) {
                const html = await res.text();
                this.cache.set(href, { html, finalUrl: res.url, time: Date.now() });
            }
        } catch (_) {}
    },

    setProgress(pct, visible = true) {
        const bar = document.getElementById('erp-progress-bar');
        if (!bar) return;
        bar.style.opacity = visible ? '1' : '0';
        bar.style.width = `${pct}%`;
    },

    updateSidebarActive(targetUrl, clickedLink = null) {
        const nav = document.getElementById('erp-sidebar-nav');
        if (!nav) return;

        const links = [...nav.querySelectorAll('a.sidebar-link')];
        let matched = null;

        if (clickedLink && nav.contains(clickedLink)) {
            matched = clickedLink;
        } else {
            const targetPath = new URL(targetUrl, window.location.origin).pathname.replace(/\/$/, '') || '/';
            // Exact path match first, then longest prefix match
            matched = links.find(a => (new URL(a.href).pathname.replace(/\/$/, '') || '/') === targetPath);
            if (!matched) {
                const candidates = links
                    .map(a => ({ a, p: new URL(a.href).pathname.replace(/\/$/, '') || '/' }))
                    .filter(item => item.p !== '/' && targetPath.startsWith(item.p))
                    .sort((x, y) => y.p.length - x.p.length);
                matched = candidates[0]?.a || null;
            }
        }

        if (matched) {
            links.forEach(a => a.classList.remove('sidebar-link-active'));
            matched.classList.add('sidebar-link-active');
            this.positionSidebarPill(true, matched);
            matched.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    },

    positionSidebarPill(animate = true, explicitLink = null) {
        const nav = document.getElementById('erp-sidebar-nav');
        const pill = document.getElementById('sidebar-active-pill');
        if (!nav || !pill) return;

        const active = explicitLink || nav.querySelector('a.sidebar-link-active');
        if (!active) {
            pill.style.opacity = '0';
            return;
        }

        const navRect = nav.getBoundingClientRect();
        const linkRect = active.getBoundingClientRect();
        const topOffset = (linkRect.top - navRect.top) + nav.scrollTop;

        if (!animate) {
            const prevTransition = pill.style.transition;
            pill.style.transition = 'none';
            pill.style.transform = `translateY(${topOffset}px)`;
            pill.style.height = `${linkRect.height}px`;
            pill.style.opacity = '1';
            void pill.offsetHeight;
            pill.style.transition = prevTransition;
        } else {
            pill.style.transform = `translateY(${topOffset}px)`;
            pill.style.height = `${linkRect.height}px`;
            pill.style.opacity = '1';
        }
    },

    applyStagger(container) {
        if (!container) return;
        const targets = container.querySelectorAll('.glass-card, .glass-table tbody tr');
        targets.forEach((el, idx) => {
            if (idx < 10) {
                el.style.setProperty('--stagger-i', String(idx));
                el.classList.remove('erp-stagger-item');
                void el.offsetWidth;
                el.classList.add('erp-stagger-item');
                el.addEventListener('animationend', () => {
                    el.classList.remove('erp-stagger-item');
                }, { once: true });
            }
        });
    },

    clearStalePortals() {
        document.body.classList.remove('overflow-hidden');
        document.querySelectorAll('[data-erp-portal]').forEach((el) => el.remove());
    },

    async navigate(href, { pushState = true, clickedLink = null } = {}) {
        const main = document.getElementById('erp-main-content');
        if (!main) {
            window.location.href = href;
            return;
        }

        // Close overlays immediately for snappy UX
        Alpine.store('ui').mobileSidebarOpen = false;
        Alpine.store('ui').commandOpen = false;

        // Immediately glide sidebar pill for instant tactile feedback
        this.updateSidebarActive(href, clickedLink);

        if (this.activeController) {
            this.activeController.abort();
        }
        this.activeController = new AbortController();

        this.setProgress(28, true);
        main.classList.remove('is-entering', 'page-enter');
        main.classList.add('is-leaving');

        const leaveWait = new Promise(resolve => setTimeout(resolve, 135));

        try {
            let html = null;
            let finalUrl = href;

            const cached = this.cache.get(href);
            if (cached && (Date.now() - cached.time) < this.cacheTtlMs) {
                html = cached.html;
                finalUrl = cached.finalUrl;
                this.setProgress(75, true);
            } else {
                const fetchPromise = fetch(href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-ERP-SPA': '1' },
                    credentials: 'same-origin',
                    signal: this.activeController.signal
                });
                this.setProgress(62, true);
                const res = await fetchPromise;
                finalUrl = res.url;

                // If session expired or non-HTML response, perform normal full redirect
                if (!res.ok || !res.headers.get('content-type')?.includes('text/html') || finalUrl.endsWith('/login')) {
                    window.location.href = href;
                    return;
                }
                html = await res.text();
                this.cache.set(href, { html, finalUrl, time: Date.now() });
            }

            await leaveWait;
            this.setProgress(90, true);

            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newMain = doc.getElementById('erp-main-content');
            if (!newMain) {
                window.location.href = href;
                return;
            }

            // Cleanup previous page charts, Alpine bindings & teleported modal/drawer portals
            window.__erpRunCleanups();
            try { Alpine.destroyTree(main); } catch (_) {}
            this.clearStalePortals();

            // Swap main content
            main.innerHTML = newMain.innerHTML;
            document.title = doc.title || document.title;

            // Sync notifications bell dropdown seamlessly
            const oldNotif = document.getElementById('erp-notifications-slot');
            const newNotif = doc.getElementById('erp-notifications-slot');
            if (oldNotif && newNotif) {
                try { Alpine.destroyTree(oldNotif); } catch (_) {}
                oldNotif.innerHTML = newNotif.innerHTML;
                Alpine.initTree(oldNotif);
            }

            if (pushState) {
                history.pushState({ url: finalUrl }, '', finalUrl);
            }

            // Re-sync sidebar active state in case of redirect
            this.updateSidebarActive(finalUrl);

            // Reset scroll smoothly to top of workspace
            window.scrollTo({ top: 0, behavior: 'instant' });

            // Trigger smooth entrance + staggered card cascade
            main.classList.remove('is-leaving');
            void main.offsetWidth;
            main.classList.add('is-entering');
            main.addEventListener('animationend', () => {
                main.classList.remove('is-entering', 'page-enter');
            }, { once: true });
            this.applyStagger(main);

            // Re-init Alpine components, Lucide icons, and inline page scripts (ApexCharts)
            Alpine.initTree(main);
            window.refreshIcons();

            const scriptNodes = main.querySelectorAll('script');
            scriptNodes.forEach((oldScript) => {
                const fresh = document.createElement('script');
                if (oldScript.src) {
                    fresh.src = oldScript.src;
                } else {
                    fresh.textContent = oldScript.textContent;
                }
                oldScript.replaceWith(fresh);
            });

            this.setProgress(100, true);
            setTimeout(() => this.setProgress(0, false), 240);
        } catch (err) {
            if (err?.name === 'AbortError') return;
            window.location.href = href;
        }
    }
};

window.DinacoRouter = DinacoRouter;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    window.refreshIcons();
    DinacoRouter.init();
});
