<?php
// В начале файла уже нет запросов к БД, все данные уже в $halls
?>

<div class="halls-page">
    <!-- Заголовок с действиями -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Управление залами</h1>
            <p class="page-description">Организуйте компьютеры по залам и зонам</p>
        </div>
        <button class="btn btn-primary" onclick="openAddHallModal()">
            <span>🏛️</span>
            Новый зал
        </button>
    </div>

    <!-- Статистика залов -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper blue">
                <span>🏛️</span>
            </div>
            <div class="stat-content">
                <span class="stat-label">Всего залов</span>
                <span class="stat-number"><?= count($halls) ?></span>
                <span class="stat-change">Активных зон</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper green">
                <span>🖥️</span>
            </div>
            <div class="stat-content">
                <span class="stat-label">Всего компьютеров</span>
                <span class="stat-number">
                    <?= array_sum(array_column($halls, 'computers_count')) ?>
                </span>
                <span class="stat-change">Во всех залах</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper orange">
                <span>🟢</span>
            </div>
            <div class="stat-content">
                <span class="stat-label">Онлайн</span>
                <span class="stat-number">
                    <?= array_sum(array_column($halls, 'online_count')) ?>
                </span>
                <span class="stat-change">Компьютеров в сети</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper purple">
                <span>⚡</span>
            </div>
            <div class="stat-content">
                <span class="stat-label">Средняя загрузка</span>
                <span class="stat-number">
                    <?= round(array_sum(array_column($halls, 'avg_load')) / max(1, count($halls))) ?>%
                </span>
                <span class="stat-change">По всем залам</span>
            </div>
        </div>
    </div>

    <!-- Карточки залов -->
    <div class="halls-grid-modern" id="hallsGrid">
        <?php foreach ($halls as $hall): ?>
            <div class="hall-card-modern" data-hall-id="<?= $hall['id'] ?>">
                <div class="hall-card-header">
                    <div class="hall-icon">
                        <?php 
                            $icons = ['🎮', '👑', '🎯', '💼', '🎪', '🎨', '🎭', '🎪'];
                            echo $icons[($hall['id'] - 1) % count($icons)];
                        ?>
                    </div>
                    <div class="hall-info">
                        <h3 class="hall-name"><?= htmlspecialchars($hall['name']) ?></h3>
                        <p class="hall-description"><?= htmlspecialchars($hall['description'] ?? 'Нет описания') ?></p>
                    </div>
                    <div class="hall-menu">
                        <button class="hall-menu-btn" onclick="event.stopPropagation(); toggleHallMenu(<?= $hall['id'] ?>)">⋮</button>
                        <div class="hall-dropdown" id="hallMenu-<?= $hall['id'] ?>">
                            <button class="dropdown-item" onclick="editHall(<?= $hall['id'] ?>, '<?= htmlspecialchars($hall['name']) ?>', '<?= htmlspecialchars($hall['description'] ?? '') ?>')">
                                <span>✏️</span> Редактировать
                            </button>
                            <button class="dropdown-item delete" onclick="deleteHall(<?= $hall['id'] ?>, '<?= htmlspecialchars($hall['name']) ?>')">
                                <span>🗑️</span> Удалить
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="hall-stats-modern">
                    <div class="hall-stat-item">
                        <span class="hall-stat-label">Компьютеры</span>
                        <span class="hall-stat-value"><?= $hall['computers_count'] ?? 0 ?></span>
                    </div>
                    <div class="hall-stat-item">
                        <span class="hall-stat-label">Онлайн</span>
                        <span class="hall-stat-value online"><?= $hall['online_count'] ?? 0 ?></span>
                    </div>
                    <div class="hall-stat-item">
                        <span class="hall-stat-label">Средняя</span>
                        <span class="hall-stat-value"><?= $hall['avg_load'] ?? 0 ?>%</span>
                    </div>
                </div>
                
                <div class="hall-progress">
                    <div class="progress-header">
                        <span>Загрузка CPU</span>
                        <span><?= $hall['avg_cpu_load'] ?? 0 ?>%</span>
                    </div>
                    <div class="progress-bar-modern">
                        <div class="progress-fill hall" style="width: <?= $hall['avg_cpu_load'] ?? 0 ?>%"></div>
                    </div>
                    <div class="progress-header" style="margin-top: 12px;">
                        <span>Загрузка RAM</span>
                        <span><?= $hall['avg_ram_load'] ?? 0 ?>%</span>
                    </div>
                    <div class="progress-bar-modern">
                        <div class="progress-fill ram" style="width: <?= $hall['avg_ram_load'] ?? 0 ?>%; background: #4caf50;"></div>
                    </div>
                </div>
                
                <div class="hall-footer">
                    <span class="hall-date">
                        <span class="date-icon">📅</span>
                        <?= date('d.m.Y', strtotime($hall['created_at'])) ?>
                    </span>
                    <a href="/admin/computers?hall=<?= $hall['id'] ?>" class="hall-link">
                        Просмотр компьютеров →
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Модальное окно для добавления/редактирования зала -->
<div id="hallModal" class="modern-modal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">
                <span class="modal-icon" id="hallModalIcon">🏛️</span>
                <span id="hallModalTitle">Добавить зал</span>
            </div>
            <button class="modal-close" onclick="closeHallModal()">✕</button>
        </div>
        <div class="modal-body">
            <form id="hallForm" method="POST" action="/admin/halls">
                <input type="hidden" name="id" id="hallId">
                
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">🏷️</span>
                        Название зала
                    </label>
                    <input type="text" name="name" id="hallName" class="form-input" placeholder="Например: VIP комната" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">📝</span>
                        Описание
                    </label>
                    <textarea name="description" id="hallDescription" class="form-textarea" rows="4" placeholder="Опишите назначение зала..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeHallModal()">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="hallSubmitBtn">
                        <span id="hallSubmitIcon">➕</span>
                        <span id="hallSubmitText">Добавить зал</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Дополнительные стили для страницы залов */
