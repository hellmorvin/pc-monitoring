<?php
// Функция для получения названия зала
function getHallName($hall_id, $halls) {
    foreach ($halls as $hall) {
        if ($hall['id'] == $hall_id) {
            return $hall['name'];
        }
    }
    return 'Неизвестно';
}

// Определяем статус
$realStatus = $computer['real_status'] ?? $computer['status'];
$isOnline = ($realStatus == 'online');
$statusColor = $realStatus == 'online' ? '#2e7d32' : '#c62828';
$statusBg = $realStatus == 'online' ? '#e8f5e9' : '#ffebee';
$statusText = $realStatus == 'online' ? '🟢 Онлайн' : '⚪ Оффлайн';

// Форматируем uptime
$uptimeFormatted = '—';
if (isset($latest['uptime']) && $latest['uptime']) {
    $days = floor($latest['uptime'] / 86400);
    $hours = floor(($latest['uptime'] % 86400) / 3600);
    $minutes = floor(($latest['uptime'] % 3600) / 60);
    $uptimeFormatted = ($days ? $days . 'д ' : '') . $hours . 'ч ' . $minutes . 'м';
}

// Проценты для прогресс-баров
$cpuPercent = round($latest['cpu_load'] ?? 0);
$ramPercent = $latest['ram_percent'] ?? 0;
if (!$ramPercent && $latest['ram_used'] && $latest['ram_total'] && $latest['ram_total'] > 0) {
    $ramPercent = round(($latest['ram_used'] / $latest['ram_total']) * 100);
}
$diskPercent = $latest['disk_percent'] ?? 0;
if (!$diskPercent && $latest['disk_used'] && $latest['disk_total'] && $latest['disk_total'] > 0) {
    $diskPercent = round(($latest['disk_used'] / $latest['disk_total']) * 100);
}

