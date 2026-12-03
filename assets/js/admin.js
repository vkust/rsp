(function () {
    'use strict';

    function initCardToggles() {
        var buttons = document.querySelectorAll('.toggle-card');

        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function () {
                var header = button.closest('.card-header');
                if (!header) {
                    return;
                }

                var content = header.nextElementSibling;
                if (!content || !content.classList.contains('card-content')) {
                    return;
                }

                var isExpanded = button.getAttribute('aria-expanded') === 'true';
                button.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');

                if (isExpanded) {
                    content.style.height = content.scrollHeight + 'px';
                    content.style.transition = 'height 0.3s ease';
                    requestAnimationFrame(function () {
                        content.style.height = '0px';
                    });
                    window.setTimeout(function () {
                        content.style.display = 'none';
                        content.style.height = '';
                        content.style.transition = '';
                    }, 300);
                } else {
                    content.style.display = 'block';
                    content.style.height = '0px';
                    content.style.transition = 'height 0.3s ease';
                    requestAnimationFrame(function () {
                        content.style.height = content.scrollHeight + 'px';
                    });
                    window.setTimeout(function () {
                        content.style.height = '';
                        content.style.transition = '';
                    }, 300);
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCardToggles);
    } else {
        initCardToggles();
    }
})();

(function () {
    'use strict';

    function initGroupSelection() {
        var buttons = document.querySelectorAll('[data-groups-action]');

        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function () {
                var form = button.closest('form');
                var action = button.getAttribute('data-groups-action');
                var checkboxes = form
                    ? form.querySelectorAll('input[name="visible_class_groups[]"]')
                    : [];

                Array.prototype.forEach.call(checkboxes, function (checkbox) {
                    checkbox.checked = action === 'all';
                });
            });
        });
    }

    function initGroupNameSelection() {
        var buttons = document.querySelectorAll('[data-group-names-action]');

        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function () {
                var form = button.closest('form');
                var action = button.getAttribute('data-group-names-action');
                var checkboxes = form
                    ? form.querySelectorAll('input[name="hidden_group_names[]"]')
                    : [];

                Array.prototype.forEach.call(checkboxes, function (checkbox) {
                    checkbox.checked = action === 'all';
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initGroupSelection();
            initGroupNameSelection();
        });
    } else {
        initGroupSelection();
        initGroupNameSelection();
    }
})();

(function ($) {
    if (!$) {
        return;
    }

    $(function () {
        // Обработчик формы тестовых уведомлений
        $('#test-notification-form').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $result = $('#test-notification-result');
            var $submitButton = $form.find('button[type="submit"]');
            var ajaxUrl = (window.schoolSchedule && window.schoolSchedule.ajaxurl) || window.ajaxurl;

            // Получаем данные формы
            var type = $('#notification-type').val();
            var chatId = $('#chat-id').val();

            // Блокируем кнопку и показываем индикатор загрузки
            $submitButton.prop('disabled', true).text('Отправка...');
            $result.html('<div class="notice notice-info"><p>Отправка уведомления...</p></div>');

            // Отправляем AJAX запрос
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'test_notification',
                    _ajax_nonce: $form.find('input[name="_wpnonce"]').val(),
                    type: type,
                    chat_id: chatId
                },
                success: function (response) {
                    if (response.success) {
                        $result.html('<div class="notice notice-success"><p>' +
                            response.data.split('\n').join('<br>') + '</p></div>');
                    } else {
                        $result.html('<div class="notice notice-error"><p>Ошибка: ' +
                            (response.data || 'Неизвестная ошибка') + '</p></div>');
                    }
                },
                error: function (xhr, status, error) {
                    $result.html('<div class="notice notice-error"><p>Ошибка сервера: ' + error + '</p></div>');
                },
                complete: function () {
                    // Разблокируем кнопку и возвращаем исходный текст
                    $submitButton.prop('disabled', false).text('Отправить тестовое уведомление');
                }
            });
        });
    });
})(window.jQuery);

/* Свободные кабинеты: массовый выбор исключений */
(function ($) {
    $(function () {
        $('#freeRoomsSelectAll').on('click', function () {
            $('input[name="free_rooms_excluded[]"]').prop('checked', true);
        });

        $('#freeRoomsClearAll').on('click', function () {
            $('input[name="free_rooms_excluded[]"]').prop('checked', false);
        });
    });
})(window.jQuery);

