document.addEventListener('DOMContentLoaded', () => {
    const tree = document.querySelector('.app-tree');
    if (!tree) return;

    const storageKey = 'cl-notes.tree-collapsed';
    const toggles = tree.querySelectorAll('.app-tree-toggle');
    const active = tree.querySelector('li.active');
    let collapsedPaths = new Set();

    function setExpanded(toggle, expanded) {
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.parentElement.lastElementChild.hidden = !expanded;
    }

    function restoreTree() {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey));
            const valid = Array.isArray(saved) && saved.every(path => typeof path === 'string');
            collapsedPaths = new Set(valid ? saved : []);
        } catch (error) {
            if (error instanceof SyntaxError) collapsedPaths = new Set();
        }

        for (const toggle of toggles) {
            setExpanded(toggle, !collapsedPaths.has(toggle.dataset.treePath));
        }

        // Reveal only ancestors of the active row, leaving the preference set intact.
        let ancestor = active?.parentElement.closest('li');
        while (ancestor) {
            const toggle = ancestor.querySelector(':scope > .app-tree-toggle');
            setExpanded(toggle, true);
            ancestor = ancestor.parentElement.closest('li');
        }
    }

    for (const toggle of toggles) {
        toggle.addEventListener('click', () => {
            const path = toggle.dataset.treePath;
            const expanded = toggle.getAttribute('aria-expanded') === 'false';
            setExpanded(toggle, expanded);

            if (expanded) {
                collapsedPaths.delete(path);
            } else {
                collapsedPaths.add(path);
            }
            try {
                localStorage.setItem(storageKey, JSON.stringify([...collapsedPaths]));
            } catch {
                // Keep the new preference on this page if storage is unavailable.
            }
        });
    }

    restoreTree();
    for (const toggle of toggles) toggle.hidden = false;

    window.addEventListener('pageshow', event => {
        if (event.persisted) restoreTree();
    });
});