.halls-grid-modern {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 24px;
    margin-top: 24px;
}

.hall-card-modern {
    background: white;
    border-radius: 24px;
    padding: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    border: 1px solid #e0e0e0;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.hall-card-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #2196f3, #4caf50);
    transform: translateX(-100%);
    transition: transform 0.3s ease;
}

.hall-card-modern:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}

.hall-card-modern:hover::before {
    transform: translateX(0);
}

.hall-card-header {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    position: relative;
}

.hall-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #2196f3, #1976d2);
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    box-shadow: 0 4px 12px rgba(33,150,243,0.3);
}

.hall-info {
    flex: 1;
}

.hall-name {
    font-size: 1.3rem;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 4px;
}

.hall-description {
    color: #666;
    font-size: 0.9rem;
    line-height: 1.5;
}

.hall-menu {
    position: relative;
}

.hall-menu-btn {
    width: 36px;
    height: 36px;
    border: none;
    background: #f5f5f5;
    border-radius: 10px;
    font-size: 1.2rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.hall-menu-btn:hover {
    background: #2196f3;
    color: white;
}

.hall-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    border: 1px solid #e0e0e0;
    min-width: 160px;
    display: none;
    z-index: 100;
    margin-top: 8px;
}

.hall-dropdown.show {
    display: block;
    animation: dropdownFade 0.2s ease;
}

@keyframes dropdownFade {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown-item {
    width: 100%;
    padding: 12px 16px;
    border: none;
    background: none;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
    color: #1a1a1a;
    cursor: pointer;
    transition: all 0.2s ease;
}

.dropdown-item:first-child {
    border-radius: 12px 12px 0 0;
}

.dropdown-item:last-child {
    border-radius: 0 0 12px 12px;
}

.dropdown-item:hover {
    background: #f5f5f5;
}

.dropdown-item.delete:hover {
    background: #fee2e2;
    color: #dc2626;
}

.hall-stats-modern {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 20px;
    padding: 16px;
    background: #f8f9fa;
    border-radius: 16px;
}

.hall-stat-item {
    text-align: center;
}

.hall-stat-label {
    display: block;
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 4px;
}

.hall-stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1a1a1a;
}

