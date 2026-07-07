<div class="computers-page">
    <!-- Заголовок с действиями -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Мониторинг компьютеров</h1>
            <p class="page-description">Отслеживайте состояние всех компьютеров в реальном времени</p>
        </div>
        <button class="btn btn-primary" onclick="openAddComputerModal()">
            <i class="fa-solid fa-plus"></i> Добавить компьютер
        </button>
    </div>

    <!-- Статистика -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Всего компьютеров</span>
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
                <span class="stat-label">Оффлайн</span>
                <span class="stat-number" style="color: var(--danger);"><?= $stats['offline'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Не на связи</span>
                <span class="stat-number" style="color: var(--warning);"><?= $stats['away'] ?? 0 ?></span>
            </div>
        </div>
    </div>

    <!-- Фильтры -->
    <div class="filters-bar">
        <div class="filters-row">
            <div class="filter-group">
                <label>Поиск</label>
                <input type="text" id="searchInput" placeholder="Название или IP..." oninput="filterComputers()">
            </div>
            <div class="filter-group">
                <label>Статус</label>
                <select id="statusFilter" onchange="filterComputers()">
                    <option value="all">Все статусы</option>
                    <option value="online">Онлайн</option>
                    <option value="offline">Оффлайн</option>
                    <option value="away">Не на связи</option>
                    <option value="rebooting">Перезагрузка</option>
                    <option value="maintenance">Сломана/ремонт</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Зал</label>
                <select id="hallFilter" onchange="filterComputers()">
                    <option value="all">Все залы</option>
                    <?php if (isset($halls) && is_array($halls)): ?>
                        <?php foreach ($halls as $hall): ?>
                            <option value="<?= $hall['id'] ?>"><?= htmlspecialchars($hall['name']) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <button type="button" class="btn btn-outline btn-reset" onclick="clearFilters()">Сбросить</button>
        </div>
    </div>

    <!-- Кнопки управления залами -->
    <div style="display: flex; gap: 10px; margin-bottom: 20px; justify-content: flex-end;">
        <button class="btn btn-outline" onclick="collapseAllHalls()">Свернуть все</button>
        <button class="btn btn-outline" onclick="expandAllHalls()">Развернуть все</button>
    </div>

    <!-- Залы с возможностью сворачивания -->
    <?php if (isset($halls) && is_array($halls)): ?>
        <?php foreach ($halls as $hall): ?>
            <div class="hall-section" data-hall-id="<?= $hall['id'] ?>">
                <div class="hall-section-header" onclick="toggleHall(<?= $hall['id'] ?>)">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <h2 style="margin: 0;"><?= htmlspecialchars($hall['name']) ?></h2>
                        <span class="hall-stats">
                            <span class="hall-computers"><?= $computersByHall[$hall['name']] ? count($computersByHall[$hall['name']]) : 0 ?> компьютеров</span>
                            <span class="hall-online"><?= $hall['online_count'] ?? 0 ?> онлайн</span>
                        </span>
                    </div>
                    <button class="toggle-icon">▼</button>
                </div>
                
                <div class="hall-content">
                    <?php if (empty($computersByHall[$hall['name']])): ?>
                        <div class="empty-hall" style="text-align: center; padding: 40px; color: #999;">
                            В этом зале нет компьютеров
                        </div>
                    <?php else: ?>
                        <div class="computers-grid">
                            <?php foreach ($computersByHall[$hall['name']] as $computer): ?>
                                <?php
                                $role = 'admin';
                                $allHalls = $halls;
                                include __DIR__ . '/../components/computer_card.php';
                                ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div id="noResults" class="empty-state" style="display:none;">
        По текущим фильтрам компьютеры не найдены.
    </div>

    <!-- Модальное окно для просмотра деталей -->
    <div id="computerDetailsModal" class="modern-modal">
        <div class="modal-content" style="max-width: 900px;">
            <div class="modal-header">
                <div class="modal-title"><i class="fa-solid fa-circle-info"></i> Информация о компьютере</div>
                <button class="modal-close" onclick="closeDetailsModal()">✕</button>
            </div>
            <div class="modal-body" id="computerDetailsContent">
                <div class="empty-state">Загрузка...</div>
            </div>
        </div>
    </div>

    <!-- Модальное окно для добавления компьютера -->
    <div id="addComputerModal" class="modern-modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <div class="modal-title"><i class="fa-solid fa-desktop"></i> Добавить компьютер</div>
                <button class="modal-close" onclick="closeAddComputerModal()">✕</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="/admin/computers" id="computerForm">
                    <input type="hidden" name="id" id="computerId" value="">
                    <div class="form-group">
                        <label class="form-label">Название компьютера</label>
                        <input type="text" name="name" required class="form-input" placeholder="Введите название">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Зал</label>
                        <select name="hall_id" required class="form-select">
                            <option value="">Выберите зал</option>
                            <?php if (isset($halls) && is_array($halls)): ?>
                                <?php foreach ($halls as $hall): ?>
                                    <option value="<?= $hall['id'] ?>"><?= htmlspecialchars($hall['name']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">IP адрес (можно оставить пустым)</label>
                        <input type="text" name="ip_address" class="form-input" placeholder="Например: 192.168.1.100">
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-outline" onclick="closeAddComputerModal()">Отмена</button>
                        <button type="submit" class="btn btn-primary">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let currentChart = null;

function toggleHall(hallId) {
    const section = document.querySelector(`.hall-section[data-hall-id="${hallId}"]`);
    if (section) {
        section.classList.toggle('collapsed');
        saveHallState(hallId, section.classList.contains('collapsed'));
    }
}

function saveHallState(hallId, isCollapsed) {
    let states = JSON.parse(localStorage.getItem('adminHallStates') || '{}');
    states[hallId] = isCollapsed;
    localStorage.setItem('adminHallStates', JSON.stringify(states));
}

function loadHallStates() {
    const states = JSON.parse(localStorage.getItem('adminHallStates') || '{}');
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

function getApiCandidates(path) {
    const clean = String(path || '').replace(/^\/+/, '');
    const candidates = [];
    const origin = window.location.origin || '';

    if (typeof window.buildApiUrl === 'function') {
        candidates.push(window.buildApiUrl(clean));
    }

    const appBase = window.APP_BASE || '';
    candidates.push(appBase + '/index.php?url=api/' + clean);
    candidates.push('/index.php?url=api/' + clean);
    candidates.push('/api/' + clean);
    if (origin) {
        candidates.push(origin + '/index.php?url=api/' + clean);
        candidates.push(origin + '/monitor/index.php?url=api/' + clean);
    }
    candidates.push('http://monitor/index.php?url=api/' + clean);
    candidates.push('http://localhost/monitor/index.php?url=api/' + clean);

    return [...new Set(candidates)];
}

async function fetchApiJson(path) {
    const candidates = getApiCandidates(path);
    let lastError = null;

    for (const url of candidates) {
        try {
            const response = await fetch(url, { cache: 'no-store' });
            const text = await response.text();
            let data = null;
            try {
                data = JSON.parse(text);
            } catch (e) {
                data = null;
            }

            if (response.ok && data) {
                return data;
            }

            if (!response.ok) {
                lastError = new Error(`HTTP ${response.status}`);
                continue;
            }
        } catch (error) {
            lastError = error;
        }
    }

    const err = lastError || new Error('API request failed');
    err._apiCandidates = candidates;
    throw err;
}

function filterComputers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;
    const hallFilter = document.getElementById('hallFilter').value;
    
    let totalVisible = 0;
    
    document.querySelectorAll('.hall-section').forEach(section => {
        const cards = section.querySelectorAll('.computers-grid .computer-product-card');
        let visibleInHall = 0;
        
        cards.forEach(card => {
            const name = card.dataset.computerName || '';
            const ip = card.dataset.computerIp || '';
            const status = card.dataset.computerStatus || '';
            const cardHall = card.dataset.computerHall || '';
            
            const matchesSearch = !searchTerm || name.includes(searchTerm) || ip.includes(searchTerm);
            const matchesStatus = statusFilter === 'all' || status === statusFilter;
            const matchesHall = hallFilter === 'all' || cardHall === hallFilter;
            
            const isVisible = matchesSearch && matchesStatus && matchesHall;
            card.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleInHall++;
        });
        
        section.style.display = visibleInHall > 0 ? '' : 'none';
        totalVisible += visibleInHall;
    });
    
    const noResults = document.getElementById('noResults');
    if (noResults) {
        noResults.style.display = totalVisible === 0 ? 'block' : 'none';
    }
}

function clearFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = 'all';
    document.getElementById('hallFilter').value = 'all';
    filterComputers();
}

function openAddComputerModal() {
    const form = document.getElementById('computerForm');
    if (form) form.reset();
    const idInput = document.getElementById('computerId');
    if (idInput) idInput.value = '';
    document.getElementById('addComputerModal').style.display = 'block';
}

function closeAddComputerModal() {
    const idInput = document.getElementById('computerId');
    if (idInput) idInput.value = '';
    document.getElementById('addComputerModal').style.display = 'none';
}

async function showComputerDetails(computerId) {
    const modal = document.getElementById('computerDetailsModal');
    const content = document.getElementById('computerDetailsContent');
    
    modal.style.display = 'block';
    content.innerHTML = '<div style="text-align: center; padding: 50px;">Загрузка...</div>';
    
    try {
        const data = await fetchApiJson('computer/' + computerId);
        
        if (data.success) {
            displayComputerDetails(data.computer, data.latest, data.hall);
        } else {
            content.innerHTML = '<div style="text-align: center; padding: 50px; color: red;">' + (data.error || 'Ошибка загрузки') + '</div>';
        }
    } catch (error) {
        console.error('Ошибка:', error);
        content.innerHTML = '<div style="text-align: center; padding: 30px; color: red;">Ошибка соединения</div>';
    }
}

function displayComputerDetails(computer, latest, hall) {
    const content = document.getElementById('computerDetailsContent');
    
    if (currentChart) {
        currentChart.destroy();
        currentChart = null;
    }
    
    const lastPingMs = computer.last_seen ? new Date(String(computer.last_seen).replace(' ', 'T')).getTime() : NaN;
    const isOnline = Number.isFinite(lastPingMs) && Date.now() - lastPingMs >= 0 && Date.now() - lastPingMs < 60000;
    const status = isOnline ? 'online' : 'offline';
    
    let statusColor, statusBg, statusText;
    if (status === 'maintenance') {
        statusColor = '#7b2ffc';
        statusBg = 'rgba(123, 47, 252, 0.1)';
        statusText = 'Сломана/ремонт';
    } else if (status === 'rebooting') {
        statusColor = '#ffb700';
        statusBg = 'rgba(255, 183, 0, 0.1)';
        statusText = 'Перезагрузка';
    } else if (status === 'online') {
        statusColor = '#00ff88';
        statusBg = 'rgba(0, 255, 136, 0.1)';
        statusText = 'Онлайн';
    } else if (status === 'away') {
        statusColor = '#ffb700';
        statusBg = 'rgba(255, 183, 0, 0.1)';
        statusText = 'Не на связи';
    } else if (status === 'offline') {
        statusColor = '#ff0040';
        statusBg = 'rgba(255, 0, 64, 0.1)';
        statusText = 'Оффлайн';
    } else {
        statusColor = '#b0b8c8';
        statusBg = 'rgba(255, 255, 255, 0.05)';
        statusText = 'Неизвестно';
    }
    
    latest = latest || {};
    
    const toNumber = (value, fallback = 0) => {
        const n = Number(value);
        return Number.isFinite(n) ? n : fallback;
    };

    const cpuModel = latest.cpu_model || 'Не определяется';
    const cpuCores = latest.cpu_cores || '?';
    const cpuLoadNum = toNumber(latest.cpu_load, 0);
    const cpuPercent = cpuLoadNum.toFixed(1);
    const cpuTempNum = Number(latest.cpu_temp);
    const cpuTemp = Number.isFinite(cpuTempNum) && cpuTempNum > 0 ? cpuTempNum.toFixed(1) + '°C' : '—';
    
    const ramTotalNum = toNumber(latest.ram_total, 0);
    const ramUsedNum = toNumber(latest.ram_used, 0);
    const ramTotal = ramTotalNum.toFixed(2);
    const ramUsed = ramUsedNum.toFixed(2);
    
    let ramPercentNum = toNumber(latest.ram_percent, 0);
    if (!ramPercentNum && ramUsedNum > 0 && ramTotalNum > 0) {
        ramPercentNum = (ramUsedNum / ramTotalNum * 100);
    }
    const ramPercent = ramPercentNum.toFixed(1);
    
    const ramType = latest.ram_type || 'Не определяется';
    const ramSpeed = latest.ram_speed ? latest.ram_speed + ' MHz' : '—';
    
    const diskTotalNum = toNumber(latest.disk_total, 0);
    const diskUsedNum = toNumber(latest.disk_used, 0);
    const diskTotal = diskTotalNum.toFixed(2);
    const diskUsed = diskUsedNum.toFixed(2);
    
    let diskPercentNum = toNumber(latest.disk_percent, 0);
    if (!diskPercentNum && diskUsedNum > 0 && diskTotalNum > 0) {
        diskPercentNum = (diskUsedNum / diskTotalNum * 100);
    }
    const diskPercent = diskPercentNum.toFixed(1);
    
    const diskType = latest.disk_type || 'Не определяется';
    
    const gpuName = latest.gpu_name || 'Не определяется';
    const gpuLoad = toNumber(latest.gpu_load, 0).toFixed(1);
    const gpuTempNum = Number(latest.gpu_temp);
    const gpuTemp = Number.isFinite(gpuTempNum) && gpuTempNum > 0 ? gpuTempNum.toFixed(1) + '°C' : '—';
    
    const motherboard = latest.motherboard || 'Не определяется';
    const os = latest.os || 'Не определяется';
    const processes = latest.processes || '0';
    const uptime = latest.uptime ? formatUptime(latest.uptime) : '—';
    
    content.innerHTML = `
        <div class="computer-details-modal">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid var(--border);">
                <div style="font-size: 2rem; font-weight: 700; color: var(--text);">${computer.name}</div>
                <span style="padding: 8px 16px; border-radius: 30px; font-weight: 600; background: ${statusBg}; color: ${statusColor}; border: 1px solid ${statusColor}40;">
                    ${statusText}
                </span>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted);">IP адрес</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: var(--text);">${computer.ip_address || '—'}</div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted);">Зал</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: var(--text);">${hall?.name || '—'}</div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted);">Последнее обновление</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: var(--text);">${computer.last_seen ? new Date(computer.last_seen).toLocaleString() : '—'}</div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted);">Операционная система</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: var(--text);">${os}</div>
                </div>
            </div>
            
            <div style="margin-bottom: 25px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; color: var(--text);"><i class="fa-solid fa-microchip" style="color: var(--primary);"></i> Процессор</h3>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Модель</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${cpuModel}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Ядра</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${cpuCores}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Загрузка</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: var(--primary);">${cpuPercent}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Температура</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${cpuTemp}</div>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 25px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; color: var(--text);"><i class="fa-solid fa-memory" style="color: var(--success);"></i> Оперативная память</h3>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Использовано</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${ramUsed} / ${ramTotal} GB</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Загрузка</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: var(--success);">${ramPercent}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Тип</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${ramType}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Частота</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${ramSpeed}</div>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 25px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; color: var(--text);"><i class="fa-solid fa-hard-drive" style="color: var(--warning);"></i> Диск</h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Использовано</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${diskUsed} / ${diskTotal} GB</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Загрузка</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: var(--warning);">${diskPercent}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Тип</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${diskType}</div>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 25px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; color: var(--text);"><i class="fa-solid fa-gamepad" style="color: var(--secondary);"></i> Видеокарта</h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Модель</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${gpuName}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Загрузка</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${gpuLoad}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Температура</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${gpuTemp}</div>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 25px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; color: var(--text);"><i class="fa-solid fa-gear" style="color: var(--primary);"></i> Система</h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Материнская плата</div>
                        <div style="font-weight: 600; font-size: 1rem; color: var(--text);">${motherboard}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Процессы</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: var(--primary);">${processes}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--muted);">Время работы</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: var(--warning);">${uptime}</div>
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 30px; padding: 20px; background: var(--surface-2); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <div style="margin-bottom: 20px;">
                    <span style="font-size: 1.1rem; color: var(--text);"><i class="fa-solid fa-chart-line" style="color: var(--primary);"></i> История загрузки CPU/RAM</span>
                </div>
                <div style="height: 300px; position: relative;">
                    <canvas id="historyChart"></canvas>
                </div>
            </div>
        </div>
    `;
    
    loadComputerHistory(computer.id);
}

function formatUptime(seconds) {
    if (!seconds || seconds === 0) return '—';
    
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    
    let result = '';
    if (days > 0) result += days + 'д ';
    if (hours > 0 || days > 0) result += hours + 'ч ';
    result += minutes + 'м';
    
    return result;
}

async function loadComputerHistory(computerId) {
    try {
        const data = await fetchApiJson('history/' + computerId);
        
        if (data.success && data.history && data.history.length > 0) {
            const history = data.history.slice(-30);
            createHistoryChart(history);
        } else {
            const canvas = document.getElementById('historyChart');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.font = '14px Arial';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('Нет данных', canvas.width / 2, canvas.height / 2);
            }
        }
    } catch (error) {
        console.error('Ошибка загрузки истории:', error);
    }
}

