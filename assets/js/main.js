/* =====================================================
   assets/js/main.js — RecruitPro Main JavaScript
   ===================================================== */

'use strict';

document.addEventListener('DOMContentLoaded', function () {

    // =====================================================
    // 1. SIDEBAR TOGGLE (mobile)
    // =====================================================
    const sidebar        = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarToggle  = document.getElementById('sidebarToggleMain');
    const sidebarClose   = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar)        sidebar.classList.add('show');
        if (sidebarOverlay) sidebarOverlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar)        sidebar.classList.remove('show');
        if (sidebarOverlay) sidebarOverlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (sidebarToggle)  sidebarToggle.addEventListener('click', openSidebar);
    if (sidebarClose)   sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    // =====================================================
    // 2. BACK TO TOP BUTTON
    // =====================================================
    const backToTopBtn = document.getElementById('backToTop');

    if (backToTopBtn) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 400) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }
        });

        backToTopBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // =====================================================
    // 3. AUTO-DISMISS FLASH ALERTS
    // =====================================================
    const alerts = document.querySelectorAll('.alert-floating');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // =====================================================
    // 4. FORM VALIDATION — prevent double submit
    // =====================================================
    const forms = document.querySelectorAll('form');
    forms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const submitBtn = form.querySelector('[type="submit"]');
            if (!submitBtn) return;

            // Only prevent double-submit if form is valid
            if (form.checkValidity()) {
                if (submitBtn.dataset.submitted === 'true') {
                    e.preventDefault();
                    return;
                }
                submitBtn.dataset.submitted = 'true';
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang xử lý...';
                submitBtn.disabled = true;

                // Re-enable after 8s as fallback
                setTimeout(function () {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                    submitBtn.dataset.submitted = 'false';
                }, 8000);
            }
        });
    });

    // =====================================================
    // 5. TOOLTIPS
    // =====================================================
    const tooltipEls = document.querySelectorAll('[title]');
    tooltipEls.forEach(function (el) {
        if (el.getAttribute('title')) {
            new bootstrap.Tooltip(el, { trigger: 'hover', placement: 'top' });
        }
    });

    // =====================================================
    // 6. SCROLL ANIMATIONS (Intersection Observer)
    // =====================================================
    const animatedEls = document.querySelectorAll('.stat-card, .job-card, .category-card, .company-card, .dash-card');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        animatedEls.forEach(function (el) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity .4s ease, transform .4s ease';
            observer.observe(el);
        });
    }

    // =====================================================
    // 7. FILE INPUT PREVIEW LABEL
    // =====================================================
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const label = document.querySelector('label[for="' + this.id + '"]');
                if (label && label.tagName === 'LABEL') {
                    label.textContent = this.files[0].name;
                }
            }
        });
    });

    // =====================================================
    // 8. SALARY RANGE FORMATTER
    // =====================================================
    const salaryInputs = document.querySelectorAll('input[name="salary_min"], input[name="salary_max"]');
    salaryInputs.forEach(function (input) {
        input.addEventListener('blur', function () {
            const val = parseInt(this.value);
            if (!isNaN(val) && val > 0) {
                // Auto-convert if entered in millions (< 1000 treated as millions)
                if (val < 1000) {
                    this.value = val * 1000000;
                }
            }
        });
    });

    // =====================================================
    // 9. SEARCH FORM — highlight active filters
    // =====================================================
    const urlParams = new URLSearchParams(window.location.search);
    let hasFilters = false;
    urlParams.forEach(function (value, key) {
        if (key !== 'page' && value !== '') hasFilters = true;
    });

    if (hasFilters) {
        const filterSidebar = document.querySelector('.filter-sidebar');
        if (filterSidebar) {
            const filterHeader = filterSidebar.querySelector('.filter-header');
            if (filterHeader) {
                filterHeader.innerHTML = '<i class="bi bi-funnel-fill me-2 text-warning"></i>Bộ lọc đang áp dụng';
            }
        }
    }

    // =====================================================
    // 10. NAVBAR SCROLL EFFECT
    // =====================================================
    const mainNav = document.getElementById('mainNav');
    if (mainNav) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 50) {
                mainNav.classList.add('scrolled');
                mainNav.style.boxShadow = '0 4px 20px rgba(0,0,0,.25)';
            } else {
                mainNav.classList.remove('scrolled');
                mainNav.style.boxShadow = '';
            }
        });
    }

    // =====================================================
    // 11. DASHBOARD STAT COUNTER ANIMATION
    // =====================================================
    const statNumbers = document.querySelectorAll('.stat-card-number');
    if ('IntersectionObserver' in window) {
        const statObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    const el  = entry.target;
                    const end = parseInt(el.textContent.replace(/[^0-9]/g, '')) || 0;
                    if (end === 0) return;
                    animateCount(el, 0, end, 1200);
                    statObserver.unobserve(el);
                }
            });
        }, { threshold: 0.5 });

        statNumbers.forEach(function (el) {
            statObserver.observe(el);
        });
    }

    function animateCount(el, start, end, duration) {
        const range     = end - start;
        const stepTime  = Math.max(Math.floor(duration / range), 10);
        let current     = start;
        const suffix    = el.textContent.replace(/[0-9,]/g, '').trim();
        const timer     = setInterval(function () {
            current += Math.max(1, Math.floor(range / (duration / stepTime)));
            if (current >= end) {
                current = end;
                clearInterval(timer);
            }
            el.textContent = current.toLocaleString('vi-VN') + (suffix ? ' ' + suffix : '');
        }, stepTime);
    }

    // =====================================================
    // 12. CONFIRM DIALOGS — styled
    // =====================================================
    const dangerForms = document.querySelectorAll('form[data-confirm]');
    dangerForms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const msg = form.getAttribute('data-confirm') || 'Bạn có chắc chắn không?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // =====================================================
    // 13. RESPONSIVE TABLE — add scroll hint on mobile
    // =====================================================
    const tables = document.querySelectorAll('.table-responsive');
    tables.forEach(function (wrapper) {
        if (wrapper.scrollWidth > wrapper.clientWidth) {
            wrapper.style.position = 'relative';
        }
    });

    // =====================================================
    // 14. COPY TO CLIPBOARD UTILITY
    // =====================================================
    window.copyToClipboard = function (text, btn) {
        navigator.clipboard.writeText(text).then(function () {
            if (btn) {
                const original = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Đã copy';
                btn.classList.add('btn-success');
                setTimeout(function () {
                    btn.innerHTML = original;
                    btn.classList.remove('btn-success');
                }, 2000);
            }
        });
    };

    // =====================================================
    // 15. SEARCH DEBOUNCE (for any live-search inputs)
    // =====================================================
    window.debounce = function (fn, delay) {
        let timer;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(function () { fn(...args); }, delay);
        };
    };

    // =====================================================
    // 16. SKILL TAGS INPUT (profile page)
    // =====================================================
    const skillsInput = document.querySelector('input[name="skills"]');
    if (skillsInput) {
        skillsInput.addEventListener('keydown', function (e) {
            // Allow comma, don't add tag — just visual feedback
            if (e.key === 'Enter') {
                e.preventDefault();
                const val = this.value.trim();
                if (val && !val.endsWith(',')) {
                    this.value = val + ', ';
                }
            }
        });
    }

    // =====================================================
    // 17. IMAGE LAZY LOAD
    // =====================================================
    if ('loading' in HTMLImageElement.prototype) {
        const lazyImgs = document.querySelectorAll('img[data-src]');
        lazyImgs.forEach(function (img) {
            img.src = img.dataset.src;
        });
    }

    // =====================================================
    // 18. CLOSE SIDEBAR ON MENU LINK CLICK (mobile)
    // =====================================================
    if (sidebar) {
        const sidebarLinks = sidebar.querySelectorAll('.sidebar-link');
        sidebarLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            });
        });
    }

    // =====================================================
    // 19. PRINT CV BUTTON
    // =====================================================
    window.printCV = function () {
        window.print();
    };

    // =====================================================
    // 20. CHARACTER COUNTER for textareas
    // =====================================================
    const textareasWithCounter = document.querySelectorAll('textarea[maxlength]');
    textareasWithCounter.forEach(function (ta) {
        const max     = parseInt(ta.getAttribute('maxlength'));
        const counter = document.createElement('div');
        counter.className = 'text-muted text-end small mt-1';
        counter.textContent = '0 / ' + max;
        ta.parentNode.insertBefore(counter, ta.nextSibling);

        ta.addEventListener('input', function () {
            const len = this.value.length;
            counter.textContent = len + ' / ' + max;
            if (len > max * 0.9) {
                counter.classList.add('text-warning');
            } else {
                counter.classList.remove('text-warning');
            }
        });
    });

});

