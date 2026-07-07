<div class="dashboard">
    <!-- Приветствие -->
    <div style="margin-bottom: 32px;">
        <h1 style="margin-bottom: 8px; color: var(--text);">Панель управления</h1>
        <p style="color: var(--muted); font-size: 1.1rem;">Добро пожаловать, <?= htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['username']) ?>! Вот сводка по системе.</p>
    </div>

    <!-- Статистика -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Всего ПК</span>
                <span class="stat-number"><?= $stats['total_computers'] ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Онлайн</span>
                <span class="stat-number online"><?= $stats['online_computers'] ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Залы</span>
                <span class="stat-number"><?= $stats['total_halls'] ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Пользователи</span>
                <span class="stat-number"><?= $stats['total_users'] ?></span>
            </div>
        </div>
    </div>

    <!-- Быстрые действия -->
    <div class="quick-actions-section">
        <h2><i class="fa-solid fa-bolt"></i> Быстрые действия</h2>
        
        <div class="quick-actions-grid">
            <a href="/admin/computers" class="btn btn-primary quick-action-card">
                <span style="font-size: 2rem;"><i class="fa-solid fa-desktop"></i></span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Добавить ПК</div>
                    <small>Новый компьютер в систему</small>
                </div>
            </a>
            
            <a href="/admin/halls" class="btn btn-success quick-action-card">
                <span style="font-size: 2rem;"><i class="fa-solid fa-building"></i></span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Управление залами</div>
                    <small>Добавить или редактировать</small>
                </div>
            </a>
            
            <a href="/admin/users" class="btn btn-warning quick-action-card">
                <span style="font-size: 2rem;"><i class="fa-solid fa-users"></i></span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Пользователи</div>
                    <small>Управление доступом</small>
                </div>
            </a>
            
            <a href="#" class="btn btn-outline quick-action-card" onclick="window.location.reload()">
                <span style="font-size: 2rem;"><i class="fa-solid fa-arrows-rotate"></i></span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Обновить</div>
                    <small>Обновить данные</small>
                </div>
            </a>
        </div>
    </div>
    
    <!-- Последние события -->
    <div class="recent-events-section">
        <h2><i class="fa-solid fa-clock-rotate-left"></i> Последние события</h2>
        
        <div class="events-list">
            <?php
            $events = [];

            // Событие: система работает
            $events[] = [
                'icon' => 'fa-shield-halved',
                'color' => 'success',
                'title' => 'Система работает нормально',
                'desc' => 'Все сервисы функционируют',
                'time' => 'только что'
            ];

            // Событие: онлайн ПК
            if ($stats['online_computers'] > 0) {
                $events[] = [
                    'icon' => 'fa-desktop',
                    'color' => 'primary',
                    'title' => $stats['online_computers'] . ' компьютеров онлайн',
                    'desc' => 'Активных устройств в сети',
                    'time' => 'сейчас'
                ];
            }

            // Событие: оффлайн ПК
            $offlineCount = $stats['total_computers'] - $stats['online_computers'];
            if ($offlineCount > 0) {
                $events[] = [
                    'icon' => 'fa-triangle-exclamation',
                    'color' => 'warning',
                    'title' => $offlineCount . ' компьютеров оффлайн',
                    'desc' => 'Требуют внимания',
                    'time' => 'сейчас'
                ];
            }

            // Событие: залы
            if ($stats['total_halls'] > 0) {
                $events[] = [
                    'icon' => 'fa-building',
                    'color' => 'primary',
                    'title' => $stats['total_halls'] . ' залов настроено',
                    'desc' => 'Активных зон мониторинга',
                    'time' => 'сегодня'
                ];
            }

            // Событие: пользователи
            if ($stats['total_users'] > 0) {
                $events[] = [
                    'icon' => 'fa-users',
                    'color' => 'success',
                    'title' => $stats['total_users'] . ' пользователей в системе',
                    'desc' => 'Активные учётные записи',
                    'time' => 'сегодня'
                ];
            }

            foreach ($events as $event):
            ?>
            <div class="event-item event-<?= $event['color'] ?>">
                <div class="event-icon">
                    <i class="fa-solid <?= $event['icon'] ?>"></i>
                </div>
                <div class="event-content">
                    <div class="event-title"><?= $event['title'] ?></div>
                    <div class="event-desc"><?= $event['desc'] ?></div>
                </div>
                <div class="event-time"><?= $event['time'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<script>
async function refreshOpsHealth() {
    const apiStatusEl = document.getElementById('opsApiStatus');
    const onlineEl = document.getElementById('opsOnlineAgents');
    const staleEl = document.getElementById('opsStaleAgents');
    const lastSampleEl = document.getElementById('opsLastSample');
    const hintEl = document.getElementById('opsHint');

    try {
        const [healthRes, opsRes] = await Promise.all([
            fetch(window.buildApiUrl('health')),
            fetch(window.buildApiUrl('ops'))
        ]);
        const health = await healthRes.json();
        const ops = await opsRes.json();

        if (health.success) {
            apiStatusEl.textContent = ' OK';
            apiStatusEl.style.color = '#2e7d32';
        } else {
            apiStatusEl.textContent = '❌ Error';
            apiStatusEl.style.color = '#c62828';
        }

        if (ops.success && ops.ops) {
            onlineEl.textContent = `${ops.ops.online_agents} / ${ops.ops.total_agents}`;
            staleEl.textContent = `${ops.ops.stale_agents}`;
            staleEl.style.color = ops.ops.stale_agents > 0 ? '#c62828' : '#2e7d32';
            if (ops.ops.last_sample_at) {
                const d = new Date(ops.ops.last_sample_at);
                lastSampleEl.textContent = `${d.toLocaleTimeString()} (${ops.ops.last_sample_age_sec ?? 0}с назад)`;
            } else {
                lastSampleEl.textContent = 'Нет данных';
            }
            hintEl.textContent = `Never seen: ${ops.ops.never_seen_agents}`;
        } else {
            onlineEl.textContent = '—';
            staleEl.textContent = '—';
            lastSampleEl.textContent = '—';
        }
    } catch (e) {
        apiStatusEl.textContent = '❌ Недоступен';
        apiStatusEl.style.color = '#c62828';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    refreshOpsHealth();
    setInterval(refreshOpsHealth, 15000);
});
</script>