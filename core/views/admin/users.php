<div class="users-page">
    <!-- Заголовок с действиями -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Управление пользователями</h1>
            <p class="page-description">Добавляйте и управляйте доступом к системе</p>
        </div>
        <button class="btn btn-primary" onclick="openAddUserModal()">
            <span>👤</span>
            Новый пользователь
        </button>
    </div>

    <!-- Статистика пользователей -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper blue">
                <span>👥</span>
            </div>
            <div class="stat-content">
                <span class="stat-label">Всего пользователей</span>
                <span class="stat-number"><?= count($users) ?></span>
                <span class="stat-change">Активных</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper green">
                <span>👑</span>
            </div>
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
            <div class="stat-icon-wrapper orange">
                <span>🔧</span>
            </div>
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
            <div class="stat-icon-wrapper purple">
                <span>👁️</span>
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
                <span class="table-icon">📋</span>
                Список пользователей
            </h3>
            <div class="table-search">
                <input type="text" class="table-search-input" id="userSearch" placeholder="Поиск пользователей..." oninput="filterUsers()">
                <span class="table-search-icon">🔍</span>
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
                                            'admin' => '👑',
                                            'engineer' => '🔧',
                                            'operator' => '👁️'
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
                            <td>
                                <span class="status-badge active">
                                    <span class="status-dot"></span>
                                    Активен
                                </span>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <span class="date-icon">📅</span>
                                    <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                                    <span class="date-time"><?= date('H:i', strtotime($user['created_at'])) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn edit" onclick="editUser(<?= $user['id'] ?>, '<?= $user['username'] ?>', '<?= $user['full_name'] ?>', '<?= $user['role'] ?>')">
                                        <span class="action-icon">✏️</span>
                                        <span class="action-tooltip">Редактировать</span>
                                    </button>
                                    <?php if ($user['username'] !== 'admin'): ?>
                                        <button class="action-btn delete" onclick="deleteUser(<?= $user['id'] ?>, '<?= $user['username'] ?>')">
                                            <span class="action-icon">🗑️</span>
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
                <span class="modal-icon" id="userModalIcon">👤</span>
                <span id="userModalTitle">Добавить пользователя</span>
            </div>
            <button class="modal-close" onclick="closeUserModal()">✕</button>
        </div>
        <div class="modal-body">
            <form id="userForm" method="POST" action="/admin/users">
                <input type="hidden" name="id" id="userId">
                
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">👤</span>
                        Логин
                    </label>
                    <input type="text" name="username" id="username" class="form-input" placeholder="Введите логин" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">🔒</span>
                        Пароль
                    </label>
                    <input type="password" name="password" id="password" class="form-input" placeholder="Введите пароль" <?= !isset($_GET['edit']) ? 'required' : '' ?>>
                    <small class="form-hint" id="passwordHint">Оставьте пустым, чтобы не менять</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">📝</span>
                        Полное имя
                    </label>
                    <input type="text" name="full_name" id="fullName" class="form-input" placeholder="Введите полное имя">
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">⚡</span>
                        Роль
                    </label>
                    <select name="role" id="role" class="form-select" required>
                        <option value="">Выберите роль</option>
                        <option value="admin">👑 Администратор</option>
                        <option value="engineer">🔧 Инженер</option>
                        <option value="operator">👁️ Оператор</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeUserModal()">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span id="submitIcon">➕</span>
                        <span id="submitText">Добавить пользователя</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Дополнительные стили для страницы пользователей */
.purple {
    background: linear-gradient(135deg, #a855f7, #9333ea);
}

.user-avatar-small {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.2rem;
    color: white;
    text-transform: uppercase;
}

.user-avatar-small.admin { background: linear-gradient(135deg, #ef4444, #dc2626); }
.user-avatar-small.engineer { background: linear-gradient(135deg, #f59e0b, #d97706); }
.user-avatar-small.operator { background: linear-gradient(135deg, #3b82f6, #2563eb); }

.user-info-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-name-display {
    font-weight: 600;
    color: var(--dark);
}

.user-fullname {
    font-size: 0.85rem;
    color: var(--gray);
}

.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 0.9rem;
    font-weight: 600;
}

.role-badge.admin {
    background: rgba(239, 68, 68, 0.1);
    color: #dc2626;
}

.role-badge.engineer {
    background: rgba(245, 158, 11, 0.1);
    color: #d97706;
}

.role-badge.operator {
    background: rgba(59, 130, 246, 0.1);
    color: #2563eb;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 500;
    background: rgba(34, 197, 94, 0.1);
    color: #16a34a;
}

.status-dot {
    width: 8px;
    height: 8px;
    background: #22c55e;
    border-radius: 50%;
    display: inline-block;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.date-cell {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--dark);
}

.date-icon {
    color: var(--gray);
}

.date-time {
    font-size: 0.85rem;
    color: var(--gray);
    margin-left: 4px;
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.action-btn {
    width: 36px;
    height: 36px;
    border: none;
    background: var(--gray-lightest);
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    transition: all var(--transition-fast);
}

.action-btn:hover {
    transform: translateY(-2px);
}

.action-btn.edit:hover {
    background: #3b82f6;
    color: white;
}

.action-btn.delete:hover {
    background: #ef4444;
    color: white;
}

.action-tooltip {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    background: var(--dark);
    color: white;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.75rem;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all var(--transition-fast);
    margin-bottom: 8px;
}

.action-btn:hover .action-tooltip {
    opacity: 1;
    visibility: visible;
}

.table-footer {
    padding: 16px 24px;
    border-top: 1px solid var(--gray-lightest);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
}

.table-info {
    color: var(--gray);
    font-size: 0.9rem;
}

.table-pagination {
    display: flex;
    gap: 4px;
}

.pagination-btn {
    width: 36px;
    height: 36px;
    border: 1px solid var(--gray-lightest);
    background: white;
    border-radius: 10px;
    cursor: pointer;
    transition: all var(--transition-fast);
}

.pagination-btn:hover:not(:disabled) {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.pagination-btn.active {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.pagination-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.form-hint {
    display: block;
    margin-top: 4px;
    font-size: 0.85rem;
    color: var(--gray);
}

/* Анимация для строк таблицы */
.user-row {
    transition: all var(--transition-fast);
}

.user-row:hover {
    background: var(--gray-lightest);
    transform: scale(1.01);
    box-shadow: var(--shadow-md);
}
</style>

<script>
let currentUserId = null;

function openAddUserModal() {
    document.getElementById('userModalTitle').textContent = 'Добавить пользователя';
    document.getElementById('userModalIcon').textContent = '👤';
    document.getElementById('submitIcon').textContent = '➕';
    document.getElementById('submitText').textContent = 'Добавить пользователя';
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
    document.getElementById('userModalTitle').textContent = 'Редактировать пользователя';
    document.getElementById('userModalIcon').textContent = '✏️';
    document.getElementById('submitIcon').textContent = '💾';
    document.getElementById('submitText').textContent = 'Сохранить изменения';
    document.getElementById('userId').value = id;
    document.getElementById('username').value = username;
    document.getElementById('fullName').value = fullName || '';
    document.getElementById('role').value = role;
    document.getElementById('password').required = false;
    document.getElementById('passwordHint').style.display = 'block';
    
    document.getElementById('userModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeUserModal() {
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
</script>