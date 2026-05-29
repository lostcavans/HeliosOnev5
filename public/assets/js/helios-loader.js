(function () {
    const loader = document.getElementById('heliosPageLoader');

    if (!loader) {
        return;
    }

    function hideLoader() {
        window.setTimeout(function () {
            loader.classList.add('is-hidden');
        }, 250);
    }

    if (document.readyState === 'complete') {
        hideLoader();
    } else {
        window.addEventListener('load', hideLoader);
    }

    window.setTimeout(hideLoader, 2500);

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a');

        if (!link) {
            return;
        }

        const href = link.getAttribute('href') || '';

        if (
            href === '' ||
            href === '#' ||
            href.startsWith('javascript:') ||
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        try {
            const url = new URL(link.href);
            if (url.origin !== window.location.origin) {
                return;
            }
        } catch (e) {
            return;
        }

        loader.classList.remove('is-hidden');
    });

    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!form || form.hasAttribute('data-no-loader')) {
            return;
        }

        loader.classList.remove('is-hidden');
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            hideLoader();
        }
    });
})();
