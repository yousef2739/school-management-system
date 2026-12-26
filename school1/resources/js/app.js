import { Modal, Tooltip } from 'bootstrap';

const login = document.querySelector('#login[data-login-errors]');
if (login) {
    Modal.getOrCreateInstance(login).show();
}

document.querySelector('#preloader')?.remove();

const scrollToTop = document.querySelector('#scroll-to-top');
if (scrollToTop) {
    const updateScrollControl = () => {
        scrollToTop.style.bottom = window.scrollY > 1 ? '10px' : '-100px';
        scrollToTop.classList.toggle('show', window.scrollY > 100);
    };
    updateScrollControl();
    window.addEventListener('scroll', updateScrollControl, { passive: true });
    scrollToTop.addEventListener('click', event => {
        event.preventDefault();
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
    });
}

document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
    Tooltip.getOrCreateInstance(element);
});

for (const [selector, state] of [['.sidenav-toggler', 'nav_open'], ['.topbar-toggler', 'topbar_open']]) {
    document.querySelector(selector)?.addEventListener('click', event => {
        const expanded = document.documentElement.classList.toggle(state);
        event.currentTarget.classList.toggle('toggled', expanded);
        event.currentTarget.setAttribute('aria-expanded', String(expanded));
    });
}

document.querySelector('[data-select="checkbox"]')?.addEventListener('change', event => {
    document.querySelectorAll('.task-select').forEach(checkbox => {
        checkbox.checked = event.currentTarget.checked;
    });
});
