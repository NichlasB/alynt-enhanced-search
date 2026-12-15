(function($) {
    'use strict';

    function getConfig() {
        return window.alyntESAdminConfig || { i18n: {} };
    }

    function leaveCodeEditor(codemirror, forward) {
        const textarea = codemirror.getTextArea();
        const wrapper = codemirror.getWrapperElement();
        const controls = Array.from(textarea.form.elements);
        const index = controls.indexOf(textarea);
        const adjacent = forward ? controls.slice(index + 1) : controls.slice(0, index).reverse();
        const target = adjacent.find(function(control) {
            return !wrapper.contains(control) && !control.disabled && control.tabIndex >= 0
                && control.getClientRects().length > 0;
        });
        if (target) {
            target.focus();
        }
    }

    function initializeCustomCssEditor(config, onDirtyChange) {
        if (!config.codeEditor || !config.codeEditor.settings || !window.wp || !wp.codeEditor) {
            return null;
        }

        const textarea = document.getElementById(config.codeEditor.textareaId);
        if (!textarea) {
            return null;
        }
        const settings = Object.assign({}, config.codeEditor.settings, {
            onTabNext: function(codemirror) { leaveCodeEditor(codemirror, true); },
            onTabPrevious: function(codemirror) { leaveCodeEditor(codemirror, false); }
        });
        const editor = wp.codeEditor.initialize(textarea, settings);
        if (editor && editor.codemirror) {
            const input = editor.codemirror.getInputField();
            const label = textarea.labels[0];
            if (label) {
                label.id = label.id || textarea.id + '-label';
                input.setAttribute('aria-labelledby', label.id);
            }
            input.setAttribute('aria-describedby', textarea.getAttribute('aria-describedby'));
            if (textarea.getAttribute('aria-invalid') === 'true') {
                input.setAttribute('aria-invalid', 'true');
            }
            document.getElementById('alynt_es_custom_css_keyboard_help').hidden = false;

            editor.codemirror.on('change', function() {
                editor.codemirror.save();
                onDirtyChange();
            });
        }

        return editor;
    }

    function getErrorId($input) {
        return $input.attr('id') + '-error';
    }

    function showFieldError($input, message) {
        const errorId = getErrorId($input);
        let $error = $('#' + errorId);

        if (!$error.length) {
            $error = $('<p class="alynt-es-field-error" role="alert" id="' + errorId + '"></p>');
            $input.after($error);
        }

        $error.text(message).show();
        $input.addClass('invalid').attr('aria-invalid', 'true');

        const describedBy = ($input.attr('aria-describedby') || '').split(' ').filter(Boolean);
        if (describedBy.indexOf(errorId) === -1) {
            describedBy.push(errorId);
            $input.attr('aria-describedby', describedBy.join(' '));
        }
    }

    function clearFieldError($input) {
        const errorId = getErrorId($input);
        $('#' + errorId).remove();
        $input.removeClass('invalid').removeAttr('aria-invalid');

        const describedBy = ($input.attr('aria-describedby') || '').split(' ').filter(function(value) {
            return value && value !== errorId;
        });

        if (describedBy.length) {
            $input.attr('aria-describedby', describedBy.join(' '));
        } else {
            $input.removeAttr('aria-describedby');
        }
    }

    function validateColorInput($input) {
        const colorValue = $input.val();
        const config = getConfig();

        if (/^#[0-9A-Fa-f]{6}$/.test(colorValue)) {
            clearFieldError($input);
            return true;
        }

        showFieldError($input, config.i18n.invalidColor);
        return false;
    }

    function bindColorFields(onDirtyChange) {
        $('.color-picker').on('input change', function() {
            const targetName = $(this).data('target');
            const colorValue = $(this).val();
            const $targetInput = $('input[name="' + targetName + '"]');
            $targetInput.val(colorValue);
            clearFieldError($targetInput);
            onDirtyChange();
        });

        $('.color-text').on('input change blur', function() {
            const $input = $(this);
            const colorValue = $input.val();
            const targetPicker = $input.siblings('.color-picker');

            if (validateColorInput($input)) {
                targetPicker.val(colorValue);
            }

            onDirtyChange();
        });

        $('.color-picker').each(function() {
            const targetName = $(this).data('target');
            const textInput = $('input[name="' + targetName + '"]');

            if (textInput.length) {
                $(this).val(textInput.val());
            }
        });
    }

    function setPending($form, pending, label) {
        const $buttons = $form.find(':submit');
        $buttons.each(function() {
            const $button = $(this);
            const originalLabel = $button.data('alyntOriginalLabel');
            if (pending) {
                $button.data('alyntOriginalLabel', $button.val()).val(label);
            } else if (originalLabel !== undefined) {
                $button.val(originalLabel);
            }
            $button.prop('disabled', pending).attr('aria-disabled', pending ? 'true' : 'false');
        });
        $form.attr('aria-busy', pending ? 'true' : 'false');
        $('.alynt-es-admin-status').text(pending ? label : '');
    }

    $(document).ready(function() {
        const config = getConfig();
        const $form = $('.alynt-es-settings-form');
        const $saveDiagnostics = $('.alynt-es-diagnostics-save');
        const $clearDiagnostics = $('.alynt-es-diagnostics-clear');
        const $pendingForms = $form.add($saveDiagnostics).add($clearDiagnostics);
        let isDirty = $form.find('#alynt_es_custom_css[aria-invalid="true"]').length > 0;
        function markDirty() {
            isDirty = true;
        }
        const customCssEditor = initializeCustomCssEditor(config, markDirty);

        bindColorFields(markDirty);

        $form.on('input change', 'input, select, textarea', function() {
            isDirty = true;
        });

        $form.on('submit', function(event) {
            if ($form.attr('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }

            let firstInvalidField = null;

            if (customCssEditor && customCssEditor.codemirror) {
                customCssEditor.codemirror.save();
            }

            $('.color-text').each(function() {
                const $input = $(this);
                if (!validateColorInput($input) && !firstInvalidField) {
                    firstInvalidField = $input;
                }
            });

            if (firstInvalidField) {
                event.preventDefault();
                firstInvalidField.trigger('focus');
                return;
            }

            isDirty = false;
            setPending($form, true, config.i18n.saving);
        });

        $saveDiagnostics.add($clearDiagnostics).on('submit', function(event) {
            const $action = $(this);
            if ($action.attr('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }

            const label = $action.hasClass('alynt-es-diagnostics-clear') ? config.i18n.clearing : config.i18n.saving;
            setPending($action, true, label);
        });

        $(window).on('pageshow', function() {
            $pendingForms.filter('[aria-busy="true"]').each(function() {
                setPending($(this), false);
            });
        });

        $(window).on('beforeunload', function() {
            if (!isDirty) {
                return undefined;
            }

            return config.i18n.unsavedChanges;
        });
    });
})(jQuery);
