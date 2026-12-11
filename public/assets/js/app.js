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

    const jobSelect = document.getElementById('job_id');
    const newCompanyJobPanel = document.getElementById('new-company-job-fields');

    function syncNewCompanyJobPanel() {
        if (!jobSelect || !newCompanyJobPanel) return;
        const isNew = jobSelect.value === '__new__';
        newCompanyJobPanel.classList.toggle('d-none', !isNew);
        newCompanyJobPanel.querySelectorAll('[data-new-required]').forEach((el) => {
            el.required = isNew;
        });
    }

    if (jobSelect) {
        jobSelect.addEventListener('change', syncNewCompanyJobPanel);
        syncNewCompanyJobPanel();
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