.hall-stat-value.online {
    color: #22c55e;
}

.hall-progress {
    margin-bottom: 20px;
}

.progress-header {
    display: flex;
    justify-content: space-between;
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 8px;
}

.progress-bar-modern {
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill.hall {
    height: 100%;
    background: linear-gradient(90deg, #2196f3, #4caf50);
    border-radius: 4px;
    transition: width 0.3s ease;
}

.progress-fill.ram {
    height: 100%;
    background: linear-gradient(90deg, #4caf50, #66bb6a);
    border-radius: 4px;
    transition: width 0.3s ease;
}

.hall-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 16px;
    border-top: 1px solid #e0e0e0;
}

.hall-date {
    display: flex;
    align-items: center;
    gap: 4px;
    color: #666;
    font-size: 0.9rem;
}

.hall-link {
    color: #2196f3;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.9rem;
    transition: all 0.2s ease;
}

.hall-link:hover {
    color: #1976d2;
    transform: translateX(4px);
}

/* Адаптивность */
@media (max-width: 768px) {
    .halls-grid-modern {
        grid-template-columns: 1fr;
    }
    
    .hall-stats-modern {
        gap: 8px;
    }
    
    .hall-stat-value {
        font-size: 1.2rem;
    }
}

/* Модальное окно */
.modern-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: white;
    border-radius: 24px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #e0e0e0;
}

.modal-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.2rem;
    font-weight: 600;
    color: #1a1a1a;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.modal-close:hover {
    background: #f5f5f5;
}

.modal-body {
    padding: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    font-weight: 500;
    color: #1a1a1a;
}

.form-input, .form-textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.2s ease;
}

.form-input:focus, .form-textarea:focus {
    outline: none;
    border-color: #2196f3;
    box-shadow: 0 0 0 3px rgba(33,150,243,0.1);
}

.form-textarea {
    resize: vertical;
    min-height: 80px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 24px;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
}

.btn-primary {
    background: #2196f3;
    color: white;
}

.btn-primary:hover {
    background: #1976d2;
}

.btn-outline {
    background: none;
    border: 1px solid #e0e0e0;
    color: #666;
}

.btn-outline:hover {
    background: #f5f5f5;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.stat-icon-wrapper {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stat-icon-wrapper.blue {
    background: #e3f2fd;
    color: #1976d2;
}

.stat-icon-wrapper.green {
    background: #e8f5e9;
    color: #2e7d32;
}

.stat-icon-wrapper.orange {
    background: #fff3e0;
    color: #ef6c00;
}

.stat-icon-wrapper.purple {
    background: #f3e5f5;
    color: #7b1fa2;
}

.stat-content {
    flex: 1;
}

.stat-label {
    font-size: 0.85rem;
    color: #666;
    display: block;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: #1a1a1a;
    line-height: 1;
}

.stat-change {
    font-size: 0.75rem;
    color: #999;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.page-title {
    font-size: 2rem;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 8px;
}

.page-description {
    color: #666;
    font-size: 1rem;
}
</style>

