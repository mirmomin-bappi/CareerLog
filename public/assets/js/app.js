/**
 * CareerLog Client-Side Interactions
 * - Dynamic EERM interview subtype toggling (TECHNICAL vs HR vs FINAL)
 * - Delete confirmation prompts
 */
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('interview_type');
    const techSection = document.getElementById('technical-subtype-fields');
    const hrSection = document.getElementById('hr-subtype-fields');

    function syncInterviewSubtypes() {
        if (!typeSelect || !techSection || !hrSection) return;
        const val = typeSelect.value;
        techSection.classList.toggle('d-none', val !== 'TECHNICAL');
        hrSection.classList.toggle('d-none', val !== 'HR');
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', syncInterviewSubtypes);
        syncInterviewSubtypes();
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