// =====================================================
// GLOBAL HELPERS (available before DOMContentLoaded)
// =====================================================

/**
 * Show/hide password field
 */
function togglePassword(fieldId) {
    const input = document.getElementById(fieldId);
    const icon  = document.getElementById('eye-' + fieldId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        if (icon) icon.className = 'bi bi-eye';
    }
}

/**
 * Confirm before delete (inline button use)
 */
function confirmDelete(msg) {
    return confirm(msg || 'Bạn có chắc chắn muốn xóa? Hành động này không thể hoàn tác!');
}

/**
 * Format currency VND
 */
function formatVND(amount) {
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount);
}

/**
 * Show toast notification (light-weight)
 */
function showToast(message, type) {
    type = type || 'success';
    const colors = { success: '#198754', error: '#dc3545', warning: '#ffc107', info: '#0dcaf0' };
    const toast = document.createElement('div');
    toast.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:' + (colors[type] || '#198754') + ';color:#fff;padding:.6rem 1.5rem;border-radius:50px;box-shadow:0 4px 20px rgba(0,0,0,.2);z-index:9999;font-size:.9rem;font-weight:500;transition:opacity .3s;';
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(function () {
        toast.style.opacity = '0';
        setTimeout(function () { toast.remove(); }, 300);
    }, 3000);
}
