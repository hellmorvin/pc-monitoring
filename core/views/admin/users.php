<div class="users-page">
    <!-- Заголовок с действиями -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Управление пользователями</h1>
            <p class="page-description">Добавляйте и управляйте доступом к системе</p>
        </div>
        <button class="btn btn-primary" onclick="openAddUserModal()">
            Новый пользователь
        </button>
    </div>

    <!-- Статистика пользователей -->
    <div class="stats-grid">
        <div class="stat-card">

            <div class="stat-content">
                <span class="stat-label">Всего пользователей</span>
                <span class="stat-number"><?= count($users) ?></span>
                <span class="stat-change">Активных</span>
            </div>
        </div>
        
        <div class="stat-card">

            <div class="stat-content">
                <span class="stat-label">Администраторы</span>
                <span class="stat-number">
                    <?php 
                    $adminCount = 0;
                    foreach ($users as $u) {
                        if ($u['role'] === 'admin') $adminCount++;
                    }
                    echo $adminCount;
                    ?>
                </span>
                <span class="stat-change">Полный доступ</span>
            </div>
        </div>
        
        <div class="stat-card">

            <div class="stat-content">
                <span class="stat-label">Инженеры</span>
                <span class="stat-number">
                    <?php 
                    $engineerCount = 0;
                    foreach ($users as $u) {
                        if ($u['role'] === 'engineer') $engineerCount++;
                    }
                    echo $engineerCount;
                    ?>
                </span>
                <span class="stat-change">Технический доступ</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper gray">
            </div>
            <div class="stat-content">
                <span class="stat-label">Операторы</span>
                <span class="stat-number">
                    <?php
                    $operatorCount = 0;
                    foreach ($users as $u) {
                        if ($u['role'] === 'operator') $operatorCount++;
                    }
                    echo $operatorCount;
                    ?>
                </span>
                <span class="stat-change">Просмотр</span>
            </div>
        </div>
    </div>

    <!-- Таблица пользователей в современном стиле -->
    <div class="table-container">
        <div class="table-header">
            <h3 class="table-title">
                Список пользователей
            </h3>
            <div class="table-search">
                <input type="text" class="table-search-input" id="userSearch" placeholder="Поиск пользователей..." oninput="filterUsers()">
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пользователь</th>
                        <th>Роль</th>
                        <th>Статус</th>
                        <th>Дата регистрации</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    <?php foreach ($users as $user): ?>
                        <tr class="user-row" data-user-name="<?= strtolower($user['username']) ?>" data-user-full="<?= strtolower($user['full_name'] ?? '') ?>">
                            <td><span class="user-id">#<?= $user['id'] ?></span></td>
                            <td>
                                <div class="user-info-cell">
                                    <div class="user-avatar-small <?= $user['role'] ?>">
                                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="user-name-display"><?= htmlspecialchars($user['username']) ?></div>
                                        <div class="user-fullname"><?= htmlspecialchars($user['full_name'] ?? '—') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-badge <?= $user['role'] ?>">
                                    <?php 
                                        $roleIcons = [
                                            'admin' => '',
                                            'engineer' => '',
                                            'operator' => ''
                                        ];
                                        $roleNames = [
                                            'admin' => 'Администратор',
                                            'engineer' => 'Инженер',
                                            'operator' => 'Оператор'
                                        ];
                                        echo $roleIcons[$user['role']] . ' ' . $roleNames[$user['role']];
                                    ?>
                                </span>
                            </td>
                            <!-- В колонке "Статус" замените содержимое -->
<td>
    <div class="status-selector">
        <?php if ($user['username'] !== 'admin'): ?>
            <button 
                class="status-toggle-btn <?= $user['is_active'] ? 'active' : 'inactive' ?>" 
                onclick="toggleUserStatus(<?= $user['id'] ?>, <?= $user['is_active'] ? 'false' : 'true' ?>)"
                title="<?= $user['is_active'] ? 'Деактивировать' : 'Активировать' ?>"
            >
                <span class="status-dot <?= $user['is_active'] ? 'active-dot' : 'inactive-dot' ?>"></span>
                <span class="status-text"><?= $user['is_active'] ? 'Активен' : 'Деактивирован' ?></span>
                <span class="toggle-icon">↻</span>
            </button>
        <?php else: ?>
            <span class="status-badge active">
                <span class="status-dot"></span>
                Активен (системный)
            </span>
        <?php endif; ?>
    </div>
</td>
                            <td>
                                <div class="date-cell">
                                    <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                                    <span class="date-time"><?= date('H:i', strtotime($user['created_at'])) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn edit" onclick='editUser(<?= (int)$user['id'] ?>, <?= json_encode($user['username']) ?>, <?= json_encode($user['full_name'] ?? '') ?>, <?= json_encode($user['role']) ?>)'>
                                        <span >✏️</span>
                                        <span class="action-tooltip">Редактировать</span>
                                    </button>
                                    <?php if ($user['username'] !== 'admin'): ?>
                                        <button class="action-btn delete" onclick="deleteUser(<?= $user['id'] ?>, '<?= $user['username'] ?>')">
                                            <span>❌</span>
                                            <span class="action-tooltip">Удалить</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Информация о таблице -->
        <div class="table-footer">
            <div class="table-info">
                Показано <span id="visibleCount"><?= count($users) ?></span> из <?= count($users) ?> пользователей
            </div>
            <div class="table-pagination">
                <button class="pagination-btn" disabled>←</button>
                <button class="pagination-btn active">1</button>
                <button class="pagination-btn" disabled>→</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно для добавления/редактирования пользователя -->
