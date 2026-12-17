<div class="wrap">
    <h1>Управление школьным расписанием</h1>
    
    <?php
    // Добавим отладочную информацию
    if (WP_DEBUG) {
        echo '<!-- Debug: Subjects -->';
        echo '<!-- ' . print_r($schedule, true) . ' -->';
        echo '<!-- Debug: Categories -->';
        echo '<!-- ' . print_r($categories, true) . ' -->';
        echo '<!-- Debug: Subject Categories -->';
        echo '<!-- ' . print_r($subject_categories, true) . ' -->';
    }
    ?>

    <?php if (isset($_GET['file-uploaded'])): ?>
        <div class="notice notice-success">
            <p>Файл успешно загружен и активирован.</p>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="notice notice-error">
            <p>
                <?php
                switch ($_GET['error']) {
                    case 'upload':
                        echo 'Ошибка при загрузке файла.';
                        break;
                    case 'file-type':
                        echo 'Допускаются только XML файлы.';
                        break;
                    case 'move-failed':
                        echo 'Не удалось сохранить файл.';
                        break;
                    case 'file-not-found':
                        echo 'Файл не найден.';
                        break;
                    case 'invalid-xml':
                        echo 'Загруженный файл не содержит корректного расписания.';
                        break;
                    case 'parse-error':
                        echo 'Ошибка при обработке файла. Проверьте формат XML.';
                        break;
                    case 'directory-creation-failed':
                        echo 'Не удалось создать директорию для загрузки файлов. Проверьте права доступа.';
                        break;
                    default:
                        echo 'Произошла неизвестная ошибка.';
                }
                ?>
            </p>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['file-deleted'])): ?>
        <div class="notice notice-success">
            <p>Файл успешно удален.</p>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['settings-updated'])): ?>
        <div class="notice notice-success">
            <p>Настройки сохранены.</p>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Файлы расписания</h2>
        <form class="upload-form" method="POST" enctype="multipart/form-data"
              action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('schedule_upload', 'schedule_nonce'); ?>
            <input type="hidden" name="action" value="upload_schedule">
            <input type="file" name="schedule_file" accept=".xml" required>
            <button type="submit" class="button button-primary">Загрузить</button>
        </form>

        <?php if (!empty($files)): ?>
        <div class="file-list">
            <?php foreach(array_reverse($files) as $file): ?>
                <div class="file-item <?php echo ($file === $schedule_file) ? 'active' : ''; ?>">
                    <div class="file-info">
                        <span class="file-name"><?php echo esc_html(basename($file)); ?></span>
                        <span class="file-date">
                            <?php echo esc_html(date('d.m.Y H:i', filemtime($file))); ?>
                        </span>
                    </div>
                    <?php if ($file !== $schedule_file): ?>
                        <div class="file-actions">
                            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="activate-form">
                                <?php wp_nonce_field('activate_schedule', 'schedule_nonce'); ?>
                                <input type="hidden" name="action" value="activate_schedule">
                                <input type="hidden" name="schedule_file" value="<?php echo esc_attr($file); ?>">
                                <button type="submit" class="button button-secondary">Активировать</button>
                            </form>
                            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="delete-form">
                                <?php wp_nonce_field('delete_schedule', 'schedule_nonce'); ?>
                                <input type="hidden" name="action" value="delete_schedule">
                                <input type="hidden" name="schedule_file" value="<?php echo esc_attr($file); ?>">
                                <button type="submit" class="button button-danger">Удалить</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <span class="active-label">Активный</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($schedule['subjects'])): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <button type="button" class="toggle-card" aria-expanded="false">
                    Настройки категорий предметов
                    <span class="toggle-icon">▼</span>
                </button>
            </h2>
        </div>
        <div class="card-content" style="display: none;">
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('schedule_settings', 'schedule_nonce'); ?>
                <input type="hidden" name="action" value="save_schedule_settings">

                <div class="category-settings">
                    <!-- Секция видимости категорий -->
                    <div class="visibility-section">
                        <h3>Видимость категорий</h3>
                        <div class="category-toggles">
                            <?php foreach ($categories as $slug => $category): ?>
                                <div class="category-toggle">
                                    <label class="switch-label">
                                        <span class="category-name"><?php echo esc_html($category['name']); ?></span>
                                        <label class="switch">
                                            <input type="checkbox" 
                                                   name="category_visible[<?php echo esc_attr($slug); ?>]"
                                                   <?php checked($category['visible'], true); ?>>
                                            <span class="slider round"></span>
                                        </label>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Секция назначения категорий -->
                    <div class="assignment-section">
                        <h3>Назначение категорий предметам</h3>
                        <div class="subjects-grid">
                            <?php foreach ($schedule['subjects'] as $id => $subject): ?>
                                <div class="subject-item">
                                    <span class="subject-name"><?php echo esc_html($subject['name']); ?></span>
                                    <select name="subject_categories[<?php echo esc_attr($id); ?>]" class="compact-select">
                                        <?php foreach ($categories as $slug => $category): ?>
                                            <option value="<?php echo esc_attr($slug); ?>"
                                                    <?php selected($subject_categories[$id] ?? 'main', $slug); ?>>
                                                <?php echo esc_html($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="submit-wrapper">
                    <button type="submit" class="button button-primary">Сохранить настройки</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php
    $free_rooms_excluded = get_option('schedule_free_rooms_excluded', []);
    if (!is_array($free_rooms_excluded)) {
        $free_rooms_excluded = [];
    }
    $free_rooms_excluded = array_map('strval', $free_rooms_excluded);
    ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <button type="button" class="toggle-card" aria-expanded="false">
                    Свободные кабинеты
                    <span class="toggle-icon">▼</span>
                </button>
            </h2>
        </div>
        <div class="card-content" style="display: none;">
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('free_rooms_settings', 'free_rooms_nonce'); ?>
                <input type="hidden" name="action" value="save_free_rooms_settings">

                <p class="description">
                    Отметьте кабинеты, которые не нужно учитывать в списке свободных
                    и в сетке занятости. Неотмеченные кабинеты показываются как обычно.
                </p>

                <?php if (!empty($schedule['classrooms'])): ?>
                    <div class="free-rooms-exclude-actions">
                        <button type="button" class="button" id="freeRoomsSelectAll">Отметить все</button>
                        <button type="button" class="button" id="freeRoomsClearAll">Снять все</button>
                    </div>
                    <div class="free-rooms-exclude-grid">
                        <?php foreach ($schedule['classrooms'] as $room_id => $room): ?>
                            <label class="free-rooms-exclude-item">
                                <input type="checkbox"
                                       name="free_rooms_excluded[]"
                                       value="<?php echo esc_attr($room_id); ?>"
                                       <?php checked(in_array((string) $room_id, $free_rooms_excluded, true)); ?>>
                                <span><?php echo esc_html($room['name']); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Загрузите расписание, чтобы выбрать кабинеты.</p>
                <?php endif; ?>

                <div class="submit-wrapper">
                    <button type="submit" class="button button-primary">Сохранить</button>
                </div>
            </form>
        </div>
    </div>

    <?php
    $visible_group_ids = get_option('schedule_visible_class_groups', null);
    $group_selection_configured = is_array($visible_group_ids);
    if (!$group_selection_configured) {
        $visible_group_ids = [];
    }
    $visible_group_ids = array_map('strval', $visible_group_ids);

    $hidden_group_names = get_option('schedule_hidden_group_names', []);
    if (!is_array($hidden_group_names)) {
        $hidden_group_names = [];
    }
    $hidden_group_names = array_map('strval', $hidden_group_names);
    $display_enabled = get_option('schedule_show_class_groups') === 'on';
    $groups_configured = $group_selection_configured || !empty($hidden_group_names);

    $classes_with_groups = [];
    $all_group_names = [];
    if (!empty($schedule['classes'])) {
        foreach ($schedule['classes'] as $class_id => $class) {
            $subgroups = [];
            foreach (($class['groups'] ?? []) as $group_id => $group) {
                if (empty($group['entireclass']) && !empty($group['name'])) {
                    $subgroups[$group_id] = $group;
                    $all_group_names[trim($group['name'])] = trim($group['name']);
                }
            }
            if (!empty($subgroups)) {
                $classes_with_groups[$class_id] = [
                    'name' => $class['name'],
                    'groups' => $subgroups,
                ];
            }
        }
        uasort($classes_with_groups, function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        ksort($all_group_names, SORT_NATURAL | SORT_FLAG_CASE);
    }
    ?>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <button type="button" class="toggle-card" aria-expanded="false">
                    Отображение групп классов
                    <span class="toggle-icon">▼</span>
                </button>
            </h2>
        </div>
        <div class="card-content" style="display: none;">
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('display_settings', 'display_nonce'); ?>
                <input type="hidden" name="action" value="save_display_settings">

                <div class="setting-row">
                    <label class="switch-label">
                        <span>Показывать группы классов в карточках уроков</span>
                        <label class="switch">
                            <input type="checkbox"
                                   name="show_class_groups"
                                   <?php checked(get_option('schedule_show_class_groups'), 'on'); ?>>
                            <span class="slider round"></span>
                        </label>
                    </label>
                    <p class="description">
                        Если в XML-файле есть подгруппы классов, они будут показаны рядом с классом
                        (например, «1 группа»). Для обычной страницы и панелей настройка общая.
                    </p>
                </div>

                <?php if (!$display_enabled && $groups_configured): ?>
                    <div class="notice notice-warning">
                        <p>Группы настроены, но их показ выключен. Включите переключатель выше и сохраните настройки.</p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($classes_with_groups)): ?>
                    <input type="hidden" name="groups_selection_present" value="1">
                    <div class="groups-selection-header">
                        <h3>Какие группы показывать</h3>
                        <div class="groups-selection-actions">
                            <button type="button" class="button" data-groups-action="all">Выбрать все</button>
                            <button type="button" class="button" data-groups-action="none">Снять все</button>
                        </div>
                    </div>

                    <div class="groups-selection">
                        <?php foreach ($classes_with_groups as $class): ?>
                            <div class="class-groups-item">
                                <div class="class-groups-title"><?php echo esc_html($class['name']); ?></div>
                                <div class="class-groups-list">
                                    <?php foreach ($class['groups'] as $group_id => $group): ?>
                                        <?php
                                        $is_checked = !$group_selection_configured
                                            || in_array((string) $group_id, $visible_group_ids, true);
                                        ?>
                                        <label class="group-checkbox">
                                            <input type="checkbox"
                                                   name="visible_class_groups[]"
                                                   value="<?php echo esc_attr($group_id); ?>"
                                                   <?php checked($is_checked); ?>>
                                            <span><?php echo esc_html($group['name']); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="description">
                        Отметьте группы, которые нужно показывать. Если снять все галочки,
                        группы не будут отображаться даже при включённом переключателе.
                    </p>

                    <?php if (!empty($all_group_names)): ?>
                        <input type="hidden" name="group_names_selection_present" value="1">
                        <div class="groups-selection-header">
                            <h3>Скрыть группы у всех классов</h3>
                            <div class="groups-selection-actions">
                                <button type="button" class="button" data-group-names-action="none">Показать все</button>
                                <button type="button" class="button" data-group-names-action="all">Скрыть все</button>
                            </div>
                        </div>
                        <div class="group-names-selection">
                            <?php foreach ($all_group_names as $group_name): ?>
                                <label class="group-checkbox">
                                    <input type="checkbox"
                                           name="hidden_group_names[]"
                                           value="<?php echo esc_attr($group_name); ?>"
                                           <?php checked(in_array($group_name, $hidden_group_names, true)); ?>>
                                    <span><?php echo esc_html($group_name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="description">
                            Отмеченные группы будут скрыты у всех классов. Это работает вместе
                            с выбором групп выше: скрытая группа не появится, даже если она отмечена
                            в списке класса.
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="description">В загруженном XML нет подгрупп классов.</p>
                <?php endif; ?>

                <div class="submit-wrapper">
                    <button type="submit" class="button button-primary">Сохранить настройки</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <button type="button" class="toggle-card" aria-expanded="false">
                    Настройки бегущей строки
                    <span class="toggle-icon">▼</span>
                </button>
            </h2>
        </div>
        <div class="card-content" style="display: none;">
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('marquee_settings', 'marquee_nonce'); ?>
                <input type="hidden" name="action" value="save_marquee_settings">
                
                <div class="marquee-settings">
                    <?php
                    $marquee_text_color = (string) get_option('schedule_marquee_text_color', '#ffffff');
                    $marquee_bg_color = (string) get_option('schedule_marquee_bg_color', '#3b82f6');
                    if ($marquee_text_color === '') {
                        $marquee_text_color = '#ffffff';
                    }
                    if ($marquee_bg_color === '') {
                        $marquee_bg_color = '#3b82f6';
                    }

                    // Готовые цвета: переменные фронтенд-темы и базовые нейтральные.
                    $marquee_color_presets = [
                        ['value' => 'var(--primary)', 'hex' => '#3b82f6', 'label' => 'Основной синий'],
                        ['value' => 'var(--primary-dark)', 'hex' => '#2563eb', 'label' => 'Тёмно-синий'],
                        ['value' => 'var(--primary-light)', 'hex' => '#60a5fa', 'label' => 'Светло-синий'],
                        ['value' => 'var(--success)', 'hex' => '#22c55e', 'label' => 'Зелёный'],
                        ['value' => 'var(--warning)', 'hex' => '#f59e0b', 'label' => 'Янтарный'],
                        ['value' => 'var(--danger)', 'hex' => '#ef4444', 'label' => 'Красный'],
                        ['value' => 'var(--secondary)', 'hex' => '#64748b', 'label' => 'Серый'],
                        ['value' => '#ffffff', 'hex' => '#ffffff', 'label' => 'Белый'],
                        ['value' => '#1d2327', 'hex' => '#1d2327', 'label' => 'Тёмный'],
                        ['value' => 'transparent', 'hex' => '#f0f0f1', 'label' => 'Прозрачный'],
                    ];

                    $render_marquee_color_field = function ($id, $name, $label, $value) use ($marquee_color_presets) {
                        $picker_value = preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : '#3b82f6';
                        ?>
                        <div class="setting-row color-setting" data-color-field>
                            <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?>:</label>
                            <div class="color-field">
                                <div class="color-presets" role="group" aria-label="Готовые цвета">
                                    <?php foreach ($marquee_color_presets as $preset): ?>
                                        <button type="button"
                                                class="color-swatch"
                                                data-color="<?php echo esc_attr($preset['value']); ?>"
                                                style="background: <?php echo esc_attr($preset['hex']); ?>"
                                                aria-label="<?php echo esc_attr($preset['label'] . ': ' . $preset['value']); ?>"
                                                title="<?php echo esc_attr($preset['label'] . ' — ' . $preset['value']); ?>"></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="color-inputs">
                                    <input type="color"
                                           class="color-picker"
                                           value="<?php echo esc_attr($picker_value); ?>"
                                           aria-label="Палитра: <?php echo esc_attr($label); ?>">
                                    <input type="text"
                                           id="<?php echo esc_attr($id); ?>"
                                           name="<?php echo esc_attr($name); ?>"
                                           class="color-value"
                                           value="<?php echo esc_attr($value); ?>"
                                           spellcheck="false"
                                           autocomplete="off"
                                           placeholder="#3b82f6, rgb(59 130 246), hsl(217 91% 60%), var(--primary)">
                                </div>
                                <p class="color-hint">Готовый цвет, палитра или ручной ввод: HEX, RGB(A), HSL(A), имя цвета или <code>var(--переменная)</code>.</p>
                            </div>
                        </div>
                        <?php
                    };
                    ?>
                    <div class="setting-row">
                        <label class="switch-label">
                            <span>Включить бегущую строку</span>
                            <label class="switch">
                                <input type="checkbox" 
                                       name="marquee_enabled"
                                       <?php checked(get_option('schedule_marquee_enabled'), 'on'); ?>>
                                <span class="slider round"></span>
                            </label>
                        </label>
                    </div>
                    
                    <div class="setting-row">
                        <label for="marquee_text">Текст бегущей строки:</label>
                        <textarea id="marquee_text" 
                                  name="marquee_text" 
                                  rows="3" 
                                  class="large-text"><?php echo esc_textarea(get_option('schedule_marquee_text')); ?></textarea>
                    </div>
                    
                    <div class="setting-row">
                        <label for="marquee_type">Тип отображения:</label>
                        <select name="marquee_type" id="marquee_type">
                            <option value="scroll" <?php selected(get_option('schedule_marquee_type'), 'scroll'); ?>>Бегущая строка</option>
                            <option value="fixed" <?php selected(get_option('schedule_marquee_type'), 'fixed'); ?>>Фиксированный текст</option>
                        </select>
                    </div>
                    
                    <div class="setting-row">
                        <label for="marquee_speed">Скорость прокрутки (секунд):</label>
                        <input type="number" 
                               id="marquee_speed" 
                               name="marquee_speed" 
                               min="5" 
                               max="60" 
                               value="<?php echo esc_attr(get_option('schedule_marquee_speed', '30')); ?>">
                    </div>

                    <div class="setting-row">
                        <label for="marquee_font_size">Размер шрифта (px):</label>
                        <input type="number" 
                               id="marquee_font_size" 
                               name="marquee_font_size" 
                               min="12" 
                               max="32" 
                               value="<?php echo esc_attr(get_option('schedule_marquee_font_size', '16')); ?>">
                    </div>
                    
                    <?php
                    $render_marquee_color_field('marquee_text_color', 'marquee_text_color', 'Цвет текста', $marquee_text_color);
                    $render_marquee_color_field('marquee_bg_color', 'marquee_bg_color', 'Цвет фона', $marquee_bg_color);
                    ?>

                    <div class="setting-row">
                        <label>Предпросмотр:</label>
                        <div class="marquee-preview" data-marquee-preview>
                            <div class="marquee-preview-bar">
                                <span data-marquee-preview-text>Так будет выглядеть бегущая строка</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="submit-wrapper">
                        <button type="submit" class="button button-primary">Сохранить настройки</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <button type="button" class="toggle-card" aria-expanded="false">
                    Настройки баннеров и заголовка
                    <span class="toggle-icon">▼</span>
                </button>
            </h2>
        </div>
        <div class="card-content" style="display: none;">
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                <?php wp_nonce_field('banner_settings', 'banner_nonce'); ?>
                <input type="hidden" name="action" value="save_banner_settings">
                
                <div class="banner-settings">
                    <!-- Настройки заголовка -->
                    <h3>Настройки заголовка</h3>
                    <div class="banner-header-fields">
                    <div class="setting-row">
                        <label for="header_text">Текст заголовка:</label>
                        <input type="text" 
                               id="header_text" 
                               name="header_text" 
                               class="regular-text"
                               value="<?php echo esc_attr(get_option('schedule_header_text', 'Расписание занятий')); ?>">
                    </div>

                    <div class="setting-row">
                        <label for="header_position">Расположение заголовка:</label>
                        <select name="header_position" id="header_position">
                            <option value="left" <?php selected(get_option('schedule_header_position'), 'left'); ?>>Слева</option>
                            <option value="center" <?php selected(get_option('schedule_header_position'), 'center'); ?>>По центру</option>
                            <option value="right" <?php selected(get_option('schedule_header_position'), 'right'); ?>>Справа</option>
                            <option value="top" <?php selected(get_option('schedule_header_position'), 'top'); ?>>Сверху</option>
                            <option value="bottom" <?php selected(get_option('schedule_header_position'), 'bottom'); ?>>Снизу</option>
                        </select>
                    </div>
                    </div>

                    <div class="banner-columns">
                    <div class="banner-column">
                    <!-- Настройки для обычной страницы -->
                    <h3>Настройки для обычной страницы</h3>
                    <div class="setting-row">
                        <label class="switch-label">
                            <span>Показывать баннер</span>
                            <label class="switch">
                                <input type="checkbox" 
                                       name="banner_enabled_regular"
                                       <?php checked(get_option('schedule_banner_enabled_regular'), 'on'); ?>>
                                <span class="slider round"></span>
                            </label>
                        </label>
                    </div>
                    
                    <div class="setting-row">
                        <label for="banner_content_regular">HTML-код баннера:</label>
                        <textarea id="banner_content_regular" 
                                  name="banner_content_regular" 
                                  rows="5" 
                                  class="large-text code"><?php echo esc_textarea(get_option('schedule_banner_content_regular')); ?></textarea>
                    </div>

                    <div class="setting-row">
                        <label class="switch-label">
                            <span>Показывать QR-код</span>
                            <label class="switch">
                                <input type="checkbox" 
                                       name="qr_enabled_regular"
                                       <?php checked(get_option('schedule_qr_enabled_regular'), 'on'); ?>>
                                <span class="slider round"></span>
                            </label>
                        </label>
                    </div>

                    <div class="setting-row">
                        <label for="qr_image_regular">Изображение QR-кода:</label>
                        <input type="file" 
                               id="qr_image_regular" 
                               name="qr_image_regular" 
                               accept="image/*">
                        <?php if ($current_qr = get_option('schedule_qr_image_regular')): ?>
                            <div class="current-image">
                                <img src="<?php echo esc_url($current_qr); ?>" alt="Текущий QR-код" style="max-width: 100px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="setting-row">
                        <label for="qr_size_regular">Размер QR-кода (px):</label>
                        <input type="number" 
                               id="qr_size_regular" 
                               name="qr_size_regular" 
                               min="50" 
                               max="300" 
                               value="<?php echo esc_attr(get_option('schedule_qr_size_regular', '100')); ?>">
                    </div>

                    <div class="setting-row">
                        <label for="qr_position_regular">Расположение QR-кода:</label>
                        <select name="qr_position_regular" id="qr_position_regular">
                            <option value="left" <?php selected(get_option('schedule_qr_position_regular'), 'left'); ?>>Слева</option>
                            <option value="right" <?php selected(get_option('schedule_qr_position_regular'), 'right'); ?>>Справа</option>
                        </select>
                    </div>

                    <div class="setting-row">
                        <label for="qr_url_regular">URL для QR-кода:</label>
                        <input type="url" 
                               id="qr_url_regular" 
                               name="qr_url_regular" 
                               class="regular-text"
                               value="<?php echo esc_attr(get_option('schedule_qr_url_regular')); ?>"
                               placeholder="https://example.com">
                    </div>

                    </div>
                    <div class="banner-column">
                    <!-- Настройки для панелей -->
                    <h3>Настройки для панелей</h3>
                    <div class="setting-row">
                        <label class="switch-label">
                            <span>Показывать баннер</span>
                            <label class="switch">
                                <input type="checkbox" 
                                       name="banner_enabled_panel"
                                       <?php checked(get_option('schedule_banner_enabled_panel'), 'on'); ?>>
                                <span class="slider round"></span>
                            </label>
                        </label>
                    </div>
                    
                    <div class="setting-row">
                        <label for="banner_content_panel">HTML-код баннера:</label>
                        <textarea id="banner_content_panel" 
                                  name="banner_content_panel" 
                                  rows="5" 
                                  class="large-text code"><?php echo esc_textarea(get_option('schedule_banner_content_panel')); ?></textarea>
                    </div>

                    <div class="setting-row">
                        <label class="switch-label">
                            <span>Показывать QR-код</span>
                            <label class="switch">
                                <input type="checkbox" 
                                       name="qr_enabled_panel"
                                       <?php checked(get_option('schedule_qr_enabled_panel'), 'on'); ?>>
                                <span class="slider round"></span>
                            </label>
                        </label>
                    </div>

                    <div class="setting-row">
                        <label for="qr_image_panel">Изображение QR-кода:</label>
                        <input type="file" 
                               id="qr_image_panel" 
                               name="qr_image_panel" 
                               accept="image/*">
                        <?php if ($current_qr = get_option('schedule_qr_image_panel')): ?>
                            <div class="current-image">
                                <img src="<?php echo esc_url($current_qr); ?>" alt="Текущий QR-код" style="max-width: 100px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="setting-row">
                        <label for="qr_size_panel">Размер QR-кода (px):</label>
                        <input type="number" 
                               id="qr_size_panel" 
                               name="qr_size_panel" 
                               min="50" 
                               max="300" 
                               value="<?php echo esc_attr(get_option('schedule_qr_size_panel', '100')); ?>">
                    </div>

                    <div class="setting-row">
                        <label for="qr_position_panel">Расположение QR-кода:</label>
                        <select name="qr_position_panel" id="qr_position_panel">
                            <option value="left" <?php selected(get_option('schedule_qr_position_panel'), 'left'); ?>>Слева</option>
                            <option value="right" <?php selected(get_option('schedule_qr_position_panel'), 'right'); ?>>Справа</option>
                        </select>
                    </div>

                    <div class="setting-row">
                        <label for="qr_url_panel">URL для QR-кода:</label>
                        <input type="url" 
                               id="qr_url_panel" 
                               name="qr_url_panel" 
                               class="regular-text"
                               value="<?php echo esc_attr(get_option('schedule_qr_url_panel')); ?>"
                               placeholder="https://example.com">
                    </div>
                    </div>
                    </div>

                    <div class="submit-wrapper">
                        <button type="submit" class="button button-primary">Сохранить настройки</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php
    $button_placement_options = [
        'header' => 'В шапке',
        'right' => 'Справа, постоянно',
        'left' => 'Слева, постоянно',
        'bottom' => 'Снизу, постоянно',
        'scroll-right' => 'Справа при прокрутке',
        'scroll-left' => 'Слева при прокрутке',
        'scroll-bottom' => 'Снизу при прокрутке',
    ];
    $button_settings = [
        'schedule_main_buttons_desktop' => [
            'label' => 'Основное расписание — компьютер',
            'default' => 'header',
        ],
        'schedule_main_buttons_mobile' => [
            'label' => 'Основное расписание — мобильные',
            'default' => 'header',
        ],
        'schedule_panels_buttons_desktop' => [
            'label' => 'Панели — компьютер',
            'default' => 'header',
        ],
        'schedule_panels_buttons_mobile' => [
            'label' => 'Панели — мобильные',
            'default' => 'header',
        ],
    ];
    $current_buttons = [];
    foreach ($button_settings as $option_name => $setting) {
        $value = get_option($option_name, $setting['default']);
        if (!isset($button_placement_options[$value])) {
            $value = $setting['default'];
        }
        $current_buttons[$option_name] = $value;
    }
    ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <button type="button" class="toggle-card" aria-expanded="false">
                    Расположение кнопок
                    <span class="toggle-icon">▼</span>
                </button>
            </h2>
        </div>
        <div class="card-content" style="display: none;">
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('layout_settings', 'layout_nonce'); ?>
                <input type="hidden" name="action" value="save_layout_settings">

                <p class="description">
                    Можно задать отдельно для основной страницы и панелей, для
                    компьютеров и мобильных. Варианты «постоянно» закрепляют кнопки
                    сразу, варианты «при прокрутке» показывают их в шапке, а после
                    прокрутки переносят в выбранное место.
                </p>

                <h3>Расположение кнопок</h3>
                <table class="form-table">
                    <tbody>
                        <?php foreach ($button_settings as $option_name => $setting): ?>
                            <tr>
                                <th scope="row">
                                    <label for="<?php echo esc_attr($option_name); ?>">
                                        <?php echo esc_html($setting['label']); ?>
                                    </label>
                                </th>
                                <td>
                                    <select id="<?php echo esc_attr($option_name); ?>" name="<?php echo esc_attr($option_name); ?>">
                                        <?php foreach ($button_placement_options as $value => $label): ?>
                                            <option value="<?php echo esc_attr($value); ?>" <?php selected($current_buttons[$option_name], $value); ?>>
                                                <?php echo esc_html($label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="submit-wrapper">
                    <button type="submit" class="button button-primary">Сохранить настройки</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Публичные страницы</h2>
        <p>Публичные страницы приложения доступны по постоянным адресам:</p>
        <table class="list">
            <thead>
                <tr>
                    <th>Страница</th>
                    <th>Адрес</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Обычное расписание</strong></td>
                    <td><code><?php echo esc_html(App_Config::site_url('/')); ?></code></td>
                    <td>
                        <a class="button" href="<?php echo esc_url(App_Config::site_url('/')); ?>" target="_blank" rel="noopener">Открыть</a>
                    </td>
                </tr>
                <tr>
                    <td><strong>Расписание для панелей</strong></td>
                    <td><code><?php echo esc_html(App_Config::site_url('panels')); ?></code></td>
                    <td>
                        <a class="button" href="<?php echo esc_url(App_Config::site_url('panels')); ?>" target="_blank" rel="noopener">Открыть</a>
                    </td>
                </tr>
                <tr>
                    <td><strong>Текущее расписание (XML)</strong></td>
                    <td><code><?php echo esc_html(App_Config::site_url('schedule.xml')); ?></code></td>
                    <td>
                        <a class="button" href="<?php echo esc_url(App_Config::site_url('schedule.xml')); ?>" target="_blank" rel="noopener">Открыть</a>
                    </td>
                </tr>
            </tbody>
        </table>
        <p class="description">
            Ссылка <code>/schedule.xml</code> всегда отдаёт XML активного файла расписания.
            Её можно использовать во внешних приложениях — ссылка не меняется при загрузке новой версии.
        </p>
    </div>
</div> 