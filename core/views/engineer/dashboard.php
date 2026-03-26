<div class="engineer-dashboard">
    <div class="dashboard-header">
        <h1>Панель инженера</h1>
        <div class="last-update">
            Последнее обновление: <?= date('H:i:s') ?>
        </div>
    </div>
    
    <?php foreach ($halls as $hall): ?>
        <div class="hall-section">
            <div class="hall-title">
                <span class="hall-icon"><?= $icons[($hall['id'] - 1) % 8] ?? '🏛️' ?></span>
                <h2><?= htmlspecialchars($hall['name']) ?></h2>
                <span class="hall-stats">
                    <span class="hall-computers">🖥️ <?= $hall['computers_count'] ?? 0 ?></span>
                    <span class="hall-online">🟢 <?= $hall['online_count'] ?? 0 ?> онлайн</span>
                </span>
            </div>
            
            <?php if (empty($computersByHall[$hall['name']])): ?>
                <div class="no-data-message">
                    <span class="empty-icon">💻</span>
                    <p>В этом зале нет компьютеров</p>
                    <a href="/admin/computers" class="btn-link">Добавить компьютер →</a>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Название</th>
                                <th>IP адрес</th>
                                <th>Статус</th>
                                <th>Загрузка CPU</th>
                                <th>Загрузка RAM</th>
                                <th>Загрузка диска</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($computersByHall[$hall['name']] as $computer): 
                                // Получаем реальный статус
                                $realStatus = $computer['real_status'] ?? $computer['status'];
                                $isOnline = ($realStatus == 'online');
                                
                                // Получаем данные загрузки
                                $cpuLoad = $isOnline ? (isset($computer['current_cpu']) ? floatval($computer['current_cpu']) : 0) : 0;
                                $cpuLoadRound = round($cpuLoad);
                                
                                $ramPercent = 0;
                                if ($isOnline) {
                                    if (isset($computer['current_ram_percent']) && $computer['current_ram_percent'] > 0) {
                                        $ramPercent = floatval($computer['current_ram_percent']);
                                    } elseif (isset($computer['current_ram']) && isset($computer['ram_total']) && $computer['ram_total'] > 0) {
                                        $ramPercent = round(($computer['current_ram'] / $computer['ram_total']) * 100);
                                    }
                                }
                                $ramPercentRound = round($ramPercent);
                                
                                $diskPercent = 0;
                                if ($isOnline) {
                                    if (isset($computer['current_disk_percent']) && $computer['current_disk_percent'] > 0) {
                                        $diskPercent = floatval($computer['current_disk_percent']);
                                    } elseif (isset($computer['current_disk']) && isset($computer['disk_total']) && $computer['disk_total'] > 0) {
                                        $diskPercent = round(($computer['current_disk'] / $computer['disk_total']) * 100);
                                    }
                                }
                                $diskPercentRound = round($diskPercent);
                                
                                // Цвета для статуса
                                $statusColor = $realStatus == 'online' ? '#2e7d32' : '#c62828';
                                $statusBg = $realStatus == 'online' ? '#e8f5e9' : '#ffebee';
                                $statusText = $realStatus == 'online' ? '🟢 Онлайн' : '⚪ Оффлайн';
                                
                                // Цвета для прогресс-баров
                                $cpuColor = $cpuLoadRound > 70 ? '#dc3545' : ($cpuLoadRound > 40 ? '#ffc107' : '#2196f3');
                                $ramColor = $ramPercentRound > 70 ? '#dc3545' : ($ramPercentRound > 40 ? '#ffc107' : '#4caf50');
                                $diskColor = $diskPercentRound > 70 ? '#dc3545' : ($diskPercentRound > 40 ? '#ffc107' : '#ff9800');
                            ?>
                                <tr class="status-<?= $realStatus ?>">
                                    <td class="computer-name">
                                        <strong><?= htmlspecialchars($computer['name']) ?></strong>
                                        <?php if (isset($computer['cpu_model']) && $computer['cpu_model']): ?>
                                            <span class="computer-specs"><?= htmlspecialchars($computer['cpu_model']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="computer-ip">
                                        <span class="ip-address"><?= htmlspecialchars($computer['ip_address'] ?? '-') ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge" style="background: <?= $statusBg ?>; color: <?= $statusColor ?>;">
                                            <?= $statusText ?>
                                        </span>
                                    </td>
                                    <td class="load-cell">
                                        <div class="load-info">
                                            <span class="load-percent" style="color: <?= $cpuColor ?>;"><?= $isOnline ? $cpuLoadRound . '%' : '—' ?></span>
                                            <div class="progress-bar">
                                                <div class="progress-fill cpu" style="width: <?= $cpuLoad ?>%; background: <?= $cpuColor ?>;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="load-cell">
                                        <div class="load-info">
                                            <span class="load-percent" style="color: <?= $ramColor ?>;"><?= $isOnline ? $ramPercentRound . '%' : '—' ?></span>
                                            <div class="progress-bar">
                                                <div class="progress-fill ram" style="width: <?= $ramPercent ?>%; background: <?= $ramColor ?>;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="load-cell">
                                        <div class="load-info">
                                            <span class="load-percent" style="color: <?= $diskColor ?>;"><?= $isOnline ? $diskPercentRound . '%' : '—' ?></span>
                                            <div class="progress-bar">
                                                <div class="progress-fill disk" style="width: <?= $diskPercent ?>%; background: <?= $diskColor ?>;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="actions-cell">
                                        <button class="action-btn view-btn" onclick="viewComputerDetails(<?= $computer['id'] ?>)" title="Просмотр">
                                            👁️
                                        </button>
                                        <form method="POST" action="/engineer/updateStatus" class="status-form inline-form">
                                            <input type="hidden" name="computer_id" value="<?= $computer['id'] ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="online" <?= $computer['status'] == 'online' ? 'selected' : '' ?>>🟢 Онлайн</option>
                                                <option value="offline" <?= $computer['status'] == 'offline' ? 'selected' : '' ?>>⚪ Оффлайн</option>
                                                <option value="rebooting" <?= $computer['status'] == 'rebooting' ? 'selected' : '' ?>>🔄 Перезагрузка</option>
                                                <option value="maintenance" <?= $computer['status'] == 'maintenance' ? 'selected' : '' ?>>🔧 Обслуживание</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<style>
.engineer-dashboard {
    padding: 24px;
    background: #f5f5f5;
    min-height: 100vh;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 16px;
}

.dashboard-header h1 {
    font-size: 2rem;
    font-weight: 700;
    color: #1a1a1a;
    margin: 0;
}

.last-update {
    padding: 8px 16px;
    background: white;
    border-radius: 20px;
    font-size: 0.85rem;
    color: #666;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.hall-section {
    background: white;
    border-radius: 24px;
    margin-bottom: 32px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.hall-title {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
    border-bottom: 1px solid #e0e0e0;
    flex-wrap: wrap;
}

.hall-icon {
    font-size: 1.8rem;
}

.hall-title h2 {
    font-size: 1.3rem;
    font-weight: 600;
    color: #1a1a1a;
    margin: 0;
    flex: 1;
}

.hall-stats {
    display: flex;
    gap: 16px;
}

.hall-computers, .hall-online {
    font-size: 0.9rem;
    padding: 4px 12px;
    background: #f5f5f5;
    border-radius: 20px;
    color: #666;
}

.table-container {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    text-align: left;
    padding: 16px 16px;
    background: #fafafa;
    font-weight: 600;
    color: #666;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #e0e0e0;
}

.data-table td {
    padding: 16px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.data-table tr:hover {
    background: #fafafa;
}

.computer-name {
    font-weight: 500;
}

.computer-specs {
    display: block;
    font-size: 0.75rem;
    color: #999;
    margin-top: 4px;
}

.ip-address {
    font-family: monospace;
    font-size: 0.9rem;
    color: #666;
}

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
}

.load-cell {
    width: 110px;
}

.load-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.load-percent {
    font-size: 0.85rem;
    font-weight: 600;
    text-align: right;
}

.progress-bar {
    background: #e0e0e0;
    border-radius: 10px;
    height: 8px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 10px;
    transition: width 0.3s ease;
}

.actions-cell {
    white-space: nowrap;
}

.action-btn {
    background: none;
    border: none;
    font-size: 1.1rem;
    cursor: pointer;
    padding: 6px;
    border-radius: 6px;
    transition: all 0.2s;
    margin-right: 4px;
}

.action-btn:hover {
    background: #f0f0f0;
}

.status-form {
    display: inline-block;
}

.status-select {
    padding: 6px 12px;
    border: 1px solid #e0e0e0;
    border-radius: 20px;
    background: white;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
}

.status-select:hover {
    border-color: #2196f3;
}

.no-data-message {
    text-align: center;
    padding: 48px;
    color: #999;
}

.empty-icon {
    font-size: 3rem;
    display: block;
    margin-bottom: 16px;
}

.no-data-message p {
    margin-bottom: 16px;
}

.btn-link {
    color: #2196f3;
    text-decoration: none;
    font-weight: 500;
}

.btn-link:hover {
    text-decoration: underline;
}

.inline-form {
    display: inline-block;
}

/* Адаптивность */
@media (max-width: 768px) {
    .engineer-dashboard {
        padding: 16px;
    }
    
    .hall-title {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .hall-stats {
        width: 100%;
        justify-content: flex-start;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px 8px;
    }
    
    .load-cell {
        width: 80px;
    }
    
    .load-percent {
        font-size: 0.75rem;
    }
    
    .status-select {
        padding: 4px 8px;
        font-size: 0.75rem;
    }
}
</style>

<script>
function viewComputerDetails(computerId) {
    window.location.href = '/admin/computers?view=' + computerId;
}

// Автообновление каждые 30 секунд
let refreshInterval = setInterval(function() {
    location.reload();
}, 30000);

// Останавливаем при уходе со страницы
window.addEventListener('beforeunload', function() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>