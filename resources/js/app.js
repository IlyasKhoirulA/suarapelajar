import './bootstrap';

const menuToggle = document.querySelector('#menu-toggle');
const navigation = document.querySelector('#main-navigation');

if (menuToggle && navigation) {
    menuToggle.addEventListener('click', () => {
        const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';

        menuToggle.setAttribute('aria-expanded', String(!isExpanded));
        menuToggle.setAttribute('aria-label', isExpanded ? 'Buka menu navigasi' : 'Tutup menu navigasi');
        navigation.classList.toggle('hidden', isExpanded);
    });

    navigation.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            navigation.classList.add('hidden');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Buka menu navigasi');
        });
    });
}

const lightbox = document.querySelector('#gallery-lightbox');
const lightboxImage = document.querySelector('#lightbox-image');
const lightboxTitle = document.querySelector('#lightbox-title');
const lightboxCaption = document.querySelector('#lightbox-caption');
const lightboxClose = document.querySelector('#lightbox-close');

if (lightbox && lightboxImage && lightboxTitle && lightboxCaption && lightboxClose) {
    document.querySelectorAll('.gallery-open').forEach((button) => {
        button.addEventListener('click', () => {
            lightboxImage.src = button.dataset.image;
            lightboxImage.alt = button.dataset.title ?? '';
            lightboxTitle.textContent = button.dataset.title ?? '';
            lightboxCaption.textContent = button.dataset.caption ?? '';
            lightbox.showModal();
        });
    });

    lightboxClose.addEventListener('click', () => lightbox.close());
    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox) lightbox.close();
    });
}

const adminSidebar = document.querySelector('#admin-sidebar');
const adminShell = document.querySelector('#admin-shell');
const adminMain = document.querySelector('#admin-main');
const adminOverlay = document.querySelector('#admin-sidebar-overlay');
const mobileSidebarOpen = document.querySelector('#admin-mobile-open');
const mobileSidebarClose = document.querySelector('#admin-mobile-close');
const desktopSidebarToggles = document.querySelectorAll('#admin-desktop-toggle, #admin-sidebar-collapse');

if (adminSidebar && adminShell && adminMain && adminOverlay && mobileSidebarOpen) {
    const closeMobileSidebar = () => {
        adminSidebar.classList.add('-translate-x-full');
        adminSidebar.classList.remove('translate-x-0');
        adminOverlay.classList.add('hidden');
        adminOverlay.setAttribute('aria-hidden', 'true');
        adminOverlay.setAttribute('tabindex', '-1');
        mobileSidebarOpen.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
    };

    const openMobileSidebar = () => {
        adminSidebar.classList.remove('-translate-x-full');
        adminSidebar.classList.add('translate-x-0');
        adminOverlay.classList.remove('hidden');
        adminOverlay.setAttribute('aria-hidden', 'false');
        adminOverlay.removeAttribute('tabindex');
        mobileSidebarOpen.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        mobileSidebarClose?.focus();
    };

    mobileSidebarOpen.addEventListener('click', openMobileSidebar);
    mobileSidebarClose?.addEventListener('click', closeMobileSidebar);
    adminOverlay.addEventListener('click', closeMobileSidebar);

    adminSidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) closeMobileSidebar();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileSidebarOpen.getAttribute('aria-expanded') === 'true') {
            closeMobileSidebar();
            mobileSidebarOpen.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) closeMobileSidebar();
    });

    desktopSidebarToggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const collapsed = adminShell.classList.toggle('admin-sidebar-collapsed');
            adminSidebar.classList.toggle('lg:w-20', collapsed);
            adminSidebar.classList.toggle('lg:w-72', !collapsed);
            adminMain.classList.toggle('lg:ml-20', collapsed);
            adminMain.classList.toggle('lg:ml-72', !collapsed);

            adminSidebar.querySelectorAll('[data-sidebar-label]').forEach((label) => {
                label.classList.toggle('lg:hidden', collapsed);
            });

            adminSidebar.querySelectorAll('.admin-nav-link').forEach((link) => {
                link.classList.toggle('lg:justify-center', collapsed);
                link.classList.toggle('lg:px-0', collapsed);
            });

            adminSidebar.querySelectorAll('#admin-sidebar-collapse svg').forEach((icon) => {
                icon.classList.toggle('rotate-180', collapsed);
            });

            desktopSidebarToggles.forEach((button) => {
                button.setAttribute('aria-expanded', String(!collapsed));
                button.setAttribute('aria-label', collapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar');
            });
        });
    });
}

if (document.querySelector('[data-news-form]')) {
    import('./admin/news-editor.js');
}

if (document.querySelector('[data-article-form]')) {
    import('./admin/article-editor.js');
}

if (document.querySelector('[data-event-form]')) {
    import('./admin/event-editor.js');
}