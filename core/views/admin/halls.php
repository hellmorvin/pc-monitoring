<?php
// В начале файла уже нет запросов к БД, все данные уже в $halls
?>

<div class="halls-page">
    <!-- Заголовок с действиями -->
    <div class="page-header">
        <div>
            <h1>Управление залами</h1>
            <p class="page-description">Организуйте компьютеры по залам и зонам</p>
        </div>
        <button class="btn btn-primary" onclick="openAddHallModal()">Новый зал</button>
    </div>

    <!-- Статистика залов -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-label">Всего залов</span>
                <span class="stat-number" id="statTotalHalls"><?= count($halls) ?></span>
                <span class="stat-change">Активных зон</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-label">Всего компьютеров</span>
                <span class="stat-number" id="statTotalComputers">
                    <?= array_sum(array_column($halls, 'computers_count')) ?>
                </span>
                <span class="stat-change">Во всех залах</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-label">Онлайн</span>
                <span class="stat-number online" id="statTotalOnline">
                    <?= array_sum(array_column($halls, 'online_count')) ?>
                </span>
                <span class="stat-change">Компьютеров в сети</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-label">Средняя загрузка</span>
                <span class="stat-number" id="statAvgLoad">
                    <?php
                    $totalLoad = array_sum(array_column($halls, 'avg_load'));
                    $hallsCount = count($halls);
                    echo $hallsCount > 0 ? round($totalLoad / $hallsCount) : 0;
                    ?>%
                </span>
                <span class="stat-change">По всем залам</span>
            </div>
        </div>
    </div>

    <!-- Карточки залов -->
    <div class="halls-grid" id="hallsGrid">
        <?php foreach ($halls as $hall): ?>
            <?php 
            $hallNameJs = str_replace("'", "\'", htmlspecialchars($hall['name']));
            $hallDescJs = str_replace("'", "\'", htmlspecialchars($hall['description'] ?? ''));
            ?>
            <div class="hall-card" data-hall-id="<?= $hall['id'] ?>">
                <div class="hall-card-header">
                    <div class="hall-info">
                        <h3 class="hall-name"><?= htmlspecialchars($hall['name']) ?></h3>
                        <p class="hall-description"><?= htmlspecialchars($hall['description'] ?? 'Нет описания') ?></p>
                    </div>
                    <div class="hall-menu">
                        <button class="hall-menu-btn" onclick="event.stopPropagation(); toggleHallMenu(<?= $hall['id'] ?>)">⋮</button>
                        <div class="hall-dropdown" id="hallMenu-<?= $hall['id'] ?>">
                            <button class="dropdown-item" onclick="editHall(<?= $hall['id'] ?>, '<?= $hallNameJs ?>', '<?= $hallDescJs ?>')">Редактировать</button>
                            <button class="dropdown-item delete" onclick="deleteHall(<?= $hall['id'] ?>, '<?= $hallNameJs ?>')">Удалить</button>
                        </div>
                    </div>
                </div>
                
                <div class="hall-stats">
                    <div class="hall-stat-item">
                        <span class="hall-stat-label">Компьютеры</span>
                        <span class="hall-stat-value computers-count"><?= $hall['computers_count'] ?? 0 ?></span>
                    </div>
                    <div class="hall-stat-item">
                        <span class="hall-stat-label">Онлайн</span>
                        <span class="hall-stat-value online online-count"><?= $hall['online_count'] ?? 0 ?></span>
                    </div>
                    <div class="hall-stat-item">
                        <span class="hall-stat-label">Средняя</span>
                        <span class="hall-stat-value avg-load"><?= $hall['avg_load'] ?? 0 ?>%</span>
                    </div>
                </div>
                
                <div class="hall-progress">
                    <div class="progress-header">
                        <span>Загрузка CPU</span>
                        <span class="cpu-percent"><?= $hall['avg_cpu_load'] ?? 0 ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill cpu-progress" style="width: <?= $hall['avg_cpu_load'] ?? 0 ?>%"></div>
                    </div>
                    <div class="progress-header" style="margin-top: 10px;">
                        <span>Загрузка RAM</span>
                        <span class="ram-percent"><?= $hall['avg_ram_load'] ?? 0 ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill ram-progress" style="width: <?= $hall['avg_ram_load'] ?? 0 ?>%"></div>
                    </div>
                </div>
                
                <div class="hall-footer">
                    <span class="hall-date">📅 <?= date('d.m.Y', strtotime($hall['created_at'])) ?></span>
                    <a href="/admin/computers?hall=<?= $hall['id'] ?>" class="hall-link">Просмотр компьютеров →</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Модальное окно -->
