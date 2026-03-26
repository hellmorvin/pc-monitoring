

<div class="computers-page">
    <!-- Заголовок с действиями -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 style="font-size: 2.5rem; font-weight: 700; color: #1a1a1a; margin-bottom: 8px;">Мониторинг компьютеров</h1>
            <p style="color: #666; font-size: 1.1rem;">Отслеживайте состояние всех компьютеров в реальном времени</p>
        </div>
        <button class="btn btn-primary" onclick="openAddComputerModal()" style="padding: 12px 24px; background: #2196f3; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 1rem;">
            <span>➕</span> Добавить компьютер
        </button>
    </div>

    <!-- Статистика -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
        <div style="background: white; border-radius: 16px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
            <div style="width: 50px; height: 50px; background: #e3f2fd; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #1976d2;">🖥️</div>
            <div>
                <div style="font-size: 0.85rem; color: #666;">Всего компьютеров</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: #1a1a1a;"><?= count($computers) ?? 0 ?></div>
            </div>
        </div>
        
        <div style="background: white; border-radius: 16px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
            <div style="width: 50px; height: 50px; background: #e8f5e9; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #2e7d32;">✅</div>
            <div>
                <div style="font-size: 0.85rem; color: #666;">Онлайн</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: #2e7d32;"><?= $stats['online'] ?? 0 ?></div>
                <div style="font-size: 0.75rem; color: #999;">сейчас в сети</div>
            </div>
        </div>
        
        <div style="background: white; border-radius: 16px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
            <div style="width: 50px; height: 50px; background: #ffebee; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #c62828;">❌</div>
            <div>
                <div style="font-size: 0.85rem; color: #666;">Оффлайн</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: #c62828;"><?= $stats['offline'] ?? 0 ?></div>
                <div style="font-size: 0.75rem; color: #999;">требуют внимания</div>
            </div>
        </div>
        
        <div style="background: white; border-radius: 16px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
            <div style="width: 50px; height: 50px; background: #fff3e0; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #ef6c00;">⚠️</div>
            <div>
                <div style="font-size: 0.85rem; color: #666;">Проблемные</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: #ef6c00;"><?= $stats['issues'] ?? 0 ?></div>
                <div style="font-size: 0.75rem; color: #999;">нужна проверка</div>
            </div>
        </div>
    </div>

    <!-- Фильтры -->
    <div style="background: white; border-radius: 16px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="font-size: 1.1rem; font-weight: 600; color: #1a1a1a;">🔍 Фильтры и поиск</h3>
            <button onclick="clearFilters()" style="padding: 8px 16px; background: none; border: 1px solid #e0e0e0; border-radius: 8px; cursor: pointer;">🔄 Сбросить</button>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
            <div>
                <label style="font-size: 0.85rem; color: #666; display: block; margin-bottom: 5px;">Поиск</label>
                <input type="text" id="searchInput" placeholder="Название или IP..." oninput="filterComputers()" style="width: 100%; padding: 10px 12px; border: 1px solid #e0e0e0; border-radius: 8px;">
            </div>
            
            <div>
                <label style="font-size: 0.85rem; color: #666; display: block; margin-bottom: 5px;">Статус</label>
                <select id="statusFilter" onchange="filterComputers()" style="width: 100%; padding: 10px 12px; border: 1px solid #e0e0e0; border-radius: 8px;">
                    <option value="all">Все статусы</option>
                    <option value="online">Онлайн</option>
                    <option value="offline">Оффлайн</option>
                    <option value="away">Отсутствует</option>
                </select>
            </div>
            
            <div>
                <label style="font-size: 0.85rem; color: #666; display: block; margin-bottom: 5px;">Зал</label>
                <select id="hallFilter" onchange="filterComputers()" style="width: 100%; padding: 10px 12px; border: 1px solid #e0e0e0; border-radius: 8px;">
                    <option value="all">Все залы</option>
                    <?php foreach ($halls as $hall): ?>
                        <option value="<?= $hall['id'] ?>"><?= htmlspecialchars($hall['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Сетка компьютеров -->
    <!-- Сетка компьютеров -->
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;" id="computersGrid">
    <?php foreach ($halls as $hall): ?>
        <?php if (!empty($computersByHall[$hall['name']])): ?>
            <?php foreach ($computersByHall[$hall['name']] as $computer): ?>
                <?php 
                // Получаем реальный статус
                $realStatus = $computer['real_status'] ?? $computer['status'];
                $isOnline = ($realStatus == 'online');
                
                // Данные для загрузки
                $cpuLoad = $isOnline ? (isset($computer['current_cpu']) ? floatval($computer['current_cpu']) : 0) : 0;
                
                $ramPercent = 0;
                if ($isOnline) {
                    if (isset($computer['current_ram_percent']) && $computer['current_ram_percent'] > 0) {
                        $ramPercent = floatval($computer['current_ram_percent']);
                    } elseif (isset($computer['current_ram']) && isset($computer['ram_total']) && $computer['ram_total'] > 0) {
                        $ramPercent = round(($computer['current_ram'] / $computer['ram_total']) * 100);
                    }
                }
                
                $diskPercent = 0;
                if ($isOnline) {
                    if (isset($computer['current_disk_percent']) && $computer['current_disk_percent'] > 0) {
                        $diskPercent = floatval($computer['current_disk_percent']);
                    } elseif (isset($computer['current_disk']) && isset($computer['disk_total']) && $computer['disk_total'] > 0) {
                        $diskPercent = round(($computer['current_disk'] / $computer['disk_total']) * 100);
                    }
                }
                
                // Плашка загруженности
                if (!$isOnline) {
                    $loadIcon = '⚪';
                    $loadText = 'Оффлайн';
                    $loadColor = '#6c757d';
                    $avgLoad = 0;
                } else {
                    $avgLoad = ($cpuLoad + $ramPercent + $diskPercent) / 3;
                    if ($avgLoad > 70) {
                        $loadIcon = '🔴';
                        $loadText = 'Высокая';
                        $loadColor = '#dc3545';
                    } elseif ($avgLoad > 40) {
                        $loadIcon = '🟡';
                        $loadText = 'Средняя';
                        $loadColor = '#ffc107';
                    } elseif ($avgLoad > 10) {
                        $loadIcon = '🟢';
                        $loadText = 'Низкая';
                        $loadColor = '#28a745';
                    } else {
                        $loadIcon = '⚪';
                        $loadText = 'Минимальная';
                        $loadColor = '#6c757d';
                    }
                }
                
               // В карточке компьютера
$realStatus = $computer['real_status'] ?? $computer['status'];

// Цвета для статуса
$statusColor = $realStatus == 'online' ? '#2e7d32' : '#c62828';
$statusBg = $realStatus == 'online' ? '#e8f5e9' : '#ffebee';
$statusText = $realStatus == 'online' ? '🟢 Онлайн' : '⚪ Оффлайн';

// Используйте $realStatus везде вместо $computer['status']
                ?>
                
                <div class="computer-card" 
                     data-computer-id="<?= $computer['id'] ?>"
                     data-computer-name="<?= strtolower($computer['name']) ?>"
                     data-computer-ip="<?= $computer['ip_address'] ?? '' ?>"
                     data-computer-status="<?= $realStatus ?>"
                     data-computer-hall="<?= $hall['id'] ?>"
                     onclick="showComputerDetails(<?= $computer['id'] ?>)"
                     style="background: white; border-radius: 16px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); cursor: pointer; border-left: 4px solid <?= $statusColor ?>;">
                    
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h3 style="font-size: 1.2rem; font-weight: 600; color: #1a1a1a; margin-bottom: 5px;"><?= htmlspecialchars($computer['name']) ?></h3>
                            <span style="font-size: 0.85rem; display: inline-block; padding: 4px 8px; border-radius: 20px; background: <?= $statusBg ?>; color: <?= $statusColor ?>;">
                                <?= $statusText ?>
                            </span>
                        </div>
                        <div class="computer-actions">
                            <button class="computer-action-btn delete-btn" data-id="<?= $computer['id'] ?>" data-name="<?= htmlspecialchars($computer['name']) ?>">
                                🗑️
                            </button>
                        </div>
                    </div>
                    
                    <div style="margin: 15px 0;">
                        <!-- CPU -->
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <span style="width: 24px;">💻</span>
                            <div style="flex: 1; height: 8px; background: #f0f0f0; border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; width: <?= $cpuLoad ?>%; background: <?= $isOnline ? '#2196f3' : '#e0e0e0' ?>; border-radius: 4px;"></div>
                            </div>
                            <span style="min-width: 45px; text-align: right; font-size: 0.9rem;"><?= $isOnline ? round($cpuLoad) . '%' : '—' ?></span>
                        </div>
                        
                        <!-- RAM -->
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <span style="width: 24px;">🧠</span>
                            <div style="flex: 1; height: 8px; background: #f0f0f0; border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; width: <?= $ramPercent ?>%; background: <?= $isOnline ? '#4caf50' : '#e0e0e0' ?>; border-radius: 4px;"></div>
                            </div>
                            <span style="min-width: 45px; text-align: right; font-size: 0.9rem;"><?= $isOnline ? round($ramPercent) . '%' : '—' ?></span>
                        </div>
                        
                        <!-- DISK -->
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="width: 24px;">💾</span>
                            <div style="flex: 1; height: 8px; background: #f0f0f0; border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; width: <?= $diskPercent ?>%; background: <?= $isOnline ? '#ff9800' : '#e0e0e0' ?>; border-radius: 4px;"></div>
                            </div>
                            <span style="min-width: 45px; text-align: right; font-size: 0.9rem;"><?= $isOnline ? round($diskPercent) . '%' : '—' ?></span>
                        </div>
                    </div>
                    
                    <!-- Плашка загруженности -->
                    <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 1.5rem;"><?= $loadIcon ?></span>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: <?= $loadColor ?>;"><?= $loadText ?> загруженность</div>
                            <div style="font-size: 0.8rem; color: #666;">Среднее: <?= $isOnline ? round($avgLoad) . '%' : '—' ?></div>
                        </div>
                    </div>
                    
                    <!-- IP и время -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; padding-top: 15px; border-top: 1px solid #f0f0f0; font-size: 0.9rem; color: #666;">
                        <span><span>🌐</span> <?= $computer['ip_address'] ?? 'IP не указан' ?></span>
                        <span><span>🕒</span> <?= $computer['last_seen'] ? date('H:i', strtotime($computer['last_seen'])) : 'Нет данных' ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>


<!-- Модальное окно для просмотра деталей -->
<div id="computerDetailsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto;">
    <div style="max-width: 900px; margin: 50px auto; background: white; border-radius: 24px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px 30px; border-bottom: 1px solid #f0f0f0;">
            <div style="display: flex; align-items: center; gap: 10px; font-size: 1.3rem; font-weight: 600;">
                <span>🖥️</span> <span>Информация о компьютере</span>
            </div>
            <button onclick="closeDetailsModal()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; width: 36px; height: 36px; border-radius: 8px;">✕</button>
        </div>
        <div class="modal-body" id="computerDetailsContent" style="padding: 30px;">
            <div style="text-align: center; padding: 50px;">⏳ Загрузка...</div>
        </div>
    </div>
</div>

<!-- Модальное окно для добавления компьютера -->
<div id="addComputerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="max-width: 500px; margin: 100px auto; background: white; border-radius: 24px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px 30px; border-bottom: 1px solid #f0f0f0;">
            <div style="display: flex; align-items: center; gap: 10px; font-size: 1.3rem; font-weight: 600;">
                <span>➕</span> <span>Добавить компьютер</span>
            </div>
            <button onclick="closeAddComputerModal()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer;">✕</button>
        </div>
        <div style="padding: 30px;">
            <form method="POST" action="/admin/computers">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500;">Название компьютера</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border: 1px solid #e0e0e0; border-radius: 8px;">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500;">Зал</label>
                    <select name="hall_id" required style="width: 100%; padding: 12px; border: 1px solid #e0e0e0; border-radius: 8px;">
                        <option value="">Выберите зал</option>
                        <?php foreach ($halls as $hall): ?>
                            <option value="<?= $hall['id'] ?>"><?= htmlspecialchars($hall['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500;">IP адрес (можно оставить пустым)</label>
                    <input type="text" name="ip_address" style="width: 100%; padding: 12px; border: 1px solid #e0e0e0; border-radius: 8px;">
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeAddComputerModal()" style="padding: 12px 24px; background: none; border: 1px solid #e0e0e0; border-radius: 8px; cursor: pointer;">Отмена</button>
                    <button type="submit" style="padding: 12px 24px; background: #2196f3; color: white; border: none; border-radius: 8px; cursor: pointer;">➕ Добавить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentChart = null;

// Фильтрация
function filterComputers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;
    const hallFilter = document.getElementById('hallFilter').value;
    
    const cards = document.querySelectorAll('.computer-card');
    let visibleCount = 0;
    
    cards.forEach(card => {
        const name = card.dataset.computerName;
        const ip = card.dataset.computerIp;
        const status = card.dataset.computerStatus;
        const hall = card.dataset.computerHall;
        
        const matchesSearch = !searchTerm || name.includes(searchTerm) || ip.includes(searchTerm);
        const matchesStatus = statusFilter === 'all' || status === statusFilter;
        const matchesHall = hallFilter === 'all' || hall === hallFilter;
        
        const isVisible = matchesSearch && matchesStatus && matchesHall;
        
        card.style.display = isVisible ? 'block' : 'none';
        if (isVisible) visibleCount++;
    });
}

function clearFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = 'all';
    document.getElementById('hallFilter').value = 'all';
    filterComputers();
}

// Модальные окна
function openAddComputerModal() {
    document.getElementById('addComputerModal').style.display = 'block';
}

function closeAddComputerModal() {
    document.getElementById('addComputerModal').style.display = 'none';
}

// Показать детали компьютера
async function showComputerDetails(computerId) {
    const modal = document.getElementById('computerDetailsModal');
    const content = document.getElementById('computerDetailsContent');
    
    modal.style.display = 'block';
    content.innerHTML = '<div style="text-align: center; padding: 50px;">⏳ Загрузка...</div>';
    
    try {
        const response = await fetch('/api/computer/' + computerId);
        const data = await response.json();
        
        console.log('📥 Получены данные:', data);
        
        if (data.success) {
            displayComputerDetails(data.computer, data.latest, data.hall);
        } else {
            content.innerHTML = '<div style="text-align: center; padding: 50px; color: red;">❌ ' + (data.error || 'Ошибка загрузки') + '</div>';
        }
    } catch (error) {
        console.error('❌ Ошибка:', error);
        content.innerHTML = '<div style="text-align: center; padding: 50px; color: red;">🔌 Ошибка соединения</div>';
    }
}

function displayComputerDetails(computer, latest, hall) {
    const content = document.getElementById('computerDetailsContent');
    
    if (currentChart) {
        currentChart.destroy();
        currentChart = null;
    }
    
    console.log('📥 Данные от сервера:', latest);
    
    // Получаем статус из данных компьютера
    const status = computer.real_status || computer.status;
    
    // Определяем цвета статуса
    let statusColor, statusBg, statusText;
    if (status === 'online') {
        statusColor = '#2e7d32';
        statusBg = '#e8f5e9';
        statusText = '🟢 Онлайн';
    } else if (status === 'offline') {
        statusColor = '#c62828';
        statusBg = '#ffebee';
        statusText = '⚪ Оффлайн';
    } else {
        statusColor = '#ed6c02';
        statusBg = '#fff3e0';
        statusText = '🟡 Отсутствует';
    }
    
    // Если данных нет, показываем заглушку
    if (!latest) {
        content.innerHTML = '<div style="text-align: center; padding: 50px; color: #666;">Нет данных для отображения</div>';
        return;
    }
    
    // CPU данные с проверкой
    const cpuModel = latest.cpu_model || 'Не определяется';
    const cpuCores = latest.cpu_cores || '?';
    const cpuPercent = latest.cpu_load ? latest.cpu_load.toFixed(1) : '0';
    const cpuTemp = latest.cpu_temp ? latest.cpu_temp + '°C' : '—';
    
    // RAM данные
    const ramTotal = latest.ram_total ? latest.ram_total.toFixed(2) : '0';
    const ramUsed = latest.ram_used ? latest.ram_used.toFixed(2) : '0';
    
    // Вычисляем RAM процент если его нет
    let ramPercent = latest.ram_percent;
    if (!ramPercent && latest.ram_used && latest.ram_total && latest.ram_total > 0) {
        ramPercent = (latest.ram_used / latest.ram_total * 100).toFixed(1);
    }
    ramPercent = ramPercent || '0';
    
    const ramType = latest.ram_type || 'Не определяется';
    const ramSpeed = latest.ram_speed ? latest.ram_speed + ' MHz' : '—';
    
    // DISK данные
    const diskTotal = latest.disk_total ? latest.disk_total.toFixed(2) : '0';
    const diskUsed = latest.disk_used ? latest.disk_used.toFixed(2) : '0';
    
    // Вычисляем DISK процент если его нет
    let diskPercent = latest.disk_percent;
    if (!diskPercent && latest.disk_used && latest.disk_total && latest.disk_total > 0) {
        diskPercent = (latest.disk_used / latest.disk_total * 100).toFixed(1);
    }
    diskPercent = diskPercent || '0';
    
    const diskType = latest.disk_type || 'Не определяется';
    
    // GPU данные
    const gpuName = latest.gpu_name || 'Не определяется';
    const gpuLoad = latest.gpu_load || '0';
    const gpuTemp = latest.gpu_temp ? latest.gpu_temp + '°C' : '—';
    
    // Системные данные
    const motherboard = latest.motherboard || 'Не определяется';
    const os = latest.os || 'Не определяется';
    const processes = latest.processes || '0';
    const uptime = latest.uptime ? formatUptime(latest.uptime) : '—';
    
    content.innerHTML = `
        <div style="padding: 20px;">
            <!-- Заголовок -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0;">
                <div style="font-size: 2rem; font-weight: 700; color: #1a1a1a;">${computer.name}</div>
                <span style="padding: 8px 16px; border-radius: 30px; font-weight: 600; background: ${statusBg}; color: ${statusColor};">
                    ${statusText}
                </span>
            </div>
            
            <!-- Базовая информация -->
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <div>
                    <div style="font-size: 0.85rem; color: #666;">IP адрес</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: #1a1a1a;">${computer.ip_address || '—'}</div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: #666;">Зал</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: #1a1a1a;">${hall?.name || '—'}</div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: #666;">Последнее обновление</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: #1a1a1a;">${computer.last_seen ? new Date(computer.last_seen).toLocaleString() : '—'}</div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: #666;">Операционная система</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: #1a1a1a;">${os}</div>
                </div>
            </div>
            
            <!-- Процессор -->
            <div style="margin-bottom: 25px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                    <span>💻</span> Процессор
                </h3>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Модель</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${cpuModel}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Ядра</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${cpuCores}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Загрузка</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: #2196f3;">${cpuPercent}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Температура</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${cpuTemp}</div>
                    </div>
                </div>
            </div>
            
            <!-- Оперативная память -->
            <div style="margin-bottom: 25px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                    <span>🧠</span> Оперативная память
                </h3>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Использовано</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${ramUsed} / ${ramTotal} GB</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Загрузка</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: #4caf50;">${ramPercent}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Тип</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${ramType}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Частота</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${ramSpeed}</div>
                    </div>
                </div>
            </div>
            
            <!-- Диск -->
            <div style="margin-bottom: 25px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                    <span>💾</span> Диск
                </h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Использовано</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${diskUsed} / ${diskTotal} GB</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Загрузка</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: #ff9800;">${diskPercent}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Тип</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${diskType}</div>
                    </div>
                </div>
            </div>
            
            <!-- Видеокарта -->
            <div style="margin-bottom: 25px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                    <span>🎮</span> Видеокарта
                </h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Модель</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${gpuName}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Загрузка</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${gpuLoad}%</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Температура</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${gpuTemp}</div>
                    </div>
                </div>
            </div>
            
            <!-- Система -->
            <div style="margin-bottom: 25px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <h3 style="margin-bottom: 15px; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                    <span>⚙️</span> Система
                </h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Материнская плата</div>
                        <div style="font-weight: 600; font-size: 1rem; color: #333;">${motherboard}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Процессы</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: #2196f3;">${processes}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.8rem; color: #666;">Время работы</div>
                        <div style="font-weight: 700; font-size: 1.2rem; color: #ff9800;">${uptime}</div>
                    </div>
                </div>
            </div>
            
            <!-- График -->
            <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 16px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 20px;">
                    <span>📊</span> <span style="font-size: 1.1rem;">История загрузки CPU/RAM</span>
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
    console.log('📊 Загрузка истории для компьютера:', computerId);
    
    try {
        const response = await fetch('/api/history/' + computerId);
        const data = await response.json();
        
        console.log('📊 Ответ от сервера:', data);
        
        if (data.success && data.history && data.history.length > 0) {
            console.log(`📊 Получено ${data.history.length} записей`);
            console.log(`📊 Самая старая: ${data.history[0].created_at}`);
            console.log(`📊 Самая новая: ${data.history[data.history.length - 1].created_at}`);
            
            // Берем последние 30 записей (они уже в правильном порядке ASC)
            const history = data.history.slice(-30);
            createHistoryChart(history);
        } else {
            console.log('📊 Нет данных для графика');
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
        console.error('❌ Ошибка загрузки истории:', error);
    }
}

function createHistoryChart(history) {
    const canvas = document.getElementById('historyChart');
    if (!canvas) {
        console.error('❌ Canvas не найден');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    
    if (currentChart) {
        currentChart.destroy();
        currentChart = null;
    }
    
    // Если нет данных - показываем сообщение
    if (!history || history.length === 0) {
        console.log('📊 Нет данных для графика');
        
        // Очищаем canvas
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.font = '14px Arial';
        ctx.fillStyle = '#999';
        ctx.textAlign = 'center';
        ctx.fillText('Нет данных для отображения', canvas.width / 2, canvas.height / 2);
        return;
    }
    
    // Фильтруем данные - удаляем записи с null
    const validHistory = history.filter(item => 
        item.cpu_load !== null && 
        item.cpu_load !== undefined && 
        (item.ram_percent !== null || (item.ram_used && item.ram_total))
    );
    
    if (validHistory.length === 0) {
        console.log('📊 Нет валидных данных для графика');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.font = '14px Arial';
        ctx.fillStyle = '#999';
        ctx.textAlign = 'center';
        ctx.fillText('Нет валидных данных', canvas.width / 2, canvas.height / 2);
        return;
    }
    
    // Берем последние 30 записей (но они уже в правильном порядке ASC)
    const limitedHistory = validHistory.slice(-30);
    
    // Форматируем время
    const labels = limitedHistory.map(item => {
        const date = new Date(item.created_at);
        return date.toLocaleTimeString('ru-RU', { 
            hour: '2-digit', 
            minute: '2-digit'
        });
    });
    
    // Данные CPU
    const cpuData = limitedHistory.map(item => {
        let val = parseFloat(item.cpu_load);
        return isNaN(val) ? 0 : val;
    });
    
    // Данные RAM
    const ramData = limitedHistory.map(item => {
        let val = parseFloat(item.ram_percent);
        
        // Если нет ram_percent, вычисляем из ram_used и ram_total
        if (isNaN(val) || val === 0) {
            if (item.ram_used && item.ram_total && item.ram_total > 0) {
                val = (parseFloat(item.ram_used) / parseFloat(item.ram_total)) * 100;
            }
        }
        
        return isNaN(val) ? 0 : Math.round(val * 10) / 10;
    });
    
    console.log('📊 Данные для графика (слева направо):', {
        count: limitedHistory.length,
        first_time: labels[0],
        last_time: labels[labels.length - 1],
        first_cpu: cpuData[0],
        last_cpu: cpuData[cpuData.length - 1]
    });
    
    // Создаем график
    try {
        currentChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'CPU %',
                        data: cpuData,
                        borderColor: '#2196f3',
                        backgroundColor: 'rgba(33, 150, 243, 0.1)',
                        borderWidth: 2,
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#2196f3',
                        tension: 0.3,
                        fill: true,
                        order: 1
                    },
                    {
                        label: 'RAM %',
                        data: ramData,
                        borderColor: '#4caf50',
                        backgroundColor: 'rgba(76, 175, 80, 0.1)',
                        borderWidth: 2,
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#4caf50',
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
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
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
                            color: 'rgba(0,0,0,0.05)'
                        },
                        title: {
                            display: true,
                            text: 'Загрузка %',
                            font: { size: 11 }
                        },
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: 'Время →',
                            font: { size: 11 }
                        },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 45,
                            autoSkip: true,
                            maxTicksLimit: 8
                        }
                    }
                }
            }
        });
        console.log('✅ График создан успешно, записей:', limitedHistory.length);
    } catch (error) {
        console.error('❌ Ошибка создания графика:', error);
    }
}

function closeDetailsModal() {
    document.getElementById('computerDetailsModal').style.display = 'none';
    if (currentChart) {
        currentChart.destroy();
        currentChart = null;
    }
}

// Обработчики кнопок
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const id = this.dataset.id;
            const name = this.dataset.name;
            if (confirm(`Редактировать компьютер "${name}"?`)) {
                window.location.href = '/admin/computers/edit/' + id;
            }
        });
    });
    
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

let autoRefreshInterval;

function startAutoRefresh() {
    if (autoRefreshInterval) clearInterval(autoRefreshInterval);
    
    autoRefreshInterval = setInterval(async () => {
        try {
            const response = await fetch('/admin/computers/refresh-status');
            const data = await response.json();
            
            if (data.success) {
                // Обновляем статусы на карточках
                document.querySelectorAll('.computer-card').forEach(card => {
                    const computerId = card.dataset.computerId;
                    if (data.statuses[computerId]) {
                        const status = data.statuses[computerId];
                        const statusSpan = card.querySelector('.computer-status');
                        if (statusSpan) {
                            if (status === 'online') {
                                statusSpan.innerHTML = '🟢 Онлайн';
                                statusSpan.style.background = '#e8f5e9';
                                statusSpan.style.color = '#2e7d32';
                                card.style.borderLeftColor = '#2e7d32';
                            } else {
                                statusSpan.innerHTML = '⚪ Оффлайн';
                                statusSpan.style.background = '#ffebee';
                                statusSpan.style.color = '#c62828';
                                card.style.borderLeftColor = '#c62828';
                            }
                        }
                    }
                });
            }
        } catch (error) {
            console.error('Ошибка обновления статусов:', error);
        }
    }, 30000); // Каждые 30 секунд
}

// Запускаем автообновление при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    startAutoRefresh();
});

// Останавливаем при закрытии страницы
window.addEventListener('beforeunload', function() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
});
</script>