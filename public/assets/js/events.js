document.addEventListener('DOMContentLoaded', () => {
    const empty = document.getElementById('no-events-state');
    if (!empty) return;
    const modal = document.getElementById('no-events-modal');
    if (modal) modal.hidden = false;

    document.querySelectorAll('[data-modal-close="no-events-modal"]').forEach((node) => {
        node.addEventListener('click', () => {
            const m = document.getElementById('no-events-modal');
            if (m) m.hidden = true;
        });
    });
});