<div id="hallModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span id="hallModalTitle">➕ Добавить зал</span>
            <button class="modal-close" onclick="closeHallModal()">✕</button>
        </div>
        <div class="modal-body">
            <form id="hallForm" method="POST" action="/admin/halls">
                <input type="hidden" name="id" id="hallId">
                
                <div class="form-group">
                    <label class="form-label">Название зала</label>
                    <input type="text" name="name" id="hallName" class="form-input" placeholder="Например: VIP комната" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Описание</label>
                    <textarea name="description" id="hallDescription" class="form-textarea" rows="4" placeholder="Опишите назначение зала..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn" onclick="closeHallModal()">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="hallSubmitBtn">Добавить зал</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Стили страницы вынесены в /public/css/white-minimal.css */
</style>

<script>
function openAddHallModal() {
    document.getElementById('hallModalTitle').innerHTML = '➕ Добавить зал';
    document.getElementById('hallSubmitBtn').innerHTML = 'Добавить зал';
    document.getElementById('hallId').value = '';
    document.getElementById('hallName').value = '';
    document.getElementById('hallDescription').value = '';
    
    document.getElementById('hallModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function editHall(id, name, description) {
    document.getElementById('hallModalTitle').innerHTML = '✏️ Редактировать зал';
    document.getElementById('hallSubmitBtn').innerHTML = 'Сохранить';
    document.getElementById('hallId').value = id;
    document.getElementById('hallName').value = name;
    document.getElementById('hallDescription').value = description;
    
    document.getElementById('hallModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeHallModal() {
    document.getElementById('hallModal').classList.remove('show');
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
    
    document.querySelectorAll('.hall-dropdown').forEach(m => m.classList.remove('show'));
    
    if (!isVisible) {
        menu.classList.add('show');
    }
}

document.addEventListener('click', function(event) {
    if (!event.target.closest('.hall-menu')) {
        document.querySelectorAll('.hall-dropdown').forEach(m => m.classList.remove('show'));
    }
});

window.onclick = function(event) {
    const modal = document.getElementById('hallModal');
    if (event.target === modal) {
        closeHallModal();
    }
}

let hallRefreshInterval;

function refreshHallsData() {
    fetch('/api/halls-stats')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.halls) {
                data.halls.forEach(hall => {
                    const card = document.querySelector(`.hall-card[data-hall-id="${hall.id}"]`);
                    if (card) {
                        const computersSpan = card.querySelector('.computers-count');
                        const onlineSpan = card.querySelector('.online-count');
                        const avgLoadSpan = card.querySelector('.avg-load');
                        
                        if (computersSpan) computersSpan.textContent = hall.computers_count || 0;
                        if (onlineSpan) onlineSpan.textContent = hall.online_count || 0;
                        if (avgLoadSpan) avgLoadSpan.textContent = (hall.avg_load || 0) + '%';
                        
                        const cpuProgress = card.querySelector('.cpu-progress');
                        const ramProgress = card.querySelector('.ram-progress');
                        const cpuPercent = card.querySelector('.cpu-percent');
                        const ramPercent = card.querySelector('.ram-percent');
                        
                        if (cpuProgress) cpuProgress.style.width = (hall.avg_cpu_load || 0) + '%';
                        if (ramProgress) ramProgress.style.width = (hall.avg_ram_load || 0) + '%';
                        if (cpuPercent) cpuPercent.textContent = (hall.avg_cpu_load || 0) + '%';
                        if (ramPercent) ramPercent.textContent = (hall.avg_ram_load || 0) + '%';
                    }
                });
                
                const totalComputers = data.halls.reduce((sum, h) => sum + (h.computers_count || 0), 0);
                const totalOnline = data.halls.reduce((sum, h) => sum + (h.online_count || 0), 0);
                const avgTotalLoad = data.halls.length > 0 
                    ? data.halls.reduce((sum, h) => sum + (h.avg_load || 0), 0) / data.halls.length 
                    : 0;
                
                const totalHallsEl = document.getElementById('statTotalHalls');
                const totalComputersEl = document.getElementById('statTotalComputers');
                const totalOnlineEl = document.getElementById('statTotalOnline');
                const avgLoadEl = document.getElementById('statAvgLoad');
                
                if (totalHallsEl) totalHallsEl.textContent = data.halls.length;
                if (totalComputersEl) totalComputersEl.textContent = totalComputers;
                if (totalOnlineEl) totalOnlineEl.textContent = totalOnline;
                if (avgLoadEl) avgLoadEl.textContent = Math.round(avgTotalLoad) + '%';
            }
        })
        .catch(error => console.error('Ошибка:', error));
}

function startHallsAutoRefresh() {
    if (hallRefreshInterval) clearInterval(hallRefreshInterval);
    hallRefreshInterval = setInterval(refreshHallsData, 30000);
}

window.addEventListener('beforeunload', function() {
    if (hallRefreshInterval) clearInterval(hallRefreshInterval);
});

document.addEventListener('DOMContentLoaded', function() {
    startHallsAutoRefresh();
});
</script>