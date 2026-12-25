(() => {
    'use strict';

    // --- 1. Theme System (Light / Dark / System) ---
    const root = document.documentElement;

    function applyTheme(pref) {
        const valid = (pref === 'light' || pref === 'dark' || pref === 'system') ? pref : 'system';
        let resolved = valid;
        if (valid === 'system') {
            resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        root.setAttribute('data-theme-pref', valid);
        root.setAttribute('data-theme', resolved);
        root.style.colorScheme = resolved;
        try {
            localStorage.setItem('mt_theme', valid);
        } catch (e) {}

        document.querySelectorAll('[data-theme-set]').forEach((btn) => {
            const isActive = btn.getAttribute('data-theme-set') === valid;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        btn.addEventListener('click', () => {
            applyTheme(btn.getAttribute('data-theme-set') || 'system');
        });
    });

    // Sync initial active state on switcher buttons
    applyTheme(root.getAttribute('data-theme-pref') || 'system');

    // React to OS theme changes when preference is 'system'
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if ((root.getAttribute('data-theme-pref') || 'system') === 'system') {
                applyTheme('system');
            }
        });
    }

    // --- 2. Admin Sidebar Collapse (Desktop) & Drawer (Mobile) ---
    const adminShell = document.querySelector('[data-admin-shell]');
    const drawerOverlay = document.querySelector('[data-drawer-overlay]');

    document.querySelectorAll('[data-drawer-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!adminShell) return;
            adminShell.classList.toggle('drawer-open');
        });
    });

    if (drawerOverlay && adminShell) {
        drawerOverlay.addEventListener('click', () => {
            adminShell.classList.remove('drawer-open');
        });
    }

    document.querySelectorAll('[data-sidebar-collapse], [data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!adminShell) return;
            const collapsed = adminShell.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('mt_admin_collapsed', collapsed ? '1' : '0');
            } catch (e) {}
        });
    });

    if (adminShell) {
        try {
            if (localStorage.getItem('mt_admin_collapsed') === '1') {
                adminShell.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    }

    // --- 3. Form Safety & CSP-Safe Handlers ---
    document.querySelectorAll('form[data-prevent-double]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.submitted === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitted = '1';
            // Defer disabling submit buttons until after the browser serializes the clicked button's name/value
            setTimeout(() => {
                form.querySelectorAll('button[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                    btn.classList.add('is-disabled');
                });
            }, 0);
        });
    });

    // --- 3b. Custom Glassmorphism Confirm Modal (replaces native browser confirm()) ---
    const isEsDoc = (document.documentElement.lang || '').toLowerCase().startsWith('es');

    function showToast(title, message, variant, ctaLabel, ctaHref) {
        let stack = document.querySelector('.mt-toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'mt-toast-stack';
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }
        const toast = document.createElement('div');
        toast.className = 'mt-toast' + (variant ? ' is-' + variant : '');
        const head = document.createElement('div');
        head.className = 'mt-toast-head';
        const titleSpan = document.createElement('span');
        titleSpan.textContent = title;
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'mt-toast-close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.textContent = '×';
        closeBtn.addEventListener('click', () => toast.remove());
        head.appendChild(titleSpan);
        head.appendChild(closeBtn);
        toast.appendChild(head);

        if (message) {
            const p = document.createElement('p');
            p.className = 'mt-toast-msg';
            p.textContent = message;
            toast.appendChild(p);
        }
        if (ctaLabel && ctaHref) {
            const a = document.createElement('a');
            a.className = 'btn btn-primary btn-sm';
            a.href = ctaHref;
            a.textContent = ctaLabel;
            toast.appendChild(a);
        }
        stack.appendChild(toast);
        setTimeout(() => {
            if (toast.parentNode) toast.remove();
        }, 9000);
    }

    function openConfirmModal(message, isDestructive, onConfirm) {
        const backdrop = document.createElement('div');
        backdrop.className = 'mt-modal-backdrop';
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');

        const modal = document.createElement('div');
        modal.className = 'mt-modal';

        const title = document.createElement('h3');
        title.className = 'mt-modal-title';
        title.textContent = isEsDoc ? 'Confirmar acción' : 'Confirm action';

        const body = document.createElement('p');
        body.className = 'mt-modal-body';
        body.textContent = message;

        const actions = document.createElement('div');
        actions.className = 'mt-modal-actions';

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-outline btn-sm';
        cancelBtn.textContent = isEsDoc ? 'Cancelar' : 'Cancel';

        const okBtn = document.createElement('button');
        okBtn.type = 'button';
        okBtn.className = 'btn btn-sm ' + (isDestructive ? 'btn-destructive' : 'btn-primary');
        okBtn.textContent = isEsDoc ? 'Confirmar' : 'Confirm';

        function close() {
            document.removeEventListener('keydown', onKey);
            backdrop.remove();
        }
        function onKey(ev) {
            if (ev.key === 'Escape') close();
        }

        cancelBtn.addEventListener('click', close);
        backdrop.addEventListener('click', (ev) => {
            if (ev.target === backdrop) close();
        });
        okBtn.addEventListener('click', () => {
            close();
            onConfirm();
        });

        actions.appendChild(cancelBtn);
        actions.appendChild(okBtn);
        modal.appendChild(title);
        modal.appendChild(body);
        modal.appendChild(actions);
        backdrop.appendChild(modal);
        document.body.appendChild(backdrop);
        document.addEventListener('keydown', onKey);
        okBtn.focus();
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === '1') {
                return;
            }
            e.preventDefault();
            const msg = form.getAttribute('data-confirm') || (isEsDoc ? '¿Confirmas esta acción?' : 'Are you sure?');
            const submitter = e.submitter || form.querySelector('button[type="submit"]');
            const isDestructive = !!(submitter && submitter.classList.contains('btn-destructive'));

            openConfirmModal(msg, isDestructive, () => {
                // Preserve clicked submitter name/value if present (e.g. bulk_action)
                if (submitter && submitter.name) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = submitter.name;
                    hidden.value = submitter.value || '';
                    form.appendChild(hidden);
                }
                form.dataset.confirmed = '1';
                form.submit();
            });
        });
    });

    document.querySelectorAll('[data-print]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.body.classList.remove('print-manual-only');
            window.print();
        });
    });

    document.querySelectorAll('[data-print-manual]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.body.classList.add('print-manual-only');
            const cleanup = () => {
                document.body.classList.remove('print-manual-only');
                window.removeEventListener('afterprint', cleanup);
            };
            window.addEventListener('afterprint', cleanup);
            window.print();
            setTimeout(cleanup, 1500);
        });
    });

    // --- 4. Password Visibility Toggle (Eye / Eye-Off) ---
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const wrap = btn.closest('.password-field-wrap, .password-wrap');
            if (!wrap) return;
            const input = wrap.querySelector('input');
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            const showLabel = btn.getAttribute('data-label-show') || 'Show password';
            const hideLabel = btn.getAttribute('data-label-hide') || 'Hide password';
            btn.setAttribute('aria-label', isHidden ? hideLabel : showLabel);
            btn.setAttribute('title', isHidden ? hideLabel : showLabel);
            const eye = btn.querySelector('.icon-eye');
            const eyeOff = btn.querySelector('.icon-eye-off');
            if (eye) eye.style.display = isHidden ? 'none' : '';
            if (eyeOff) eyeOff.style.display = isHidden ? '' : 'none';
        });
    });

    // --- 5. Reusable Admin Bulk Selection & Per-Page Controls ---
    document.querySelectorAll('[data-bulk-scope]').forEach((scope) => {
        const master = scope.querySelector('[data-select-all]');
        const checks = Array.from(scope.querySelectorAll('[data-row-check]'));
        const countEl = scope.querySelector('[data-bulk-count]');
        const barEl = scope.querySelector('[data-bulk-bar]');
        const submitBtns = Array.from(scope.querySelectorAll('[data-bulk-submit]'));

        function sync() {
            const selected = checks.filter((c) => c.checked).length;
            if (master) {
                master.checked = checks.length > 0 && selected === checks.length;
                master.indeterminate = selected > 0 && selected < checks.length;
            }
            if (countEl) {
                countEl.textContent = String(selected);
            }
            if (barEl) {
                barEl.classList.toggle('is-active', selected > 0);
            }
            submitBtns.forEach((b) => {
                b.disabled = selected === 0;
            });
        }

        if (master) {
            master.addEventListener('change', () => {
                checks.forEach((c) => {
                    c.checked = master.checked;
                });
                sync();
            });
        }
        checks.forEach((c) => c.addEventListener('change', sync));
        sync();
    });

    document.querySelectorAll('select[data-auto-submit]').forEach((sel) => {
        sel.addEventListener('change', () => {
            if (sel.form) sel.form.submit();
        });
    });

    // --- 6. Smooth Client-Side Category Filtering on Home (no page jump/reload) ---
    document.querySelectorAll('[data-home-catalog]').forEach((section) => {
        const tabs = Array.from(section.querySelectorAll('[data-home-filter]'));
        const cards = Array.from(section.querySelectorAll('[data-home-card]'));
        const emptyEl = section.querySelector('[data-home-empty]');
        const moreLink = section.querySelector('[data-home-more]');
        const moreTopLink = section.querySelector('[data-home-more-top]');
        const moreWrap = section.querySelector('[data-home-more-wrap]');
        const baseTestsUrl = section.getAttribute('data-tests-base-url') || '/tests';
        const maxCards = parseInt(section.getAttribute('data-home-max') || '7', 10) || 7;

        tabs.forEach((tab) => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                const cat = tab.getAttribute('data-home-filter') || '';

                tabs.forEach((t) => t.classList.toggle('active', t === tab));

                let shown = 0;
                cards.forEach((card) => {
                    const cardCat = card.getAttribute('data-category') || '';
                    const matches = cat === '' || cardCat === cat;
                    card.classList.remove('mt-anim-in', 'is-spotlight');
                    if (matches && shown < maxCards) {
                        if (shown === 0) {
                            card.classList.add('is-spotlight');
                        }
                        card.style.display = 'flex';
                        card.style.animationDelay = (shown * 35) + 'ms';
                        void card.offsetWidth;
                        card.classList.add('mt-anim-in');
                        shown++;
                    } else {
                        card.style.display = 'none';
                    }
                });

                if (emptyEl) emptyEl.style.display = shown === 0 ? '' : 'none';
                if (moreWrap) moreWrap.style.display = shown === 0 ? 'none' : '';
                const nextHref = cat !== '' ? baseTestsUrl + '?category=' + encodeURIComponent(cat) : baseTestsUrl;
                if (moreLink) moreLink.setAttribute('href', nextHref);
                if (moreTopLink) moreTopLink.setAttribute('href', nextHref);
            });
        });
    });

    // --- 7. Lightweight Scroll Reveal & Preview Chart Animation (IntersectionObserver) ---
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if ('IntersectionObserver' in window && !reducedMotion) {
        const targets = document.querySelectorAll('.reveal-item, .site-main .section .card, .site-main .insight-panel');
        if (targets.length > 0) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.06, rootMargin: '0px 0px -24px 0px' });

            targets.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.top > window.innerHeight * 0.95) {
                    el.classList.add('reveal-ready');
                    io.observe(el);
                }
            });
        }

        const previewSec = document.querySelector('[data-preview-animate]');
        if (previewSec) {
            const pio = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        previewSec.classList.add('is-animated');
                        pio.unobserve(previewSec);
                    }
                });
            }, { threshold: 0.18 });
            pio.observe(previewSec);
        }
    } else {
        document.querySelectorAll('[data-preview-animate]').forEach((el) => el.classList.add('is-animated'));
    }

    // --- 8. Live Admin Notifications Polling (Bank Transfers, no page reload) ---
    const notifyUrl = document.body.getAttribute('data-admin-notify-url');
    if (notifyUrl) {
        const btUrl = document.body.getAttribute('data-admin-bt-url') || '/admin/bank-transfers';
        const notifyTitle = document.body.getAttribute('data-admin-notify-title') || 'New pending bank transfer';
        const notifyCta = document.body.getAttribute('data-admin-notify-cta') || 'Review now';
        const bellEl = document.querySelector('[data-admin-bell]');
        const bellCountEl = document.querySelector('[data-admin-bell-count]');
        const sidebarBadgeEl = document.querySelector('[data-sidebar-bt-badge]');

        let lastCount = parseInt(document.body.getAttribute('data-admin-initial-pending') || '0', 10) || 0;
        let lastTopId = 0;
        let adminFailStreak = 0;

        async function pollAdminNotifications() {
            if (document.visibilityState !== 'visible') {
                setTimeout(pollAdminNotifications, 15000);
                return;
            }
            try {
                const res = await fetch(notifyUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                if (!res.ok) {
                    adminFailStreak = Math.min(adminFailStreak + 1, 5);
                } else {
                    const data = await res.json();
                    if (data && data.ok) {
                        adminFailStreak = 0;
                        const count = Number(data.pending_transfers || 0);
                        const latest = Array.isArray(data.latest) ? data.latest : [];
                        const topId = latest.length > 0 ? Number(latest[0].id || 0) : 0;

                        if (bellEl && bellCountEl) {
                            bellCountEl.textContent = String(count);
                            bellEl.style.display = count > 0 ? '' : 'none';
                            if (count > 0) {
                                bellEl.style.borderColor = 'var(--warning-border)';
                                bellEl.style.color = 'var(--warning-text)';
                                bellEl.style.background = 'var(--warning-bg)';
                            }
                        }
                        if (sidebarBadgeEl) {
                            sidebarBadgeEl.textContent = String(count);
                            sidebarBadgeEl.style.display = count > 0 ? '' : 'none';
                        }

                        if ((count > lastCount) || (lastTopId > 0 && topId > lastTopId)) {
                            const item = latest[0];
                            const msg = item
                                ? `${item.order_number} · ${item.user_email} (${Number(item.amount).toFixed(2)} ${item.currency})`
                                : '';
                            showToast(notifyTitle, msg, 'warning', notifyCta, btUrl);
                        }

                        lastCount = count;
                        if (topId > 0) lastTopId = topId;
                    }
                }
            } catch (e) {
                adminFailStreak = Math.min(adminFailStreak + 1, 5);
            }
            const nextDelay = adminFailStreak > 0 ? Math.min(60000, 10000 * Math.pow(2, adminFailStreak)) : 12000;
            setTimeout(pollAdminNotifications, nextDelay);
        }

        pollAdminNotifications();
    }

    // --- 9. Live User Payment / Bank Transfer Auto-Activation Polling (with progressive backoff) ---
    const pollNode = document.querySelector('[data-order-poll-url]');
    if (pollNode) {
        const orderPollUrl = pollNode.getAttribute('data-order-poll-url');
        const approvedMsg = pollNode.getAttribute('data-order-approved-msg') || 'Payment approved!';
        if (orderPollUrl) {
            const startedAt = Date.now();
            const maxMs = 30 * 60 * 1000; // Stop polling after 30 minutes to avoid unbounded load
            let stopped = false;

            async function pollOrderStatus() {
                if (stopped || (Date.now() - startedAt) > maxMs) return;
                const elapsed = Date.now() - startedAt;
                const nextDelay = elapsed < 120000 ? 4000 : 12000;

                if (document.visibilityState !== 'visible') {
                    setTimeout(pollOrderStatus, nextDelay);
                    return;
                }
                try {
                    const res = await fetch(orderPollUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && data.ok) {
                            if (data.order_status === 'paid' && data.redirect_url) {
                                stopped = true;
                                showToast(isEsDoc ? '¡Acceso activado!' : 'Access activated!', approvedMsg, 'success');
                                setTimeout(() => {
                                    window.location.href = data.redirect_url;
                                }, 900);
                                return;
                            } else if (data.bt_status === 'rejected' || data.order_status === 'failed') {
                                stopped = true;
                                window.location.reload();
                                return;
                            }
                        }
                    }
                } catch (e) {}
                setTimeout(pollOrderStatus, nextDelay);
            }

            setTimeout(pollOrderStatus, 4000);
        }
    }
})();
