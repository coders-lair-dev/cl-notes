(() => {
    const storageKey = 'cl-notes.sidebar-width';
    const defaultWidth = 350;
    const separatorWidth = 8;
    const maximumWidth = 10000;
    const root = document.documentElement;

    let preferredWidth = defaultWidth;
    let separator;
    let drag;

    function restoreWidth() {
        try {
            const saved = localStorage.getItem(storageKey);
            const width = Number(saved);
            preferredWidth = saved !== null && /^[1-9]\d*$/.test(saved) && width <= maximumWidth
                ? width
                : defaultWidth;
        } catch {
            // Keep the current preference when storage is unavailable.
        }
    }

    function applyWidth(requestedWidth = drag?.width ?? preferredWidth, persist = false) {
        const available = Math.max(0, window.innerWidth - separatorWidth);
        const min = Math.min(180, Math.floor(available * 0.4));
        const max = Math.min(maximumWidth, Math.max(min, available - 320));
        const clamp = (width) => Math.min(max, Math.max(min, Math.round(width)));
        const width = clamp(requestedWidth);

        root.style.setProperty('--sidebar-width', `${width}px`);
        if (separator) {
            separator.setAttribute('aria-valuemin', min);
            separator.setAttribute('aria-valuemax', max);
            separator.setAttribute('aria-valuenow', width);
        }
        if (persist && width !== clamp(preferredWidth)) saveWidth(width);
    }

    function saveWidth(width) {
        preferredWidth = width;
        try {
            localStorage.setItem(storageKey, String(width));
        } catch {
            // The new width remains active on this page.
        }
    }

    // Set the grid tracks before the browser renders the body.
    restoreWidth();
    root.style.setProperty('--sidebar-separator-width', `${separatorWidth}px`);
    applyWidth();

    document.addEventListener('DOMContentLoaded', () => {
        const tree = document.querySelector('.app-tree');
        if (!tree) return;

        tree.id = 'app-tree';
        separator = document.createElement('div');
        separator.className = 'app-sidebar-separator';
        separator.tabIndex = 0;
        separator.setAttribute('role', 'separator');
        separator.setAttribute('aria-orientation', 'vertical');
        separator.setAttribute('aria-label', root.dataset.sidebarLabel);
        separator.setAttribute('aria-controls', tree.id);
        tree.after(separator);
        applyWidth();

        separator.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || drag) return;

            event.preventDefault();
            separator.focus({preventScroll: true});
            separator.setPointerCapture(event.pointerId);
            drag = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startWidth: tree.offsetWidth,
            };
            document.body.classList.add('is-resizing-sidebar');
        });

        function draggedWidth(clientX) {
            const delta = clientX - drag.startX;
            return delta === 0 ? undefined : drag.startWidth + delta;
        }

        separator.addEventListener('pointermove', (event) => {
            if (event.pointerId !== drag?.pointerId) return;

            drag.width = draggedWidth(event.clientX);
            applyWidth();
        });

        function finishDrag(event) {
            if (event.pointerId !== drag?.pointerId) return;

            const requestedWidth = event.type === 'pointerup' ? draggedWidth(event.clientX) : undefined;
            drag = undefined;
            document.body.classList.remove('is-resizing-sidebar');
            applyWidth(requestedWidth, requestedWidth !== undefined);
        }

        separator.addEventListener('pointerup', finishDrag);
        separator.addEventListener('pointercancel', finishDrag);
        separator.addEventListener('lostpointercapture', finishDrag);

        separator.addEventListener('keydown', (event) => {
            if (drag || (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight')) return;

            event.preventDefault();
            const step = event.key === 'ArrowLeft' ? -16 : 16;
            applyWidth(tree.offsetWidth + step, true);
        });
    });

    window.addEventListener('resize', () => applyWidth());
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        restoreWidth();
        applyWidth();
    });
})();
