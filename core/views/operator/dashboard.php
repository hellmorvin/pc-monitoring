<div class="operator-dashboard">
    <div class="dashboard-header">
        <h1>Панель оператора</h1>
        <div class="last-update">
            Последнее обновление: <?= date('H:i:s') ?>
        </div>
    </div>
    
    <div class="stats-cards">
        <div class="stat-card">
            <div class="stat-icon">🖥️</div>
            <div class="stat-info">
                <span class="stat-label">Всего ПК</span>
                <span class="stat-number"><?= $stats['total'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-info">
                <span class="stat-label">Онлайн</span>
                <span class="stat-number online"><?= $stats['online'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">❌</div>
            <div class="stat-info">
                <span class="stat-label">Оффлайн</span>
                <span class="stat-number offline"><?= $stats['offline'] ?? 0 ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⚠️</div>
            <div class="stat-info">
                <span class="stat-label">Проблемные</span>
                <span class="stat-number warning"><?= $stats['issues'] ?? 0 ?></span>
            </div>
        </div>
    </div>

    <div class="computers-grid">
        <?php foreach ($halls as $hall): ?>
            <div class="hall-card">
                <div class="hall-header" onclick="toggleHall(<?= $hall['id'] ?>)">
                    <h2><?= htmlspecialchars($hall['name']) ?></h2>
                    <span class="toggle-icon">▼</span>
                </div>
                
                <div class="hall-content" id="hall-<?= $hall['id'] ?>" style="display: block;">
                    <?php if (empty($computersByHall[$hall['name']])): ?>
                        <div class="empty-hall">
                            <p>В этом зале нет компьютеров</p>
                        </div>
                    <?php else: ?>
                        <div class="computers-list">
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
                                
                                // Цвета для прогресс-баров
                                $cpuColor = $cpuLoadRound > 70 ? '#dc3545' : ($cpuLoadRound > 40 ? '#ffc107' : '#2196f3');
                                $ramColor = $ramPercentRound > 70 ? '#dc3545' : ($ramPercentRound > 40 ? '#ffc107' : '#4caf50');
                                $diskColor = $diskPercentRound > 70 ? '#dc3545' : ($diskPercentRound > 40 ? '#ffc107' : '#ff9800');
                                
                                // Статус
                                $statusColor = $realStatus == 'online' ? '#2e7d32' : '#c62828';
                                $statusText = $realStatus == 'online' ? '🟢 Онлайн' : '⚪ Оффлайн';
                            ?>
                                <div class="computer-card <?= $realStatus ?>" onclick="location.href='/operator/viewComputer/<?= $computer['id'] ?>'">
                                    <div class="computer-header">
                                        <div>
                                            <span class="computer-name"><?= htmlspecialchars($computer['name']) ?></span>
                                            <?php if (isset($computer['cpu_model']) && $computer['cpu_model']): ?>
                                                <span class="computer-model"><?= htmlspecialchars($computer['cpu_model']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="status-indicator <?= $realStatus ?>" style="background: <?= $statusColor ?>;">
                                            <?= $statusText ?>
                                        </span>
                                    </div>
                                    
                                    <div class="computer-specs">
                                        <div class="spec-item">
                                            <div class="spec-header">
                                                <span class="spec-label">💻 CPU</span>
                                                <span class="spec-value" style="color: <?= $cpuColor ?>;"><?= $isOnline ? $cpuLoadRound . '%' : '—' ?></span>
                                            </div>
                                            <div class="progress-container">
                                                <div class="progress-bar" style="width: <?= $cpuLoad ?>%; background: <?= $cpuColor ?>;"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="spec-item">
                                            <div class="spec-header">
                                                <span class="spec-label">🧠 RAM</span>
                                                <span class="spec-value" style="color: <?= $ramColor ?>;"><?= $isOnline ? $ramPercentRound . '%' : '—' ?></span>
                                            </div>
                                            <div class="progress-container">
                                                <div class="progress-bar" style="width: <?= $ramPercent ?>%; background: <?= $ramColor ?>;"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="spec-item">
                                            <div class="spec-header">
                                                <span class="spec-label">💾 Диск</span>
                                                <span class="spec-value" style="color: <?= $diskColor ?>;"><?= $isOnline ? $diskPercentRound . '%' : '—' ?></span>
                                            </div>
                                            <div class="progress-container">
                                                <div class="progress-bar" style="width: <?= $diskPercent ?>%; background: <?= $diskColor ?>;"></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="computer-footer">
                                        <span class="ip-address">🌐 <?= $computer['ip_address'] ?? 'IP не указан' ?></span>
                                        <span class="last-seen">🕒 <?= $computer['last_seen'] ? date('H:i', strtotime($computer['last_seen'])) : 'Никогда' ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.operator-dashboard {
    padding: 24px;
    background: #f5f5f5;
    min-height: 100vh;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.dashboard-header h1 {
    font-size: 1.8rem;
    font-weight: 700;
    color: #1a1a1a;
    margin: 0;
}

.last-update {
    padding: 6px 12px;
    background: white;
    border-radius: 20px;
    font-size: 0.8rem;
    color: #666;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.stats-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 32px;
}

.stat-card {
    background: white;
    border-radius: 20px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: transform 0.2s;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.stat-icon {
    font-size: 2rem;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    border-radius: 16px;
}

.stat-info {
    flex: 1;
}

.stat-label {
    display: block;
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 4px;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: #1a1a1a;
}

.stat-number.online {
    color: #2e7d32;
}

.stat-number.offline {
    color: #c62828;
}

.stat-number.warning {
    color: #ed6c02;
}

.computers-grid {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.hall-card {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.hall-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
    cursor: pointer;
    transition: background 0.2s;
}

.hall-header:hover {
    background: #f0f0f0;
}

.hall-header h2 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #1a1a1a;
    margin: 0;
}

.toggle-icon {
    font-size: 1.2rem;
    color: #666;
    transition: transform 0.2s;
}

.hall-content {
    padding: 20px;
    border-top: 1px solid #e0e0e0;
}

.computers-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 16px;
}

.computer-card {
    background: #fafafa;
    border-radius: 16px;
    padding: 16px;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid #e0e0e0;
}

.computer-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-color: #2196f3;
}

.computer-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 16px;
    flex-wrap: wrap;
    gap: 8px;
}

.computer-name {
    font-weight: 600;
    font-size: 1rem;
    color: #1a1a1a;
    display: block;
}

.computer-model {
    display: block;
    font-size: 0.7rem;
    color: #999;
    margin-top: 4px;
}

.status-indicator {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 500;
    color: white;
}

.computer-specs {
    margin-bottom: 16px;
}

.spec-item {
    margin-bottom: 12px;
}

.spec-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 6px;
}

.spec-label {
    font-size: 0.75rem;
    color: #666;
}

.spec-value {
    font-size: 0.75rem;
    font-weight: 600;
}

.progress-container {
    background: #e0e0e0;
    border-radius: 10px;
    height: 6px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    border-radius: 10px;
    transition: width 0.3s ease;
}

.computer-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 12px;
    border-top: 1px solid #e0e0e0;
    font-size: 0.7rem;
    color: #999;
}

.empty-hall {
    text-align: center;
    padding: 32px;
    color: #999;
}

/* Адаптивность */
@media (max-width: 768px) {
    .operator-dashboard {
        padding: 16px;
    }
    
    .stats-cards {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .computers-list {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        padding: 12px;
    }
    
    .stat-icon {
        width: 40px;
        height: 40px;
        font-size: 1.5rem;
    }
    
    .stat-number {
        font-size: 1.3rem;
    }
}
</style>

<script>
function toggleHall(hallId) {
    const content = document.getElementById('hall-' + hallId);
    const icon = event.currentTarget.querySelector('.toggle-icon');
    
    if (content.style.display === 'none') {
        content.style.display = 'block';
        icon.textContent = '▼';
    } else {
        content.style.display = 'none';
        icon.textContent = '▶';
    }
}

// Автообновление каждые 30 секунд
let refreshInterval = setInterval(function() {
    location.reload();
}, 30000);

window.addEventListener('beforeunload', function() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>