<script>
function openAddHallModal() {
    document.getElementById('hallModalTitle').textContent = 'Добавить зал';
    document.getElementById('hallModalIcon').textContent = '🏛️';
    document.getElementById('hallSubmitIcon').textContent = '➕';
    document.getElementById('hallSubmitText').textContent = 'Добавить зал';
    document.getElementById('hallId').value = '';
    document.getElementById('hallName').value = '';
    document.getElementById('hallDescription').value = '';
    
    document.getElementById('hallModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function editHall(id, name, description) {
    document.getElementById('hallModalTitle').textContent = 'Редактировать зал';
    document.getElementById('hallModalIcon').textContent = '✏️';
    document.getElementById('hallSubmitIcon').textContent = '💾';
    document.getElementById('hallSubmitText').textContent = 'Сохранить изменения';
    document.getElementById('hallId').value = id;
    document.getElementById('hallName').value = name;
    document.getElementById('hallDescription').value = description;
    
    document.getElementById('hallModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeHallModal() {
    document.getElementById('hallModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function deleteHall(id, name) {
    if (confirm(`Удалить зал "${name}"? Все компьютеры в этом зале также будут удалены!`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/halls';
        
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

function toggleHallMenu(hallId) {
    const menu = document.getElementById('hallMenu-' + hallId);
    const isVisible = menu.classList.contains('show');
    
    // Закрываем все меню
    document.querySelectorAll('.hall-dropdown').forEach(m => m.classList.remove('show'));
    
    // Открываем текущее если оно было закрыто
    if (!isVisible) {
        menu.classList.add('show');
    }
}

// Закрываем дропдаун при клике вне
document.addEventListener('click', function(event) {
    if (!event.target.closest('.hall-menu')) {
        document.querySelectorAll('.hall-dropdown').forEach(m => m.classList.remove('show'));
    }
});

// Закрытие модального окна по клику вне
window.onclick = function(event) {
    const modal = document.getElementById('hallModal');
    if (event.target === modal) {
        closeHallModal();
    }
}

// Автообновление данных залов каждые 30 секунд
let hallRefreshInterval;

function refreshHallsData() {
    fetch('/api/halls-stats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Обновляем статистику на карточках
                data.halls.forEach(hall => {
                    const card = document.querySelector(`.hall-card-modern[data-hall-id="${hall.id}"]`);
                    if (card) {
                        // Обновляем счетчики
                        const computersSpan = card.querySelector('.hall-stat-item:first-child .hall-stat-value');
                        const onlineSpan = card.querySelector('.hall-stat-item:nth-child(2) .hall-stat-value');
                        const avgLoadSpan = card.querySelector('.hall-stat-item:nth-child(3) .hall-stat-value');
                        
                        if (computersSpan) computersSpan.textContent = hall.computers_count;
                        if (onlineSpan) onlineSpan.textContent = hall.online_count;
                        if (avgLoadSpan) avgLoadSpan.textContent = hall.avg_load + '%';
                        
                        // Обновляем прогресс-бары
                        const cpuProgress = card.querySelector('.progress-fill.hall');
                        const ramProgress = card.querySelector('.progress-fill.ram');
                        const cpuPercent = card.querySelector('.progress-header:first-child span:last-child');
                        const ramPercent = card.querySelector('.progress-header:last-child span:last-child');
                        
                        if (cpuProgress) cpuProgress.style.width = hall.avg_cpu_load + '%';
                        if (ramProgress) ramProgress.style.width = hall.avg_ram_load + '%';
                        if (cpuPercent) cpuPercent.textContent = hall.avg_cpu_load + '%';
                        if (ramPercent) ramPercent.textContent = hall.avg_ram_load + '%';
                    }
                });
                
                // Обновляем общую статистику вверху
                const totalComputers = data.halls.reduce((sum, h) => sum + h.computers_count, 0);
                const totalOnline = data.halls.reduce((sum, h) => sum + h.online_count, 0);
                const avgTotalLoad = data.halls.reduce((sum, h) => sum + h.avg_load, 0) / data.halls.length;
                
                const statsNumbers = document.querySelectorAll('.stat-number');
                if (statsNumbers[0]) statsNumbers[0].textContent = data.halls.length;
                if (statsNumbers[1]) statsNumbers[1].textContent = totalComputers;
                if (statsNumbers[2]) statsNumbers[2].textContent = totalOnline;
                if (statsNumbers[3]) statsNumbers[3].textContent = Math.round(avgTotalLoad) + '%';
            }
        })
        .catch(error => console.error('Ошибка обновления данных залов:', error));
}

// Запускаем автообновление
function startHallsAutoRefresh() {
    if (hallRefreshInterval) clearInterval(hallRefreshInterval);
    hallRefreshInterval = setInterval(refreshHallsData, 30000); // Каждые 30 секунд
}

// Останавливаем при уходе со страницы
window.addEventListener('beforeunload', function() {
    if (hallRefreshInterval) {
        clearInterval(hallRefreshInterval);
    }
});

// Запускаем при загрузке
document.addEventListener('DOMContentLoaded', function() {
    startHallsAutoRefresh();
});
</script>