// Цвета для процентов
$cpuColor = $cpuPercent > 70 ? '#dc3545' : ($cpuPercent > 40 ? '#ffc107' : '#2196f3');
$ramColor = $ramPercent > 70 ? '#dc3545' : ($ramPercent > 40 ? '#ffc107' : '#4caf50');
$diskColor = $diskPercent > 70 ? '#dc3545' : ($diskPercent > 40 ? '#ffc107' : '#ff9800');
?>
<div class="computer-details">
    <div class="details-header">
        <div class="header-left">
            <a href="/operator/dashboard" class="back-button">
                ← Назад
            </a>
            <h1><?= htmlspecialchars($computer['name']) ?></h1>
        </div>
        <div class="status-badge" style="background: <?= $statusBg ?>; color: <?= $statusColor ?>;">
            <?= $statusText ?>
        </div>
    </div>
    
    <!-- Основная информация -->
    <div class="info-cards">
        <div class="info-card">
            <div class="info-icon">🌐</div>
            <div class="info-content">
                <span class="info-label">IP адрес</span>
                <span class="info-value"><?= $computer['ip_address'] ?? 'Не указан' ?></span>
            </div>
        </div>
        <div class="info-card">
            <div class="info-icon">🏛️</div>
            <div class="info-content">
                <span class="info-label">Зал</span>
                <span class="info-value"><?= htmlspecialchars($hall['name'] ?? 'Неизвестно') ?></span>
            </div>
        </div>
        <div class="info-card">
            <div class="info-icon">🕒</div>
            <div class="info-content">
                <span class="info-label">Последнее обновление</span>
                <span class="info-value"><?= $computer['last_seen'] ? date('d.m.Y H:i:s', strtotime($computer['last_seen'])) : 'Никогда' ?></span>
            </div>
        </div>
    </div>
    
    <!-- Текущие характеристики -->
    <div class="specs-section">
        <h2>Текущие характеристики</h2>
        
        <div class="specs-grid">
            <!-- CPU -->
            <div class="spec-card">
                <div class="spec-icon">💻</div>
                <div class="spec-details">
                    <div class="spec-title">Процессор</div>
                    <div class="spec-value"><?= htmlspecialchars($latest['cpu_model'] ?? 'Не определяется') ?></div>
                    <div class="spec-sub"><?= $latest['cpu_cores'] ?? '?' ?> ядер</div>
                    <div class="progress-wrapper">
                        <div class="progress-header">
                            <span>Загрузка</span>
                            <span style="color: <?= $cpuColor ?>;"><?= $cpuPercent ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $cpuPercent ?>%; background: <?= $cpuColor ?>;"></div>
                        </div>
                    </div>
                    <?php if (isset($latest['cpu_temp']) && $latest['cpu_temp']): ?>
                        <div class="temp-info">🌡️ Температура: <?= $latest['cpu_temp'] ?>°C</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- RAM -->
            <div class="spec-card">
                <div class="spec-icon">🧠</div>
                <div class="spec-details">
                    <div class="spec-title">Оперативная память</div>
                    <div class="spec-value"><?= round($latest['ram_used'] ?? 0) ?> / <?= round($latest['ram_total'] ?? 0) ?> GB</div>
                    <div class="spec-sub"><?= htmlspecialchars($latest['ram_type'] ?? 'Не определяется') ?> <?= $latest['ram_speed'] ?? '' ?> MHz</div>
                    <div class="progress-wrapper">
                        <div class="progress-header">
                            <span>Использовано</span>
                            <span style="color: <?= $ramColor ?>;"><?= $ramPercent ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $ramPercent ?>%; background: <?= $ramColor ?>;"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- DISK -->
            <div class="spec-card">
                <div class="spec-icon">💾</div>
                <div class="spec-details">
                    <div class="spec-title">Диск</div>
                    <div class="spec-value"><?= round($latest['disk_used'] ?? 0) ?> / <?= round($latest['disk_total'] ?? 0) ?> GB</div>
                    <div class="spec-sub"><?= htmlspecialchars($latest['disk_type'] ?? 'Не определяется') ?></div>
                    <div class="progress-wrapper">
                        <div class="progress-header">
                            <span>Заполнено</span>
                            <span style="color: <?= $diskColor ?>;"><?= $diskPercent ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $diskPercent ?>%; background: <?= $diskColor ?>;"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- GPU -->
            <div class="spec-card">
                <div class="spec-icon">🎮</div>
                <div class="spec-details">
                    <div class="spec-title">Видеокарта</div>
                    <div class="spec-value"><?= htmlspecialchars($latest['gpu_name'] ?? 'Не определяется') ?></div>
                    <?php if (isset($latest['gpu_load']) && $latest['gpu_load']): ?>
                        <div class="spec-sub">Загрузка: <?= round($latest['gpu_load']) ?>%</div>
                    <?php endif; ?>
                    <?php if (isset($latest['gpu_temp']) && $latest['gpu_temp']): ?>
                        <div class="temp-info">🌡️ Температура: <?= $latest['gpu_temp'] ?>°C</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- System -->
            <div class="spec-card">
                <div class="spec-icon">⚙️</div>
                <div class="spec-details">
                    <div class="spec-title">Операционная система</div>
                    <div class="spec-value"><?= htmlspecialchars($latest['os'] ?? 'Не определяется') ?></div>
                    <div class="spec-sub"><?= htmlspecialchars($latest['motherboard'] ?? 'Материнская плата не определена') ?></div>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="spec-card">
                <div class="spec-icon">📊</div>
                <div class="spec-details">
                    <div class="spec-title">Системная статистика</div>
                    <div class="stats-row">
                        <span>🔄 Процессы:</span>
                        <strong><?= $latest['processes'] ?? 0 ?></strong>
                    </div>
                    <div class="stats-row">
                        <span>⏰ Время работы:</span>
                        <strong><?= $uptimeFormatted ?></strong>
                    </div>
                    <div class="stats-row">
                        <span>📡 Сеть:</span>
                        <strong><?= round($latest['network_speed'] ?? 0, 2) ?> MB/s</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- История загрузки -->
    <div class="history-section">
        <h2>История загрузки</h2>
        <div class="chart-container">
            <canvas id="historyChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('historyChart').getContext('2d');
const history = <?= json_encode($history ?? []) ?>;

