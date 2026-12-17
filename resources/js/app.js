import * as bootstrap from 'bootstrap';
import L from 'leaflet';

window.bootstrap = bootstrap;
window.L = L;

// Sidebar drawer toggle for mobile
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('kbSidebar');
    const backdrop = document.getElementById('kbSidebarBackdrop');
    const toggles = document.querySelectorAll('[data-kb-sidebar-toggle]');

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    };

    toggles.forEach((btn) => {
        btn.addEventListener('click', () => {
            sidebar?.classList.toggle('open');
            backdrop?.classList.toggle('show');
        });
    });

    backdrop?.addEventListener('click', closeSidebar);

    // Indikator navigasi instan + prefetch ringan saat sentuh/hover bottom nav & sidebar
    const bar = document.createElement('div');
    bar.className = 'kb-nav-progress';
    document.body.appendChild(bar);

    const prefetched = new Set();
    const prefetch = (href) => {
        if (!href || prefetched.has(href) || !href.startsWith(window.location.origin)) return;
        prefetched.add(href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = href;
        document.head.appendChild(link);
    };

    document.querySelectorAll('.kb-bottom-nav a, .kb-sidebar a').forEach((a) => {
        a.addEventListener('touchstart', () => prefetch(a.href), { passive: true });
        a.addEventListener('mouseenter', () => prefetch(a.href), { passive: true });
        a.addEventListener('click', (e) => {
            if (!e.metaKey && !e.ctrlKey && !e.shiftKey && a.target !== '_blank') {
                bar.classList.add('active');
            }
        });
    });

    window.addEventListener('pageshow', () => bar.classList.remove('active'));
});
