const assessment = document.querySelector('[data-assessment]');

if (document.querySelector('[data-assessment-results]')) {
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            window.location.reload();
        }
    });
}

const reportForm = document.querySelector('[data-report-download]');

if (reportForm) {
    const button = reportForm.querySelector('button[type="submit"]');
    const status = reportForm.querySelector('[data-report-status]');
    const error = reportForm.querySelector('[data-report-error]');

    reportForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (button.disabled) {
            return;
        }

        const data = new FormData(reportForm);
        button.disabled = true;
        error.hidden = true;
        status.hidden = false;
        status.textContent = 'Generating your PDF…';

        try {
            const response = await fetch(reportForm.action, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) {
                const details = await response.json().catch(() => ({}));
                const message = {
                    419: 'Your session expired. Reload the page to continue.',
                    429: 'Too many download attempts. Please wait a minute and try again.',
                }[response.status] ?? details.message;
                throw new Error(message ?? 'We couldn’t generate the report. Please try again.');
            }

            if (response.headers.get('Content-Type') !== 'application/pdf') {
                throw new Error('The report is unavailable. Reload the results page and try again.');
            }

            const disposition = response.headers.get('Content-Disposition') ?? '';
            const name = disposition.match(/filename="(PersonaLab-Personality-Report-\d{4}-\d{2}-\d{2}\.pdf)"/)?.[1];
            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = name ?? 'PersonaLab-Personality-Report.pdf';
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            status.textContent = 'Your PDF download is ready.';
        } catch (failure) {
            status.hidden = true;
            error.hidden = false;
            error.textContent = failure.message || 'The download failed. Check your connection and try again.';
        } finally {
            button.disabled = false;
        }
    });
}

if (assessment) {
    const confirmation = assessment.querySelector('[data-confirm-dialog]');
    const status = assessment.querySelector('[data-question-status]');

    assessment.addEventListener('change', (event) => {
        if (event.target.matches('input[name="answer"]')) {
            showError(event.target.form, '');
        }
    });

    assessment.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!form.matches('[data-question-form]')) {
            return;
        }

        event.preventDefault();

        if (form.getAttribute('aria-busy') === 'true' || confirmation.open) {
            return;
        }

        const button = event.submitter ?? form.querySelector('button:is([value="next"], [value="finish"])');
        const intent = button.value;
        const selected = form.querySelector('input[name="answer"]:checked');

        if (intent !== 'previous' && !selected) {
            showError(form, 'Choose an answer before continuing.');
            form.querySelector('input[name="answer"]').focus();

            return;
        }

        const data = new FormData(form, button);

        if (intent === 'finish') {
            const confirmed = await confirmSubmission(confirmation);

            if (!confirmed) {
                button.focus();
                return;
            }

            data.set('confirmed', '1');
        }

        const controls = form.querySelectorAll('fieldset, button:enabled');

        showError(form, '');
        form.setAttribute('aria-busy', 'true');
        controls.forEach((control) => { control.disabled = true; });
        status.textContent = intent === 'finish' ? 'Submitting your answers…' : 'Saving progress…';

        try {
            // Follow Laravel's redirect so the server renders the latest saved question.
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                cache: 'no-store',
            });

            if (response.status === 419) {
                showError(form, 'Your session expired. Refresh the page to resume or begin again.');
                return;
            }

            if (!response.ok) {
                throw new Error('The assessment request failed.');
            }

            if (response.url === assessment.dataset.completedUrl) {
                window.location.assign(response.url);
                return;
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextPanel = page.querySelector('[data-assessment-panel]');

            if (!nextPanel) {
                throw new Error('The assessment response did not include a question.');
            }

            form.closest('[data-assessment-panel]').replaceWith(nextPanel);
            nextPanel.querySelector('h1').focus({ preventScroll: true });

            if (nextPanel.getBoundingClientRect().top < 0) {
                nextPanel.scrollIntoView({ block: 'start' });
            }
        } catch {
            showError(form, 'We couldn’t load your next step. Try again to continue.');
        } finally {
            status.textContent = '';

            if (form.isConnected) {
                form.removeAttribute('aria-busy');
                controls.forEach((control) => { control.disabled = false; });

                if (form.querySelector('#question-error').textContent) {
                    button.focus();
                }
            }
        }
    });
}

function showError(form, message) {
    form.querySelector('#question-error').textContent = message;
}

function confirmSubmission(dialog) {
    if (typeof dialog.showModal !== 'function') {
        return Promise.resolve(window.confirm('Submit your assessment?'));
    }

    dialog.returnValue = '';

    return new Promise((resolve) => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
        dialog.showModal();
    });
}