<div id="userModal" class="modern-modal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">
                <span id="userModalTitle">Добавить пользователя</span>
            </div>
            <button class="modal-close" onclick="closeUserModal()">✕</button>
        </div>
        <div class="modal-body">
            <form id="userForm" method="POST" action="/admin/users">
                <input type="hidden" name="id" id="userId">
                
                <div class="form-group">
                    <label class="form-label">
                        Логин
                    </label>
                    <input type="text" name="username" id="username" class="form-input" placeholder="Введите логин" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Пароль
                    </label>
                    <input type="password" name="password" id="password" class="form-input" placeholder="Введите пароль" <?= !isset($_GET['edit']) ? 'required' : '' ?>>
                    <small class="form-hint" id="passwordHint">Оставьте пустым, чтобы не менять</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Полное имя
                    </label>
                    <input type="text" name="full_name" id="fullName" class="form-input" placeholder="Введите полное имя">
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Роль
                    </label>
                    <select name="role" id="role" class="form-select" required>
                        <option value="">Выберите роль</option>
                        <option value="admin">Администратор</option>
                        <option value="engineer">Инженер</option>
                        <option value="operator">Оператор</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeUserModal()">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span id="submitText">Добавить пользователя</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Стили страницы вынесены в /public/css/white-minimal.css */
</style>

<script>
let currentUserId = null;

function openAddUserModal() {
    document.getElementById('userModalTitle').textContent = 'Добавить пользователя';
    const userModalIcon = document.getElementById('userModalIcon');
    const submitIcon = document.getElementById('submitIcon');
    if (userModalIcon) userModalIcon.textContent = '👤';
    if (submitIcon) submitIcon.textContent = '➕';
    document.getElementById('submitText').textContent = 'Добавить пользователя';
    currentUserId = null;
    document.getElementById('userId').value = '';
    document.getElementById('username').value = '';
    document.getElementById('password').value = '';
    document.getElementById('fullName').value = '';
    document.getElementById('role').value = '';
    document.getElementById('password').required = true;
    document.getElementById('passwordHint').style.display = 'none';
    
    document.getElementById('userModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function editUser(id, username, fullName, role) {
    currentUserId = String(id || '');
    document.getElementById('userModalTitle').textContent = 'Редактировать пользователя';
    const userModalIcon = document.getElementById('userModalIcon');
    const submitIcon = document.getElementById('submitIcon');
    if (userModalIcon) userModalIcon.textContent = '✏️';
    if (submitIcon) submitIcon.textContent = '💾';
    document.getElementById('submitText').textContent = 'Сохранить изменения';
    document.getElementById('userId').value = currentUserId;
    document.getElementById('username').value = username;
    document.getElementById('fullName').value = fullName || '';
    document.getElementById('role').value = role;
    document.getElementById('password').required = false;
    document.getElementById('passwordHint').style.display = 'block';
    
    document.getElementById('userModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeUserModal() {
    currentUserId = null;
    document.getElementById('userId').value = '';
    document.getElementById('userModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function deleteUser(id, username) {
    if (confirm(`Удалить пользователя "${username}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/users';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;
        
        const deleteInput = document.createElement('input');
        deleteInput.type = 'hidden';
        deleteInput.name = 'delete';
        deleteInput.value = '1';
        
        form.appendChild(idInput);
        form.appendChild(deleteInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function filterUsers() {
    const searchTerm = document.getElementById('userSearch').value.toLowerCase();
    const rows = document.querySelectorAll('.user-row');
    let visibleCount = 0;
    
    rows.forEach(row => {
        const userName = row.dataset.userName;
        const userFull = row.dataset.userFull;
        
        const matches = userName.includes(searchTerm) || userFull.includes(searchTerm);
        row.style.display = matches ? '' : 'none';
        if (matches) visibleCount++;
    });
    
    document.getElementById('visibleCount').textContent = visibleCount;
}

// Закрытие по клику вне модального окна
window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (event.target === modal) {
        closeUserModal();
    }
}

function toggleUserStatus(userId, currentStatus) {
    const action = currentStatus ? 'деактивировать' : 'активировать';
    const confirmMsg = `Вы уверены, что хотите ${action} этого пользователя?`;
    
    if (confirm(confirmMsg)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/users';
        
        const userIdInput = document.createElement('input');
        userIdInput.type = 'hidden';
        userIdInput.name = 'user_id';
        userIdInput.value = userId;
        
        const toggleInput = document.createElement('input');
        toggleInput.type = 'hidden';
        toggleInput.name = 'toggle_status';
        toggleInput.value = '1';
        
        form.appendChild(userIdInput);
        form.appendChild(toggleInput);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
