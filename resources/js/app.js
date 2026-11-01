/**
 * NSD SOFT Frontend Client Pipeline (2026 Edition)
 * Supports Inertia.js SPA bridging alongside Reactive Blade Micro-Frontends.
 */

// Reactive Cart Drawer Store & Interaction Engine
class NSDCartDrawer {
    constructor() {
        this.isOpen = false;
        this.items = [];
        this.subtotal = 0;
        this.freeShippingThreshold = 2000;
        this.init();
    }

    init() {
        document.addEventListener('DOMContentLoaded', () => {
            const floatingBtn = document.getElementById('floating-cart-btn');
            if (floatingBtn) {
                floatingBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.toggle();
                });
            }

            const closeBtn = document.getElementById('nsd-cart-close');
            const backdrop = document.getElementById('nsd-cart-backdrop');
            if (closeBtn) closeBtn.addEventListener('click', () => this.close());
            if (backdrop) backdrop.addEventListener('click', () => this.close());

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen) {
                    this.close();
                }
            });
        });
    }

    open() {
        this.isOpen = true;
        const drawer = document.getElementById('nsd-cart-drawer');
        const backdrop = document.getElementById('nsd-cart-backdrop');
        if (drawer) drawer.classList.add('open');
        if (backdrop) backdrop.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    close() {
        this.isOpen = false;
        const drawer = document.getElementById('nsd-cart-drawer');
        const backdrop = document.getElementById('nsd-cart-backdrop');
        if (drawer) drawer.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
        document.body.style.overflow = '';
    }

    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }
}

window.NSDCart = new NSDCartDrawer();

// Inertia.js Client Bootstrapper (For progressive SPA page routes)
export function initInertiaApp() {
    const el = document.getElementById('app');
    if (el && el.dataset && el.dataset.page) {
        import('@inertiajs/vue3').then(({ createInertiaApp }) => {
            import('vue').then(({ createApp, h }) => {
                createInertiaApp({
                    resolve: name => import(`./Pages/${name}.vue`),
                    setup({ el, App, props, plugin }) {
                        createApp({ render: () => h(App, props) })
                            .use(plugin)
                            .mount(el);
                    },
                });
            });
        });
    }
}

if (typeof document !== 'undefined') {
    initInertiaApp();
}

// Open the real storefront search without injecting unapproved campaign content.
if (typeof document !== 'undefined') {
    document.addEventListener('keydown', (event) => {
        if (!(event.ctrlKey || event.metaKey) || event.altKey || event.key.toLowerCase() !== 'k') return;

        const searchInput = document.getElementById('search');
        if (!searchInput) return;

        event.preventDefault();
        searchInput.focus();
        searchInput.select();
    });
}
