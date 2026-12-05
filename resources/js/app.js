/**
 * Magicor – plain JavaScript helpers driven by data-* attributes in Blade views.
 * Alpine comes with Livewire and is used for the small phone interactions (`copier` below).
 */
import { startMagicBackground } from './magic-background.js';

document.addEventListener('DOMContentLoaded', () => {
    // The top bar is see-through over the castle of the admin dashboard until the page is scrolled.
    if (document.body.classList.contains('has-castle')) {
        const showBar = () => document.body.classList.toggle('is-scrolled', window.scrollY > 12);
        window.addEventListener('scroll', showBar, { passive: true });
        showBar();
    }

    // Dropdowns (<details data-dropdown>): close when clicking outside or pressing Escape.
    const dropdowns = document.querySelectorAll('details[data-dropdown]');

    document.addEventListener('click', (event) => {
        dropdowns.forEach((dropdown) => {
            if (dropdown.open && !dropdown.contains(event.target)) {
                dropdown.open = false;
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            dropdowns.forEach((dropdown) => (dropdown.open = false));
        }
    });

    // Mobile sidebar: [data-sidebar-toggle] buttons slide [data-sidebar] in/out.
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');

    const setSidebar = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay?.classList.toggle('hidden', !open);
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            setSidebar(sidebar.classList.contains('-translate-x-full'));
        });
    });

    overlay?.addEventListener('click', () => setSidebar(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setSidebar(false);
    });

    // Modals (<dialog data-modal="name">), opened by [data-modal-open="name"].
    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const dialog = document.querySelector(`dialog[data-modal="${button.dataset.modalOpen}"]`);
            dialog?.showModal();
        });
    });

    document.querySelectorAll('dialog[data-modal]').forEach((dialog) => {
        // Re-open after a validation error.
        if (dialog.dataset.modalShow) {
            dialog.showModal();
        }

        // Close via [data-modal-close] or by clicking the backdrop.
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog || event.target.closest('[data-modal-close]')) {
                dialog.close();
            }
        });
    });

    // Forms that must not be sent twice by a double click: <form data-submit-once>.
    document.querySelectorAll('[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            button.disabled = true;
            if (button.dataset.busyLabel) button.textContent = button.dataset.busyLabel;
        });
    });

    // Back button: the browser may restore the page with its buttons still disabled.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && document.querySelector('[data-submit-once]')) location.reload();
    });

    // Password and confirmation must be equal: <form data-match-passwords="message">.
    document.querySelectorAll('[data-match-passwords]').forEach((form) => {
        const { password, password_confirmation: confirmation } = form.elements;
        if (!confirmation) return;
        form.addEventListener('input', () => {
            confirmation.setCustomValidity(password.value === confirmation.value ? '' : form.dataset.matchPasswords);
        });
    });

    // Copy buttons: <button data-copy="#input-id">.
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const input = document.querySelector(button.dataset.copy);
            if (!input) return;
            const original = button.textContent;
            try {
                await navigator.clipboard.writeText(input.value);
                button.textContent = 'Copied';
            } catch {
                input.select();
                button.textContent = 'Press Ctrl+C';
            }
            setTimeout(() => (button.textContent = original), 1500);
        });
    });

    // Flash messages: hide after N milliseconds (data-autohide="2000").
    document.querySelectorAll('[data-autohide]').forEach((element) => {
        const delay = parseInt(element.dataset.autohide, 10) || 2000;
        setTimeout(() => {
            element.classList.add('transition-opacity', 'duration-300', 'opacity-0');
            setTimeout(() => element.remove(), 300);
        }, delay);
    });
});

// Opening animation: the first page of a browser session, and every [data-intro-replay] button.
const playIntro = () => import('./intro.js').then((intro) => intro.playIntro()).catch(() => {
    document.documentElement.classList.remove('intro-on');
    document.querySelectorAll('body > [inert]').forEach((element) => (element.inert = false));
});

document.addEventListener('DOMContentLoaded', () => {
    startMagicBackground();
    if (document.documentElement.classList.contains('intro-on')) playIntro();
    document.querySelectorAll('[data-intro-replay]').forEach((button) => button.addEventListener('click', playIntro));
});

// Alpine: x-data="copier('text')" with copy and share. Both report through the toast (components/copy-toast).
document.addEventListener('alpine:init', () => {
    // Joining Growth on the admin dashboard: the day under the pointer. points = [day, members, new members]
    window.Alpine.data('growthChart', (points, max) => ({
        points, max, at: null,
        get x() { return this.at / (points.length - 1) * 100; },
        go(index) { this.at = Math.max(0, Math.min(points.length - 1, index)); },
        step(by) { this.go((this.at ?? points.length - 1) + by); },
        move(event) {
            const box = this.$refs.plot.getBoundingClientRect();
            this.go(Math.round((event.clientX - box.left) / box.width * (points.length - 1)));
        },
    }));

    window.Alpine.data('copier', (value) => ({
        async copy() {
            let done = true;
            try {
                await navigator.clipboard.writeText(value);
            } catch {
                // Phones that open the site by IP address have no clipboard API: copy through a hidden field.
                const field = Object.assign(document.createElement('textarea'), { value, readOnly: true });
                field.style.cssText = 'position:fixed;opacity:0';
                document.body.append(field);
                field.select();
                done = document.execCommand('copy');
                field.remove();
            }
            this.$dispatch('toast', done ? 'Copied!' : 'Could not copy');
        },
        async share() {
            if (!navigator.share) return this.copy();
            try {
                await navigator.share({ title: 'MAGICOR demo', text: 'Join the MAGICOR simulation. Demo credits only, no real money.', url: value });
            } catch (error) {
                if (error.name !== 'AbortError') this.copy();   // AbortError: the person closed the share sheet
            }
        },
    }));
});