function createHistoryChart(history) {
    const canvas = document.getElementById('historyChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    
    if (currentChart) {
        currentChart.destroy();
        currentChart = null;
    }
    
    if (!history || history.length === 0) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.font = '14px Arial';
        ctx.fillStyle = '#999';
        ctx.textAlign = 'center';
        ctx.fillText('Нет данных для отображения', canvas.width / 2, canvas.height / 2);
        return;
    }
    
    const validHistory = history.filter(item => 
        item.cpu_load !== null && 
        item.cpu_load !== undefined && 
        (item.ram_percent !== null || (item.ram_used && item.ram_total))
    );
    
    if (validHistory.length === 0) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.font = '14px Arial';
        ctx.fillStyle = '#999';
        ctx.textAlign = 'center';
        ctx.fillText('Нет валидных данных', canvas.width / 2, canvas.height / 2);
        return;
    }
    
    const limitedHistory = validHistory.slice(-30);
    
    const labels = limitedHistory.map(item => {
        const date = new Date(item.created_at);
        return date.toLocaleTimeString('ru-RU', { 
            hour: '2-digit', 
            minute: '2-digit'
        });
    });
    
    const cpuData = limitedHistory.map(item => {
        let val = parseFloat(item.cpu_load);
        return isNaN(val) ? 0 : val;
    });
    
    const ramData = limitedHistory.map(item => {
        let val = parseFloat(item.ram_percent);
        if (isNaN(val) || val === 0) {
            if (item.ram_used && item.ram_total && item.ram_total > 0) {
                val = (parseFloat(item.ram_used) / parseFloat(item.ram_total)) * 100;
            }
        }
        return isNaN(val) ? 0 : Math.round(val * 10) / 10;
    });
    
    try {
        currentChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'CPU %',
                        data: cpuData,
                        borderColor: '#00d4ff',
                        backgroundColor: 'rgba(0, 212, 255, 0.08)',
                        borderWidth: 2,
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#00d4ff',
                        tension: 0.3,
                        fill: true,
                        order: 1
                    },
                    {
                        label: 'RAM %',
                        data: ramData,
                        borderColor: '#00ff88',
                        backgroundColor: 'rgba(0, 255, 136, 0.08)',
                        borderWidth: 2,
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#00ff88',
                        tension: 0.3,
                        fill: true,
                        order: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: { size: 11 },
                            color: '#b0b8c8'
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(10, 14, 26, 0.9)',
                        borderColor: 'rgba(0, 212, 255, 0.3)',
                        borderWidth: 1,
                        titleColor: '#00d4ff',
                        bodyColor: '#ffffff',
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.raw.toFixed(1) + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        title: {
                            display: true,
                            text: 'Загрузка %',
                            font: { size: 11 },
                            color: '#b0b8c8'
                        },
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            },
                            color: '#b0b8c8'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: 'Время →',
                            font: { size: 11 },
                            color: '#b0b8c8'
                        },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 45,
                            autoSkip: true,
                            maxTicksLimit: 8,
                            color: '#b0b8c8'
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Ошибка создания графика:', error);
    }
}

function closeDetailsModal() {
    document.getElementById('computerDetailsModal').style.display = 'none';
    if (currentChart) {
        currentChart.destroy();
        currentChart = null;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    loadHallStates();
    filterComputers();
    
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const id = this.dataset.id;
            const name = this.dataset.name;
            if (confirm(`Удалить компьютер "${name}"?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/admin/deleteComputer/' + id;
                form.style.display = 'none';
                document.body.appendChild(form);
                form.submit();
            }
        });
    });
});

let autoRefreshInterval = setInterval(async () => {
    try {
        const response = await fetch('/admin/computers/refresh-status');
        const data = await response.json();
    } catch (error) {
        console.error('Ошибка обновления статусов:', error);
    }
}, 30000);

window.addEventListener('beforeunload', function() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
});
</script>
