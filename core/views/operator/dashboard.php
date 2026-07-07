<div class="operator-dashboard">
    <div class="dashboard-header">
        <h1>Мониторинг компьютеров</h1>
        <div class="last-update"><?= date('H:i:s') ?></div>
    </div>

    <div class="stats-cards">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Всего ПК</span>
                <span class="stat-number"><?= $stats['total'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Онлайн</span>
                <span class="stat-number online"><?= $stats['online'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Ремонт/проблемы</span>
                <span class="stat-number away"><?= $stats['issues'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Оффлайн</span>
                <span class="stat-number offline"><?= $stats['offline'] ?? 0 ?></span>
            </div>
        </div>
    </div>

    <div class="filters-bar">
        <div class="filters-row">
            <div class="filter-group">
                <label>Поиск</label>
                <input id="operatorSearch" type="text" placeholder="Название или IP..." oninput="filterComputers()">
            </div>
            <div class="filter-group">
                <label>Статус</label>
                <select id="operatorStatusFilter" onchange="filterComputers()">
                    <option value="all">Все статусы</option>
                    <option value="online">Онлайн</option>
                    <option value="offline">Оффлайн</option>
                    <option value="rebooting">Перезагрузка</option>
                    <option value="maintenance">Сломана/ремонт</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Зал</label>
                <select id="operatorHallFilter" onchange="filterComputers()">
                    <option value="all">Все залы</option>
                    <?php foreach ($halls as $hall): ?>
                        <option value="<?= $hall['id'] ?>"><?= htmlspecialchars($hall['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="button" onclick="clearFilters()" class="btn-reset">Сброс</button>
        </div>
    </div>

    <div style="display: flex; gap: 10px; margin-bottom: 20px; justify-content: flex-end;">
        <button class="btn btn-outline" onclick="collapseAllHalls()">Свернуть все</button>
        <button class="btn btn-outline" onclick="expandAllHalls()">Развернуть все</button>
    </div>

    <?php foreach ($halls as $hall): ?>
        <div class="hall-section" data-hall-id="<?= $hall['id'] ?>">
            <div class="hall-section-header" onclick="toggleHall(<?= $hall['id'] ?>)">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <h2 style="margin: 0;"><?= htmlspecialchars($hall['name']) ?></h2>
                    <span class="hall-stats">
                        <span class="hall-computers"><?= $hall['computers_count'] ?? 0 ?> компьютеров</span>
                        <span class="hall-online"><?= $hall['online_count'] ?? 0 ?> онлайн</span>
                    </span>
                </div>
                <button class="toggle-icon">▼</button>
            </div>
            
            <div class="hall-content">
                <?php if (empty($computersByHall[$hall['name']])): ?>
                    <div class="empty-hall">В этом зале нет компьютеров</div>
                <?php else: ?>
                    <div class="computers-grid">
                        <?php foreach ($computersByHall[$hall['name']] as $computer): ?>
                            <?php
                            $role = 'operator';
                            include __DIR__ . '/../components/computer_card.php';
                            ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div id="noResults" class="empty-state" style="display:none;">
        По текущим фильтрам компьютеры не найдены.
    </div>
</div>

<script>
function toggleHall(hallId) {
    const section = document.querySelector(`.hall-section[data-hall-id="${hallId}"]`);
    if (section) {
        section.classList.toggle('collapsed');
        let states = JSON.parse(localStorage.getItem('operatorHallStates') || '{}');
        states[hallId] = section.classList.contains('collapsed');
        localStorage.setItem('operatorHallStates', JSON.stringify(states));
    }
}

function saveHallState(hallId, isCollapsed) {
    let states = JSON.parse(localStorage.getItem('operatorHallStates') || '{}');
    states[hallId] = isCollapsed;
    localStorage.setItem('operatorHallStates', JSON.stringify(states));
}

function loadHallStates() {
    const states = JSON.parse(localStorage.getItem('operatorHallStates') || '{}');
    document.querySelectorAll('.hall-section').forEach(section => {
        const hallId = section.dataset.hallId;
        if (states[hallId]) {
            section.classList.add('collapsed');
        }
    });
}

function collapseAllHalls() {
    document.querySelectorAll('.hall-section').forEach(section => {
        section.classList.add('collapsed');
        saveHallState(section.dataset.hallId, true);
    });
}

function expandAllHalls() {
    document.querySelectorAll('.hall-section').forEach(section => {
        section.classList.remove('collapsed');
        saveHallState(section.dataset.hallId, false);
    });
}

function filterComputers() {
    const search = (document.getElementById('operatorSearch')?.value || '').toLowerCase().trim();
    const status = document.getElementById('operatorStatusFilter')?.value || 'all';
    const hall = document.getElementById('operatorHallFilter')?.value || 'all';

    let totalVisible = 0;
    document.querySelectorAll('.hall-section').forEach(section => {
        const hallId = section.dataset.hallId;
        const cards = section.querySelectorAll('.computers-grid .computer-product-card');
        let visibleInHall = 0;

        cards.forEach(card => {
            const name = card.dataset.computerName || '';
            const ip = card.dataset.computerIp || '';
            const realStatus = card.dataset.computerStatus || '';
            const manualStatus = card.dataset.computerManualStatus || '';
            const cardHall = card.dataset.computerHall || '';

            const matchesSearch = !search || name.includes(search) || ip.includes(search);
            const matchesStatus = status === 'all' || realStatus === status || manualStatus === status;
            const matchesHall = hall === 'all' || hallId === hall || cardHall === hall;
            const visible = matchesSearch && matchesStatus && matchesHall;

            card.style.display = visible ? '' : 'none';
            if (visible) visibleInHall++;
        });

        section.style.display = visibleInHall > 0 ? '' : 'none';
        totalVisible += visibleInHall;
    });

    const noResults = document.getElementById('noResults');
    if (noResults) noResults.style.display = totalVisible === 0 ? 'block' : 'none';
}

function clearFilters() {
    document.getElementById('operatorSearch').value = '';
    document.getElementById('operatorStatusFilter').value = 'all';
    document.getElementById('operatorHallFilter').value = 'all';
    filterComputers();
}

document.addEventListener('DOMContentLoaded', () => {
    loadHallStates();
    filterComputers();
});

let autoRefresh = setInterval(() => { location.reload(); }, 30000);
window.addEventListener('beforeunload', () => { clearInterval(autoRefresh); });
</script>