/* Бегущая строка: готовые цвета, палитра, ручной ввод и предпросмотр */
(function () {
    'use strict';

    function rgbToHex(color) {
        var match = /rgba?\(([^)]+)\)/.exec(String(color || ''));
        if (!match) {
            return null;
        }
        var parts = match[1].split(/[,\s\/]+/).filter(Boolean);
        if (parts.length < 3) {
            return null;
        }
        var hex = '#';
        for (var i = 0; i < 3; i++) {
            var value = parseFloat(parts[i]);
            if (isNaN(value)) {
                return null;
            }
            if (parts[i].indexOf('%') !== -1) {
                value = value * 2.55;
            }
            var part = Math.max(0, Math.min(255, Math.round(value))).toString(16);
            hex += part.length === 1 ? '0' + part : part;
        }
        return hex;
    }

    function resolvePickerColor(value) {
        if (!value) {
            return null;
        }
        if (value.toLowerCase() === 'transparent') {
            return '#ffffff';
        }
        if (window.CSS && window.CSS.supports && !window.CSS.supports('color', value)) {
            return null;
        }
        var probe = document.createElement('span');
        probe.style.position = 'absolute';
        probe.style.visibility = 'hidden';
        probe.style.color = value;
        document.body.appendChild(probe);
        var computed = window.getComputedStyle(probe).color;
        document.body.removeChild(probe);
        return rgbToHex(computed);
    }

    function updatePreview() {
        var preview = document.querySelector('[data-marquee-preview]');
        if (!preview) {
            return;
        }

        var bar = preview.querySelector('.marquee-preview-bar');
        var textLabel = preview.querySelector('[data-marquee-preview-text]');
        var text = document.getElementById('marquee_text');
        var color = document.getElementById('marquee_text_color');
        var background = document.getElementById('marquee_bg_color');
        var size = document.getElementById('marquee_font_size');

        if (bar && color && color.value.trim() !== '') {
            bar.style.color = color.value.trim();
        }
        if (bar && background && background.value.trim() !== '') {
            bar.style.backgroundColor = background.value.trim();
        }
        if (bar) {
            var fontSize = parseInt(size && size.value, 10);
            bar.style.fontSize = (fontSize > 0 ? fontSize : 16) + 'px';
        }
        if (textLabel) {
            var value = text && text.value.trim();
            textLabel.textContent = value ? value.split('\n')[0] : 'Так будет выглядеть бегущая строка';
        }
    }

    function initColorFields() {
        var fields = document.querySelectorAll('[data-color-field]');

        Array.prototype.forEach.call(fields, function (field) {
            var input = field.querySelector('.color-value');
            var picker = field.querySelector('.color-picker');
            var hint = field.querySelector('.color-hint');
            var swatches = field.querySelectorAll('.color-swatch');

            if (!input || !picker) {
                return;
            }

            var defaultHint = hint ? hint.innerHTML : '';

            function setActiveSwatch(value) {
                Array.prototype.forEach.call(swatches, function (swatch) {
                    var active = swatch.getAttribute('data-color') === value;
                    swatch.classList.toggle('is-active', active);
                    swatch.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            }

            function updateValidity(value) {
                var valid = value === '' || !!(window.CSS && window.CSS.supports && window.CSS.supports('color', value));
                input.classList.toggle('is-invalid', !valid);
                if (hint) {
                    hint.classList.toggle('is-invalid', !valid);
                    hint.innerHTML = valid
                        ? defaultHint
                        : 'Формат не распознан. Примеры: #3b82f6, rgb(59 130 246), hsl(217 91% 60%), var(--primary).';
                }
            }

            function syncFromInput() {
                var value = input.value.trim();
                updateValidity(value);
                setActiveSwatch(value);
                var pickerValue = resolvePickerColor(value);
                if (pickerValue) {
                    picker.value = pickerValue;
                }
                updatePreview();
            }

            input.addEventListener('input', syncFromInput);
            input.addEventListener('change', syncFromInput);

            picker.addEventListener('input', function () {
                input.value = picker.value;
                updateValidity(input.value);
                setActiveSwatch(input.value);
                updatePreview();
            });

            Array.prototype.forEach.call(swatches, function (swatch) {
                swatch.addEventListener('click', function () {
                    input.value = swatch.getAttribute('data-color') || '';
                    syncFromInput();
                    input.focus();
                });
            });

            syncFromInput();
        });
    }

    function initMarqueePreview() {
        ['marquee_text', 'marquee_font_size'].forEach(function (id) {
            var element = document.getElementById(id);
            if (element) {
                element.addEventListener('input', updatePreview);
                element.addEventListener('change', updatePreview);
            }
        });
        updatePreview();
    }

    function initMarquee() {
        initColorFields();
        initMarqueePreview();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMarquee);
    } else {
        initMarquee();
    }
})();
