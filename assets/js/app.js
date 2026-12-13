/**
 * FST Digital Repository - Client-side UI Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
    // Mobile nav toggle
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const isOpen = navMenu.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Dismissible flash alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // PDF Preview fullscreen toggle
    const fsBtn = document.getElementById('pdfFullscreenBtn');
    const viewerBox = document.getElementById('pdfViewerBox');
    if (fsBtn && viewerBox) {
        fsBtn.addEventListener('click', () => {
            viewerBox.classList.toggle('fullscreen');
        });
    }
});
