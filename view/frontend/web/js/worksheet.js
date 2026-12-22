function caseStudyDraft(answers) {
    if (answers.draft?.trim()) return answers.draft.trim();
    return Object.entries({merchant: 'About the merchant', challenge: 'The challenge',
        solution: 'What changed', results: 'Results', quote: 'In their words'})
        .filter(([key]) => answers[key]?.trim())
        .map(([key, heading]) => '## ' + heading + '\n\n' + answers[key].trim()).join('\n\n');
}

if (typeof document !== 'undefined') document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('[data-worksheet]');
    if (!panel) return;
    const form = panel.closest('form');
    const fields = [...panel.querySelectorAll('[data-answer]')];
    const status = panel.querySelector('[role=status]');
    const content = form.elements.namedItem('content');
    const preview = () => { form.querySelector('#content_preview').textContent = content.value; };
    preview();
    content.addEventListener('input', preview);
    let timer, saving = Promise.resolve();
    const persist = async () => {
        const body = new FormData();
        for (const name of ['form_key', 'entity_id']) body.set(name, form.elements.namedItem(name)?.value || '');
        fields.forEach(field => body.set(field.name, field.value));
        try {
            const response = await fetch(panel.dataset.worksheet, {method: 'POST', body});
            if (!response.ok || !(await response.json()).saved) throw new Error();
            status.textContent = 'Worksheet saved privately.';
        } catch {
            status.textContent = 'Unable to save. Keep this page open and check your sign-in and worksheet size.';
        }
    };
    panel.addEventListener('input', () => {
        status.textContent = 'Saving worksheet…';
        clearTimeout(timer);
        timer = setTimeout(() => { saving = saving.then(persist); }, 800);
    });
    panel.querySelector('button').addEventListener('click', () => {
        const answers = Object.fromEntries(fields.map(field => [field.dataset.answer, field.value]));
        const draft = caseStudyDraft(answers);
        if (!draft) {
            status.textContent = 'Fill in the answers or paste a draft. The transcript stays private.';
            return;
        }
        if (content.value.trim() && !window.confirm('Replace the detailed description with this draft?')) return;
        content.value = draft;
        preview();
        content.focus();
    });
    form.addEventListener('submit', () => clearTimeout(timer));
});
