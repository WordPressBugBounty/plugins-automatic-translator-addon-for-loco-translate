jQuery(function ($) {

    /* =========================
     * Settings: enable Save only on changes
     * ========================= */
    const $settingsForm = $('.atlt-dashboard-api-settings form').first();
    const $saveButton = $settingsForm
        .find('.atlt-dashboard-save-btn-container button[type="submit"]')
        .first();

    const isEditableField = ($field) => {
        if (!$field || !$field.length) return false;
        if ($field.prop('disabled')) return false;
        if (($field.attr('type') || '').toLowerCase() === 'hidden') return false;
        return true;
    };

    const readFieldValue = ($field) => {
        const type = (($field.attr('type') || '') + '').toLowerCase();
        if (type === 'checkbox' || type === 'radio') {
            return $field.is(':checked') ? '1' : '0';
        }
        return ($field.val() ?? '').toString();
    };

    const getEditableFormState = ($form) => {
        const state = {};
        if (!$form || !$form.length) return state;

        $form.find('input[name], select[name], textarea[name]').each(function () {
            const $field = $(this);
            if (!isEditableField($field)) return;

            const name = $field.attr('name');
            if (!name) return;

            state[name] = readFieldValue($field);
        });

        return state;
    };

    const isEqualState = (a, b) => JSON.stringify(a) === JSON.stringify(b);

    if ($settingsForm.length && $saveButton.length) {
        const initialState = getEditableFormState($settingsForm);

        const updateSaveButtonState = () => {
            const currentState = getEditableFormState($settingsForm);
            const hasChanges = !isEqualState(initialState, currentState);
            $saveButton.prop('disabled', !hasChanges);
        };

        // Save starts disabled and becomes enabled only after a change.
        $saveButton.prop('disabled', true);
        updateSaveButtonState();

        // Any edit toggles the "dirty" state.
        $settingsForm.on('input change', 'input[name], select[name], textarea[name]', updateSaveButtonState);

        // Prevent submitting the form when nothing changed (e.g. Enter key).
        $settingsForm.on('submit', function (e) {
            const currentState = getEditableFormState($settingsForm);
            const hasChanges = !isEqualState(initialState, currentState);

            // Allow non-save submits (e.g. "Reset" button).
            const $submitter = (e.originalEvent && e.originalEvent.submitter)
                ? $(e.originalEvent.submitter)
                : $(document.activeElement);
            const isSaveSubmit = $submitter && $submitter.length && $submitter.is($saveButton);

            if (!hasChanges && (isSaveSubmit || !$submitter || !$submitter.length)) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });
    }

    /* =========================
     * Terms show / hide
     * ========================= */
    const $termsLink = $('.atlt-see-terms');
    const $termsBox  = $('#termsBox');

    $termsLink.on('click', function (e) {
        e.preventDefault();

        const isVisible = $termsBox.toggle().is(':visible');
        $(this).html(isVisible ? 'Hide Terms' : 'See terms');
    });


    /* =========================
     * Plugin install button
     * ========================= */
    $(document).on('click', '.atlt-install-plugin', function (e) {

        e.preventDefault();
    
        let button   = $(this);
        let $wrapper = button.closest('.atlt-dashboard-addon-l');
        let slug     = button.data('slug');
        let nonce    = button.data('nonce');
        let action   = button.data('action') || 'install'; // ✅ FIX
    
        $wrapper.find('.atlt-install-message').empty();
    
        if (!slug || !nonce || typeof ajaxurl === 'undefined') {
            $wrapper.find('.atlt-install-message')
                .text('Missing required data. Please reload the page.');
            return;
        }

        // Whitelist of allowed plugin slugs - Security validation
        const allowedPlugins = (typeof atltDashboard !== 'undefined' && atltDashboard.allowed_plugins) ? atltDashboard.allowed_plugins : [];

        // Validate that the plugin slug is in the whitelist
        if (allowedPlugins.indexOf(slug) === -1) {
            $wrapper.find('.atlt-install-message')
                .text('This plugin is not allowed to be installed via this interface.');
            return;
        }
    
        const originalText = button.text();
    
        // ✅ Proper text handling
        button.text(action === 'activate' ? 'Activating...' : 'Installing...');
        $('.atlt-install-plugin').prop('disabled', true);
    
        $.post(ajaxurl, {
            action: 'atlt_install_plugin',
            slug: slug,
            plugin_action: action,
            _wpnonce: nonce
        }, function (response) {
    
            if (response && response.success) {
    
                const $container = button.closest('.atlt-dashboard-addon-l');
                button.remove();
                $container.find('.atlt-install-message').remove();
    
                $container.append(`
                    <span class="installed">Activated</span>
                `);
    
            }else {
                let errorMessage = 'Activation failed. Please try again.';
            
                // Try to get message from response first
                if (response && response.data) {
                    if (typeof response.data === 'string') {
                        errorMessage = response.data;
                    } else if (response.data.message) {
                        errorMessage = response.data.message;
                    } else if (response.data.errorMessage) {
                        errorMessage = response.data.errorMessage;
                    }
                } else if (
                    slug === 'automatic-translate-addon-for-translatepress' ||
                    slug === 'automatic-translate-addon-pro-for-translatepress'
                ) {
                    // Special case for TranslatePress addons: fall back to hardcoded message
                    errorMessage = 'Please activate TranslatePress Multilingual first.';
                }

                // Special case button handling for TranslatePress addons
                if (
                    slug === 'automatic-translate-addon-for-translatepress' ||
                    slug === 'automatic-translate-addon-pro-for-translatepress'
                ) {
                    button
                        .text('Activate')
                        .data('action', 'activate')
                        .prop('disabled', false);
                } else {
                    button.text(originalText).prop('disabled', false);
                }
            
                // Show the notice
                $wrapper.find('.atlt-install-message').text(errorMessage);
            }
            
    
            $('.atlt-install-plugin').not(button).prop('disabled', false);
        });
    });
    

    /* =========================
     * Provider enable / disable
     * ========================= */
    $(document).on('change', '.atlt-provider-toggle', function () {
        const $toggle = $(this);
        const provider = $toggle.data('provider');

        if (!provider) {
            return;
        }

        // Skip if toggle is disabled (Pro providers).
        if ($toggle.prop('disabled')) {
            return;
        }

        const enabled = $toggle.is(':checked') ? 1 : 0;
        const nonce = (window.atltDashboard && window.atltDashboard.nonce) ? window.atltDashboard.nonce : '';
        const ajaxUrl = (window.atltDashboard && window.atltDashboard.ajax_url) ? window.atltDashboard.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');

        if (!nonce || !ajaxUrl) {
            return;
        }

        $.post(ajaxUrl, {
            action: 'atlt_toggle_provider',
            nonce: nonce,
            provider: provider,
            enabled: enabled
        }).done(function (response) {
            if (!response || !response.success) {
                $toggle.prop('checked', !enabled);
            }
        }).fail(function () {
            $toggle.prop('checked', !enabled);
        });
    });

    /*
     * -------------------------------------------------------------------------
     * Live Test Connection Modal Handler
     * -------------------------------------------------------------------------
     */
    (function initTestTranslationModal() {
        var $modal = $('#atlt-test-modal');

        if (!$modal.length) {
            return;
        }

        var dashboard = window.atltDashboard || {};
        var config = dashboard.test_translation || {};
        var texts = config.texts || {};

        var $sample = $('#atlt-test-sample');
        var $charCount = $('#atlt-test-char-count');
        var $target = $('#atlt-test-target');
        var $output = $('#atlt-test-output');
        var $note = $('#atlt-test-note');
        var $runBtn = $('#atlt-test-run');
        var $providerName = $('#atlt-test-provider-name');
        var $modelSelect = $('#atlt-test-model');
        var $modelName = $('#atlt-test-model-name');
        var active = { provider: '', modelSelectId: '' };
        var request = null;

        var providerLabels = { openai: 'OpenAI' };

        (config.languages || []).forEach(function (language) {
            $target.append($('<option></option>').attr('value', language.slug).text(language.name));
        });

        function updateCharCount() {
            if (!texts.charCount) {
                return;
            }

            $charCount.text(
                texts.charCount
                    .replace('%1$d', $sample.val().length)
                    .replace('%2$d', config.maxLength || 200)
            );
        }

        function resetOutput() {
            $output.removeClass('atlt-test-out-ok atlt-test-out-error')
                .html($('<span class="atlt-test-placeholder atlt-test-muted"></span>').text(texts.outPlaceholder || ''));
            $sample.removeClass('atlt-input-error');
            $note.text('');
            $modal.find('.atlt-test-modal-error').remove();
        }

        function showError(message, hint, detail) {
            $output.removeClass('atlt-test-out-ok').addClass('atlt-test-out-error').text(texts.failed || 'The test failed.');

            var $box = $('<div class="atlt-test-modal-error"></div>').text(message);

            if (hint) {
                $box.append($('<span class="atlt-test-modal-error-hint"></span>').text(hint));
            }

            if (detail && detail !== message) {
                $box.append($('<span class="atlt-test-modal-error-detail"></span>').text(detail));
            }

            $modal.find('.atlt-test-modal-error').remove();
            $modal.find('.atlt-test-modal-body').append($box);
        }

        function hintFor(suggest) {
            if ('model' === suggest) {
                return texts.suggestModel || '';
            }
            if ('retry' === suggest) {
                return texts.suggestRetry || '';
            }
            if ('quota' === suggest) {
                return texts.suggestQuota || '';
            }
            return '';
        }

        function closeModal() {
            if (request) {
                request.abort();
                request = null;
            }

            $modal.addClass('atlt-hidden').attr('aria-hidden', 'true');
            $runBtn.prop('disabled', false).text(texts.run || 'Run test');
        }

        function loadModels(selectId) {
            var $pageSelect = $('#' + selectId);

            $modelSelect.empty();

            $pageSelect.find('option').each(function () {
                var $option = $(this);

                if (!$option.val()) {
                    return;
                }

                $modelSelect.append(
                    $('<option></option>').attr('value', $option.val()).text($option.text().trim())
                );
            });

            var current = $pageSelect.val() || '';

            if (current && $modelSelect.find('option').filter(function () { return this.value === current; }).length) {
                $modelSelect.val(current);
            }
        }

        function openModal($btn) {
            var provider = $btn.data('provider');
            var selectId = $btn.data('model-select');

            active = { provider: provider, modelSelectId: selectId || '' };

            if (selectId && $('#' + selectId).length && $('#' + selectId).find('option').length) {
                loadModels(selectId);
                $modelSelect.removeClass('atlt-hidden');
                $modelName.addClass('atlt-hidden');
            } else {
                $modelSelect.addClass('atlt-hidden');
                $modelName.removeClass('atlt-hidden').text(providerLabels[provider] || provider);
            }

            $providerName.text(providerLabels[provider] || provider);

            resetOutput();
            updateCharCount();

            $modal.removeClass('atlt-hidden').attr('aria-hidden', 'false');

            if (!$target.children().length) {
                showError(texts.noLanguages || '');
                $runBtn.prop('disabled', true);
                return;
            }

            $runBtn.prop('disabled', false);
            $target.trigger('focus');
        }

        function runTest() {
            var targetLanguage = $target.val();
            var sampleText = $.trim($sample.val());

            if (!sampleText) {
                showError(texts.emptySample || 'Please enter sample text to test translation.');
                $sample.addClass('atlt-input-error').trigger('focus');
                return;
            }

            if (!targetLanguage) {
                showError(texts.noLanguages || '');
                return;
            }

            resetOutput();
            $runBtn.prop('disabled', true).text(texts.running || 'Translating...');
            $output.html($('<span class="atlt-test-muted"></span>').text(texts.running || 'Translating...'));

            request = $.ajax({
                url: dashboard.ajax_url || (typeof ajaxurl !== 'undefined' ? ajaxurl : ''),
                type: 'POST',
                data: {
                    action: config.action,
                    nonce: config.nonce,
                    provider: active.provider,
                    model: $modelSelect.hasClass('atlt-hidden') ? '' : ($modelSelect.val() || ''),
                    target_language: targetLanguage,
                    text: sampleText
                }
            }).done(function (response) {
                if (response && response.success && response.data) {
                    $output.removeClass('atlt-test-out-error').addClass('atlt-test-out-ok').text(response.data.translation);

                    if (texts.done) {
                        $note.text(
                            texts.done
                                .replace('%1$d', response.data.ms)
                                .replace('%2$s', response.data.model)
                        );
                    }

                    return;
                }

                var data = (response && response.data) || {};
                showError(data.message || texts.failed, hintFor(data.suggest), data.detail);
            }).fail(function (xhr, status) {
                if ('abort' === status) {
                    return;
                }

                var data = (xhr.responseJSON && xhr.responseJSON.data) || {};
                showError(data.message || texts.networkError || texts.failed, hintFor(data.suggest), data.detail);
            }).always(function () {
                request = null;
                $runBtn.prop('disabled', false).text(texts.run || 'Run test');
            });
        }

        $(document).on('click', '.atlt-test-translation-modal-btn', function (e) {
            e.preventDefault();
            openModal($(this));
        });

        $modal.on('click', '.atlt-test-modal-close', closeModal);

        $modal.on('click', function (e) {
            if (e.target === this) {
                closeModal();
            }
        });

        $(document).on('keyup', function (e) {
            if ('Escape' === e.key && !$modal.hasClass('atlt-hidden')) {
                closeModal();
            }
        });

        $runBtn.on('click', runTest);

        $target.on('change', resetOutput);

        $modelSelect.on('change', function () {
            resetOutput();

            if (!active.modelSelectId) {
                return;
            }

            $('#' + active.modelSelectId).val($modelSelect.val()).trigger('change');
        });

        $('.atlt-ai-model-select').on('change', function () {
            var $select = $(this);

            var unchanged = ($select.val() || '') === ($select.attr('data-saved') || '');

            $select.closest('.atlt-ai-provider-model')
                .find('.atlt-model-unsaved-notice')
                .toggleClass('atlt-hidden', unchanged);
        });

        $sample.on('input', function () {
            if ($.trim($(this).val())) {
                $(this).removeClass('atlt-input-error');
            }
            updateCharCount();
        });
    })();
});
