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

// Определяем статус строго по lastPing/last_seen: свежее 60 секунд = онлайн.
$lastPingAt = !empty($computer['last_seen']) ? strtotime((string)$computer['last_seen']) : false;
$isOnline = $lastPingAt !== false && (time() - $lastPingAt) >= 0 && (time() - $lastPingAt) < 60;
$realStatus = $isOnline ? 'online' : 'offline';
$statusColor = $isOnline ? '#2e7d32' : '#c62828';
$statusBg = $isOnline ? '#e8f5e9' : '#ffebee';
$statusText = $isOnline ? '🟢 Онлайн' : '⚪ Оффлайн';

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
    // Разворачиваем данные: новые слева, старые справа
    const labels = history.map(item => {
        const date = new Date(item.created_at);
        return date.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
    }).reverse();

    const cpuData = history.map(item => item.cpu_load || 0).reverse();
    const ramData = history.map(item => {
        if (item.ram_percent) return item.ram_percent;
        if (item.ram_used && item.ram_total && item.ram_total > 0) {
            return (item.ram_used / item.ram_total * 100).toFixed(1);
        }
        return 0;
    }).reverse();
    
    new Chart(ctx, {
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
                    fill: true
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
                        boxWidth: 8,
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
                        font: { size: 12 },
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
                        font: { size: 12 },
                        color: '#b0b8c8'
                    },
                    ticks: {
                        maxRotation: 45,
                        minRotation: 45,
                        autoSkip: true,
                        maxTicksLimit: 10,
                        color: '#b0b8c8'
                    }
                }
            }
        }
    });
} else {
    document.querySelector('.history-section').innerHTML = '<h2>История загрузки</h2><div class="no-data">📊 Нет данных для отображения</div>';
}
</script>

