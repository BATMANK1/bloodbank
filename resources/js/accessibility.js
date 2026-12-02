/**
 * Accessibility menu: each switch adds or removes a class on <html> and
 * remembers the choice in localStorage (read again in layouts/partials/a11y-head).
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-a11y-toggle]').forEach((input) => {
        const name = input.dataset.a11yToggle;
        input.checked = document.documentElement.classList.contains(name);

        input.addEventListener('change', () => {
            document.documentElement.classList.toggle(name, input.checked);
            try {
                localStorage.setItem(name, input.checked ? '1' : '0');
            } catch {
                // Storage can be blocked (private mode); the option then lasts for this page only.
            }
        });
    });
});
