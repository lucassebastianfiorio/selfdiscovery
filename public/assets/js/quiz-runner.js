(() => {
    'use strict';

    const bootEl = document.getElementById('quiz-boot-data');
    const root = document.getElementById('quiz-runner-root');
    if (!bootEl || !root) return;

    const cfg = JSON.parse(bootEl.textContent || '{}');
    const questions = cfg.questions || [];
    const answers = cfg.answers || {};
    const interstitialShown = {};
    let currentIndex = Math.min(Math.max(0, cfg.initialIndex || 0), Math.max(0, questions.length - 1));
    let busy = false;
    let finalizing = false;

    function shouldShow(q) {
        if (!q.condition || !q.condition.show_if) return true;
        const rule = q.condition.show_if;
        const ref = answers[rule.question_id];
        if (!ref) return false;
        const val = ref.option_id ?? ref.numeric_value ?? '';
        return String(val) === String(rule.equals);
    }

    function visibleQuestions() {
        return questions.filter(shouldShow);
    }

    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body),
            credentials: 'same-origin'
        });
        return res.json();
    }

    function renderInterstitial(done, left) {
        const msg = cfg.labels.answeredProg.replace(':done', done).replace(':left', left);
        root.innerHTML = `
            <div class="text-center" style="padding: 16px 0;">
                <div style="font-size: 2.5rem; margin-bottom: 10px;">&#10024;</div>
                <h2>${escapeHtml(cfg.labels.keepGoing)}</h2>
                <p class="text-muted">${escapeHtml(msg)}</p>
                <button type="button" class="btn btn-primary" id="quiz-int-continue">${escapeHtml(cfg.labels.continueBtn)}</button>
            </div>
        `;
        document.getElementById('quiz-int-continue').addEventListener('click', () => {
            interstitialShown[currentIndex] = true;
            render();
        });
    }

    function render() {
        const list = visibleQuestions();
        if (list.length === 0) {
            root.innerHTML = '<p class="text-center text-muted">No questions configured.</p>';
            return;
        }
        if (currentIndex >= list.length) {
            finalize();
            return;
        }

        if (cfg.interstitialEvery > 0 && currentIndex > 0 && currentIndex % cfg.interstitialEvery === 0 && !interstitialShown[currentIndex]) {
            renderInterstitial(currentIndex, list.length - currentIndex);
            return;
        }

        const q = list[currentIndex];
        const total = list.length;
        const pct = Math.round((currentIndex / total) * 100);
        const heading = q.text || cfg.stem || '';
        const existing = answers[q.id] || {};
        const countText = cfg.labels.questionOf.replace(':cur', currentIndex + 1).replace(':tot', total);

        let optionsHtml = '';
        if (q.type === 'scale') {
            const min = (q.config && q.config.min) || 1;
            const max = (q.config && q.config.max) || 5;
            optionsHtml += '<div class="scale-row">';
            for (let v = min; v <= max; v++) {
                const sel = Number(existing.numeric_value) === v ? 'selected' : '';
                optionsHtml += `<button type="button" class="scale-btn ${sel}" data-scale="${v}">${v}</button>`;
            }
            optionsHtml += '</div>';
        } else if (q.type === 'multiple_choice') {
            const selectedArr = Array.isArray(existing.selected_options) ? existing.selected_options.map(Number) : [];
            optionsHtml += '<div class="eval-options">';
            q.options.forEach((opt) => {
                const checked = selectedArr.includes(Number(opt.id)) ? 'selected' : '';
                optionsHtml += `
                    <button type="button" class="eval-option ${checked}" data-multi-opt="${opt.id}">
                        <span class="eval-badge">${escapeHtml(opt.label)}</span>
                        <span class="eval-option-text">${escapeHtml(opt.text)}</span>
                    </button>`;
            });
            optionsHtml += '</div>';
        } else {
            optionsHtml += '<div class="eval-options">';
            q.options.forEach((opt) => {
                const sel = Number(existing.option_id) === Number(opt.id) ? 'selected' : '';
                optionsHtml += `
                    <button type="button" class="eval-option ${sel}" data-opt-id="${opt.id}">
                        <span class="eval-badge">${escapeHtml(opt.label)}</span>
                        <span class="eval-option-text">${escapeHtml(opt.text)}</span>
                    </button>`;
            });
            optionsHtml += '</div>';
        }

        const isLast = currentIndex === total - 1;
        let cheerHtml = '';
        if (total >= 40) {
            if (currentIndex === Math.floor(total * 0.25) && cfg.labels.cheer25) {
                cheerHtml = `<div class="milestone-banner">${escapeHtml(cfg.labels.cheer25)}</div>`;
            } else if (currentIndex === Math.floor(total * 0.5) && cfg.labels.cheer50) {
                cheerHtml = `<div class="milestone-banner">${escapeHtml(cfg.labels.cheer50)}</div>`;
            } else if (currentIndex === Math.floor(total * 0.75) && cfg.labels.cheer75) {
                cheerHtml = `<div class="milestone-banner">${escapeHtml(cfg.labels.cheer75)}</div>`;
            }
        }

        root.innerHTML = `
            ${cheerHtml}
            <div class="eval-progress">
                <div class="eval-progress-meta">
                    <span>${escapeHtml(countText)}</span>
                    <strong>${pct}%</strong>
                </div>
                <div class="eval-progress-track">
                    <div class="eval-progress-fill" style="width:${pct}%"></div>
                </div>
            </div>
            <h1 class="eval-question-title">${escapeHtml(heading)}</h1>
            ${optionsHtml}
            <div id="eval-err" class="alert alert-error" style="display:none;margin-top:14px;"></div>
            <div class="eval-nav">
                <button type="button" class="btn btn-outline btn-sm" id="quiz-prev" ${currentIndex === 0 ? 'disabled' : ''}>${escapeHtml(cfg.labels.prev)}</button>
                ${q.type === 'multiple_choice' ? `<button type="button" class="btn btn-primary btn-sm" id="quiz-next">${escapeHtml(isLast ? cfg.labels.finish : cfg.labels.next)}</button>` : ''}
            </div>
        `;

        // Single-choice / binary / weighted click -> save & auto-advance
        root.querySelectorAll('[data-opt-id]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (busy) return;
                busy = true;
                const optId = Number(btn.getAttribute('data-opt-id'));
                root.querySelectorAll('[data-opt-id]').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                answers[q.id] = { option_id: optId };
                await saveRemote(q.id, optId, null, null, currentIndex + 1);
                setTimeout(() => {
                    currentIndex++;
                    busy = false;
                    render();
                }, 220);
            });
        });

        // Scale click
        root.querySelectorAll('[data-scale]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (busy) return;
                busy = true;
                const val = Number(btn.getAttribute('data-scale'));
                root.querySelectorAll('[data-scale]').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                answers[q.id] = { numeric_value: val };
                await saveRemote(q.id, null, null, val, currentIndex + 1);
                setTimeout(() => {
                    currentIndex++;
                    busy = false;
                    render();
                }, 220);
            });
        });

        // Multi-choice toggle
        root.querySelectorAll('[data-multi-opt]').forEach((btn) => {
            btn.addEventListener('click', () => {
                btn.classList.toggle('selected');
                const ids = Array.from(root.querySelectorAll('[data-multi-opt].selected')).map((b) => Number(b.getAttribute('data-multi-opt')));
                answers[q.id] = { selected_options: ids };
            });
        });

        const prevBtn = document.getElementById('quiz-prev');
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (currentIndex > 0) {
                    currentIndex--;
                    render();
                }
            });
        }

        const nextBtn = document.getElementById('quiz-next');
        if (nextBtn) {
            nextBtn.addEventListener('click', async () => {
                const curAns = answers[q.id];
                const hasValue = curAns && (curAns.option_id || curAns.numeric_value !== undefined || (Array.isArray(curAns.selected_options) && curAns.selected_options.length > 0));
                if (q.required && !hasValue) {
                    const errEl = document.getElementById('eval-err');
                    errEl.textContent = cfg.labels.requiredMsg;
                    errEl.style.display = 'block';
                    return;
                }
                if (q.type === 'multiple_choice' && curAns) {
                    await saveRemote(q.id, null, curAns.selected_options || [], null, currentIndex + 1);
                }
                currentIndex++;
                render();
            });
        }
    }

    async function saveRemote(questionId, optionId, selectedOptions, numericValue, nextIndex) {
        try {
            await postJson(cfg.endpoints.answer, {
                _csrf: cfg.csrf,
                attempt_uuid: cfg.attemptUuid,
                question_id: questionId,
                option_id: optionId,
                selected_options: selectedOptions,
                numeric_value: numericValue,
                next_index: nextIndex
            });
        } catch (e) {
            console.error('Save answer failed', e);
        }
    }

    async function finalize() {
        if (finalizing) return;
        finalizing = true;
        root.innerHTML = `<div class="text-center" style="padding:36px 0;"><div class="spinner"></div><h2>${escapeHtml(cfg.labels.calculating)}</h2></div>`;
        let detail = '';
        try {
            const data = await postJson(cfg.endpoints.complete, {
                _csrf: cfg.csrf,
                attempt_uuid: cfg.attemptUuid,
                invite_token: cfg.inviteToken
            });
            if (data && data.ok && data.redirect_url) {
                window.location.href = data.redirect_url;
                return;
            }
            detail = (data && data.error) ? String(data.error) : '';
        } catch (e) {
            console.error('Complete failed', e);
            detail = e && e.message ? String(e.message) : '';
        }
        finalizing = false;
        const msg = cfg.lang === 'es'
            ? 'No se pudo calcular el resultado' + (detail ? ' (' + detail + ')' : '') + '.'
            : 'Error calculating results' + (detail ? ' (' + detail + ')' : '') + '.';
        root.innerHTML = `
            <div class="alert alert-error" style="margin-bottom:14px;">${escapeHtml(msg)}</div>
            <div class="text-center">
                <button type="button" class="btn btn-primary btn-sm" id="quiz-retry-complete">${escapeHtml(cfg.lang === 'es' ? 'Reintentar' : 'Retry')}</button>
            </div>
        `;
        const retryBtn = document.getElementById('quiz-retry-complete');
        if (retryBtn) {
            retryBtn.addEventListener('click', () => finalize());
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    render();
})();

