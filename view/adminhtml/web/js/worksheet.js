define(['jquery', 'mage/translate'], function ($, translate) {
    'use strict';
    return function (config, element) {
        const panel = $(element), output = panel.find('[data-result]'), status = panel.find('[role=status]');
        function answers() {
            const values = {};
            panel.find('[data-key]').each(function () { values[this.dataset.key] = this.value.trim(); });
            return values;
        }
        panel.find('[data-build]').on('click', function () {
            const input = answers();
            const parts = ['merchant', 'challenge', 'solution', 'results', 'quote', 'source'];
            output.val(parts.map(key => input[key]).filter(Boolean).join('\n\n'));
        });
        panel.find('[data-generate]').on('click', function () {
            const data = answers(), button = $(this);
            if (!data.merchant) {
                status.text(translate('Enter the merchant first.'));
                return;
            }
            if (!window.confirm(translate('Send the inputs in this worksheet to RequestDesk for AI drafting? Include only material approved for sharing.'))) return;
            button.prop('disabled', true);
            status.text(translate('Generating a draft…'));
            $.post(element.dataset.endpoint, {form_key: window.FORM_KEY, answers: data}, null, 'json')
                .done(function (response) {
                    if (response.draft) output.val(response.draft);
                    status.text(translate(response.draft ? 'Check every fact before copying.' : 'No draft was returned.'));
                })
                .fail(function () { status.text(translate('Generation failed. Check the wizard key or assemble locally.')); })
                .always(function () { button.prop('disabled', false); });
        });
        panel.find('[data-apply]').on('click', function () {
            const target = $('textarea[name="content"]').first();
            if (!target.length || !output.val().trim()) {
                status.text(translate('Open the Content field and prepare a draft first.'));
                return;
            }
            if (target.val() && !window.confirm(translate('Replace the current Content field?'))) return;
            target.val(output.val()).trigger('input').trigger('change');
            status.text(translate('Copied to Content. Review and save the form.'));
        });
    };
});
