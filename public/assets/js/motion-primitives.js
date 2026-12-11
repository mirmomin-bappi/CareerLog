/**
 * CareerLog Motion Primitives Engine (Vanilla JS port of ibelick/motion-primitives)
 * - In-View staggered blur-fade reveal (IntersectionObserver)
 * - Animated Number spring counter (data-mp-number)
 * - Text Effect word blur-fade (data-mp-text)
 * - Spotlight radial cursor-tracking cards (data-mp-spotlight)
 * - Magnetic CTA buttons (data-mp-magnetic)
 * - Light/Dark theme persistence (localStorage + Bootstrap 5.3 data-bs-theme)
 */
document.addEventListener('DOMContentLoaded', () => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Auto-tag cards and tables for subtle In-View reveal if not explicitly tagged
    document.querySelectorAll('main .card').forEach((card, idx) => {
        if (!card.hasAttribute('data-mp-inview')) {
            card.setAttribute('data-mp-inview', '');
            card.style.setProperty('--mp-delay', `${Math.min(idx * 55, 320)}ms`);
        }
        if (!card.hasAttribute('data-mp-spotlight') && card.classList.contains('kpi-card')) {
            card.setAttribute('data-mp-spotlight', '');
        }
    });

    // 2. In-View Observer
    const inViewEls = document.querySelectorAll('[data-mp-inview]');
    if (reducedMotion || !('IntersectionObserver' in window)) {
        inViewEls.forEach((el) => el.classList.add('mp-visible'));
    } else {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('mp-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -20px 0px' }
        );
        inViewEls.forEach((el) => observer.observe(el));
    }

    // 3. Text Effect (Word-by-word blur-fade on page titles)
    if (!reducedMotion) {
        document.querySelectorAll('[data-mp-text]').forEach((el) => {
            const text = (el.textContent || '').trim();
            if (!text) return;
            el.textContent = '';
            text.split(/\s+/).forEach((word, i) => {
                const span = document.createElement('span');
                span.className = 'mp-word';
                span.style.setProperty('--mp-word-delay', `${i * 55}ms`);
                span.textContent = word;
                el.appendChild(span);
                el.appendChild(document.createTextNode(' '));
            });
        });
    }

    // 4. Animated Number Counter (spring-eased count-up)
    document.querySelectorAll('[data-mp-number]').forEach((el) => {
        const target = parseFloat(el.getAttribute('data-mp-number') || el.textContent || '0');
        if (Number.isNaN(target) || reducedMotion || target === 0) return;

        const isInt = Number.isInteger(target);
        const duration = 680;
        const start = performance.now();

        function tick(now) {
            const t = Math.min(1, (now - start) / duration);
            // Smooth ease-out cubic spring feel
            const eased = 1 - Math.pow(1 - t, 3);
            const current = target * eased;
            el.textContent = isInt ? String(Math.round(current)) : current.toFixed(1);
            if (t < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = isInt ? String(target) : target.toFixed(1);
            }
        }
        requestAnimationFrame(tick);
    });

    // 5. Spotlight Hover Card
    document.querySelectorAll('[data-mp-spotlight]').forEach((card) => {
        card.addEventListener('pointermove', (e) => {
            const rect = card.getBoundingClientRect();
            card.style.setProperty('--mp-x', `${e.clientX - rect.left}px`);
            card.style.setProperty('--mp-y', `${e.clientY - rect.top}px`);
        });
    });

    // 6. Magnetic Buttons
    if (!reducedMotion) {
        document.querySelectorAll('[data-mp-magnetic]').forEach((btn) => {
            btn.addEventListener('pointermove', (e) => {
                const rect = btn.getBoundingClientRect();
                const dx = (e.clientX - (rect.left + rect.width / 2)) * 0.16;
                const dy = (e.clientY - (rect.top + rect.height / 2)) * 0.16;
                btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
            });
            btn.addEventListener('pointerleave', () => {
                btn.style.transform = 'translate3d(0, 0, 0)';
            });
        });
    }

    // 7. Light / Dark Theme Toggle (synced with Bootstrap 5.3 & Chart.js)
    const toggleBtn = document.getElementById('themeToggleBtn');
    const toggleIcon = document.getElementById('themeToggleIcon');
    const toggleLabel = document.getElementById('themeToggleLabel');

    function syncThemeUi(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        if (toggleIcon) {
            toggleIcon.className = theme === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars-fill';
        }
        if (toggleLabel) {
            toggleLabel.textContent = theme === 'dark' ? 'Light' : 'Dark';
        }
        window.dispatchEvent(new CustomEvent('careerlog:themechange', { detail: { theme } }));
    }

    const savedTheme = localStorage.getItem('careerlog_theme') || 'light';
    syncThemeUi(savedTheme);

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            localStorage.setItem('careerlog_theme', next);
            syncThemeUi(next);
        });
    }
});
