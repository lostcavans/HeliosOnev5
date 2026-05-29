(function () {
    const wrap = document.querySelector('[data-helios-notifications]');
    if (!wrap) {
        return;
    }

    const button = wrap.querySelector('[data-notification-toggle]');
    const dropdown = wrap.querySelector('[data-notification-dropdown]');

    if (!button || !dropdown) {
        return;
    }

    function closeDropdown() {
        button.classList.remove('is-open');
        dropdown.classList.remove('is-open');
        button.setAttribute('aria-expanded', 'false');
    }

    function openDropdown() {
        button.classList.add('is-open');
        dropdown.classList.add('is-open');
        button.setAttribute('aria-expanded', 'true');
    }

    button.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (dropdown.classList.contains('is-open')) {
            closeDropdown();
        } else {
            openDropdown();
        }
    });

    document.addEventListener('click', function (event) {
        if (!wrap.contains(event.target)) {
            closeDropdown();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeDropdown();
        }
    });
})();
