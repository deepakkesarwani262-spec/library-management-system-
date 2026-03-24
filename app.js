document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
        const message = element.getAttribute('data-confirm') || 'Are you sure?';

        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
});

const navToggle = document.querySelector('[data-nav-toggle]');
const sidebar = document.querySelector('[data-sidebar]');

if (navToggle && sidebar) {
    navToggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('is-open');
        navToggle.setAttribute('aria-expanded', String(isOpen));
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 720) {
            sidebar.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        }
    });
}
