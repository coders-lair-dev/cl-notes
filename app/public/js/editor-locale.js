(() => {
    const form = document.querySelector('.app-locale-form');
    const editor = document.querySelector('textarea[data-locale-confirm]');
    if (!form || !editor) return;

    form.addEventListener('submit', (event) => {
        if (editor.value !== editor.defaultValue && !window.confirm(editor.dataset.localeConfirm)) {
            event.preventDefault();
        }
    });
})();
