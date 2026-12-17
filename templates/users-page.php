<?php
/**
 * Админ-раздел «Пользователи»: учётные записи приложения.
 *
 * @var object[]    $accounts
 * @var object|null $edit_account
 * @var array|null  $self
 */
if (!defined('APP_ROOT')) {
    exit;
}

$notice_error = isset($_GET['error']) ? (string) wp_unslash($_GET['error']) : '';
$new_username = isset($_GET['new_username']) ? (string) wp_unslash($_GET['new_username']) : '';
$new_display_name = isset($_GET['new_display_name']) ? (string) wp_unslash($_GET['new_display_name']) : '';
$free_page_url = App_Config::site_url('free');
?>
<div class="wrap users-page">
    <h1>Пользователи</h1>
    <p class="description users-page-intro">
        Учётные записи для входа в приложение. «Администратор» получает полный доступ
        к панели управления, «Просмотр» — только к закрытой странице свободных учителей
        и кабинетов.
    </p>

    <?php if (isset($_GET['user-created'])): ?>
        <div class="notice notice-success"><p>Пользователь создан.</p></div>
    <?php endif; ?>
    <?php if (isset($_GET['user-updated'])): ?>
        <div class="notice notice-success"><p>Изменения сохранены.</p></div>
    <?php endif; ?>
    <?php if (isset($_GET['user-deleted'])): ?>
        <div class="notice notice-success"><p>Пользователь удалён.</p></div>
    <?php endif; ?>
    <?php if ($notice_error !== ''): ?>
        <div class="notice notice-error"><p><?php echo esc_html($notice_error); ?></p></div>
    <?php endif; ?>

    <?php if ($edit_account): ?>
        <div class="card">
            <h2>Изменить пользователя</h2>
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('app_users', 'app_users_nonce'); ?>
                <input type="hidden" name="action" value="update_app_user">
                <input type="hidden" name="user_id" value="<?php echo (int) $edit_account->id; ?>">

                <div class="user-form-grid">
                    <label class="field">
                        <span>Логин</span>
                        <input type="text" id="edit_username" name="username"
                               value="<?php echo esc_attr($edit_account->username); ?>" required>
                    </label>
                    <label class="field">
                        <span>Отображаемое имя</span>
                        <input type="text" id="edit_display_name" name="display_name"
                               value="<?php echo esc_attr($edit_account->display_name); ?>">
                        <span class="description">Показывается на закрытой странице.</span>
                    </label>
                    <label class="field">
                        <span>Новый пароль</span>
                        <input type="password" id="edit_password" name="password" autocomplete="new-password">
                        <span class="description">Оставьте пустым, чтобы не менять. Минимум 6 символов.</span>
                    </label>
                    <label class="field">
                        <span>Роль</span>
                        <select id="edit_role" name="role">
                            <option value="viewer" <?php selected($edit_account->role, 'viewer'); ?>>Просмотр</option>
                            <option value="admin" <?php selected($edit_account->role, 'admin'); ?>>Администратор</option>
                        </select>
                        <span class="description">«Администратор» получает полный доступ к панели управления.</span>
                    </label>
                </div>

                <div class="user-form-checks">
                    <label>
                        <input type="checkbox" name="can_view_free" value="1"
                               <?php checked((int) $edit_account->can_view_free, 1); ?>>
                        Доступ к свободным учителям и кабинетам
                    </label>
                    <label>
                        <input type="checkbox" name="is_active" value="1"
                               <?php checked((int) $edit_account->is_active, 1); ?>>
                        Учётная запись активна
                    </label>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary">Сохранить</button>
                    <a class="button" href="<?php echo esc_url(App_Config::site_url('admin?page=schedule-users')); ?>">Отмена</a>
                </p>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <h2>Добавить пользователя</h2>
            <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('app_users', 'app_users_nonce'); ?>
                <input type="hidden" name="action" value="create_app_user">

                <div class="user-form-grid">
                    <label class="field">
                        <span>Логин</span>
                        <input type="text" id="new_username_field" name="username"
                               value="<?php echo esc_attr($new_username); ?>"
                               pattern="[A-Za-zА-Яа-яЁё0-9._@\-]{3,64}" required>
                        <span class="description">3–64 символа: буквы, цифры, точка, дефис, подчёркивание или @.</span>
                    </label>
                    <label class="field">
                        <span>Отображаемое имя</span>
                        <input type="text" id="new_display_name_field" name="display_name"
                               value="<?php echo esc_attr($new_display_name); ?>">
                    </label>
                    <label class="field">
                        <span>Пароль</span>
                        <input type="password" id="new_password_field" name="password"
                               autocomplete="new-password" required>
                        <span class="description">Минимум 6 символов.</span>
                    </label>
                    <label class="field">
                        <span>Роль</span>
                        <select id="new_role_field" name="role">
                            <option value="viewer" selected>Просмотр</option>
                            <option value="admin">Администратор</option>
                        </select>
                        <span class="description">«Администратор» получает полный доступ к панели управления.</span>
                    </label>
                </div>

                <div class="user-form-checks">
                    <label>
                        <input type="checkbox" name="can_view_free" value="1" checked>
                        Доступ к свободным учителям и кабинетам
                    </label>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary">Создать пользователя</button>
                </p>
            </form>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Учётные записи</h2>
        <?php if (!$accounts): ?>
            <p class="description" style="margin:0;">Пока нет дополнительных пользователей. Вход администратора из <code>config.php</code> работает всегда.</p>
        <?php else: ?>
            <table class="list">
                <thead>
                    <tr>
                        <th>Логин</th>
                        <th>Имя</th>
                        <th>Роль</th>
                        <th>Свободные</th>
                        <th>Состояние</th>
                        <th>Последний вход</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $account): ?>
                        <tr>
                            <td><strong><?php echo esc_html($account->username); ?></strong></td>
                            <td><?php echo esc_html($account->display_name); ?></td>
                            <td><?php echo esc_html(app_accounts_role_label((string) $account->role)); ?></td>
                            <td>
                                <?php if ((string) $account->role === 'admin' || (int) $account->can_view_free === 1): ?>
                                    Да
                                <?php else: ?>
                                    Нет
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo ((int) $account->is_active === 1) ? 'Активна' : 'Отключена'; ?>
                            </td>
                            <td>
                                <?php
                                echo $account->last_login_at
                                    ? esc_html(date('d.m.Y H:i', strtotime((string) $account->last_login_at)))
                                    : '—';
                                ?>
                            </td>
                            <td class="file-actions">
                                <a class="button" href="<?php echo esc_url(add_query_arg(
                                    ['page' => 'schedule-users', 'edit' => (int) $account->id],
                                    App_Config::site_url('admin')
                                )); ?>">Изменить</a>
                                <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="delete-form"
                                      onsubmit="return confirm('Удалить пользователя «<?php echo esc_js($account->username); ?>»?');">
                                    <?php wp_nonce_field('app_users', 'app_users_nonce'); ?>
                                    <input type="hidden" name="action" value="delete_app_user">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $account->id; ?>">
                                    <button type="submit" class="button button-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <details class="card admin-details">
        <summary>Где открывается закрытая страница</summary>
        <p style="margin:0;">
            Свободные учителя и кабинеты открываются по адресу
            <code><?php echo esc_html($free_page_url); ?></code>.
            Доступ есть у администраторов и у пользователей с включённой галочкой
            «Доступ к свободным». Остальные увидят форму входа.
        </p>
    </details>
</div>
