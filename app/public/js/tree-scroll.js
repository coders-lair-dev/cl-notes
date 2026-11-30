document.addEventListener('DOMContentLoaded', () => {
    const active = document.querySelector('.app-tree li.active > a');
    if (!active) return;

    function scrollToActive() {
        active.scrollIntoView({block: 'center', behavior: 'instant'});
    }

    scrollToActive();

    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;

        const row = active.getBoundingClientRect();
        const panel = active.closest('.app-tree').getBoundingClientRect();
        if (row.top < panel.top || row.bottom > panel.bottom) scrollToActive();
    });
});