if (history && history.length > 0) {
    // Данные идут от старых к новым
    const labels = history.map(item => {
        const date = new Date(item.created_at);
        return date.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
    });
    
    const cpuData = history.map(item => item.cpu_load || 0);
    const ramData = history.map(item => {
        if (item.ram_percent) return item.ram_percent;
        if (item.ram_used && item.ram_total && item.ram_total > 0) {
            return (item.ram_used / item.ram_total * 100).toFixed(1);
        }
        return 0;
    });
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'CPU %',
                    data: cpuData,
                    borderColor: '#2196f3',
                    backgroundColor: 'rgba(33, 150, 243, 0.05)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#2196f3',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'RAM %',
                    data: ramData,
                    borderColor: '#4caf50',
                    backgroundColor: 'rgba(76, 175, 80, 0.05)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#4caf50',
                    tension: 0.3,
                    fill: true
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
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8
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
                        font: { size: 12 }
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
                        font: { size: 12 }
                    },
                    ticks: {
                        maxRotation: 45,
                        minRotation: 45,
                        autoSkip: true,
                        maxTicksLimit: 10
                    }
                }
            }
        }
    });
} else {
    document.querySelector('.history-section').innerHTML = '<h2>История загрузки</h2><div class="no-data">📊 Нет данных для отображения</div>';
}
</script>

<style>
.computer-details {
    padding: 24px;
    background: #f5f5f5;
    min-height: 100vh;
}

.details-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 16px;
}

.back-button {
    background: white;
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 8px 16px;
    text-decoration: none;
    color: #666;
    font-size: 0.9rem;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.back-button:hover {
    background: #f0f0f0;
    border-color: #2196f3;
    color: #2196f3;
}

.details-header h1 {
    font-size: 1.8rem;
    font-weight: 700;
    color: #1a1a1a;
    margin: 0;
}

.status-badge {
    padding: 8px 16px;
    border-radius: 30px;
    font-weight: 600;
    font-size: 0.9rem;
}

.info-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.info-card {
    background: white;
    border-radius: 16px;
    padding: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.info-icon {
    font-size: 1.8rem;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    border-radius: 12px;
}

.info-content {
    flex: 1;
}

.info-label {
    display: block;
    font-size: 0.75rem;
    color: #999;
    margin-bottom: 4px;
}

.info-value {
    font-weight: 600;
    color: #1a1a1a;
}

.specs-section {
    margin-bottom: 32px;
}

.specs-section h2 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #1a1a1a;
    margin-bottom: 20px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e0e0e0;
}

.specs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 20px;
}

.spec-card {
    background: white;
    border-radius: 20px;
    padding: 20px;
    display: flex;
    gap: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: transform 0.2s, box-shadow 0.2s;
}

.spec-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.1);
}

.spec-icon {
    font-size: 2rem;
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
    border-radius: 16px;
}

.spec-details {
    flex: 1;
}

.spec-title {
    font-size: 0.8rem;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
    display: block;
}

.spec-value {
    font-size: 1rem;
    font-weight: 600;
    color: #1a1a1a;
    margin-bottom: 4px;
    display: block;
}

.spec-sub {
    font-size: 0.75rem;
    color: #666;
    display: block;
}

.progress-wrapper {
    margin-top: 12px;
}

.progress-header {
    display: flex;
    justify-content: space-between;
    font-size: 0.7rem;
    color: #666;
    margin-bottom: 6px;
}

.progress-bar {
    background: #e0e0e0;
    border-radius: 10px;
    height: 6px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 10px;
    transition: width 0.3s ease;
}

.temp-info {
    font-size: 0.7rem;
    color: #666;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid #f0f0f0;
}

.stats-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    font-size: 0.85rem;
}

.stats-row span {
    color: #666;
}

.stats-row strong {
    color: #1a1a1a;
}

.history-section {
    background: white;
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.history-section h2 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #1a1a1a;
    margin-bottom: 20px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e0e0e0;
}

.chart-container {
    height: 350px;
    position: relative;
}

.no-data {
    text-align: center;
    padding: 48px;
    color: #999;
    background: #fafafa;
    border-radius: 16px;
}

/* Адаптивность */
@media (max-width: 768px) {
    .computer-details {
        padding: 16px;
    }
    
    .details-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .specs-grid {
        grid-template-columns: 1fr;
    }
    
    .spec-card {
        flex-direction: column;
        text-align: center;
    }
    
    .spec-icon {
        margin: 0 auto;
    }
    
    .progress-header {
        font-size: 0.65rem;
    }
    
    .chart-container {
        height: 250px;
    }
}
</style>