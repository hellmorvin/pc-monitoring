<div class="dashboard">
    <!-- Приветствие -->
    <div style="margin-bottom: 32px;">
        <h1 style="margin-bottom: 8px;">Панель управления</h1>
        <p style="color: var(--gray); font-size: 1.1rem;">Добро пожаловать, <?= htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['username']) ?>! Вот сводка по системе.</p>
    </div>

    <!-- Статистика -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--gradient-primary);">🖥️</div>
            <div class="stat-info">
                <span class="stat-label">Всего ПК</span>
                <span class="stat-number"><?= $stats['total_computers'] ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--gradient-success);">✅</div>
            <div class="stat-info">
                <span class="stat-label">Онлайн</span>
                <span class="stat-number online"><?= $stats['online_computers'] ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--gradient-info);">🏛️</div>
            <div class="stat-info">
                <span class="stat-label">Залы</span>
                <span class="stat-number"><?= $stats['total_halls'] ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--gradient-warning);">👥</div>
            <div class="stat-info">
                <span class="stat-label">Пользователи</span>
                <span class="stat-number"><?= $stats['total_users'] ?></span>
            </div>
        </div>
    </div>

    <!-- Быстрые действия -->
    <div style="background: white; border-radius: var(--border-radius-lg); padding: 32px; box-shadow: var(--shadow-md);">
        <h2 style="margin-bottom: 24px;">⚡ Быстрые действия</h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
            <a href="/admin/computers" class="btn btn-primary" style="display: flex; align-items: center; gap: 12px; padding: 20px; text-decoration: none;">
                <span style="font-size: 2rem;">➕</span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Добавить ПК</div>
                    <small>Новый компьютер в систему</small>
                </div>
            </a>
            
            <a href="/admin/halls" class="btn btn-success" style="display: flex; align-items: center; gap: 12px; padding: 20px; text-decoration: none;">
                <span style="font-size: 2rem;">🏛️</span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Управление залами</div>
                    <small>Добавить или редактировать</small>
                </div>
            </a>
            
            <a href="/admin/users" class="btn btn-warning" style="display: flex; align-items: center; gap: 12px; padding: 20px; text-decoration: none;">
                <span style="font-size: 2rem;">👥</span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Пользователи</div>
                    <small>Управление доступом</small>
                </div>
            </a>
            
            <a href="#" class="btn btn-outline" style="display: flex; align-items: center; gap: 12px; padding: 20px; text-decoration: none;" onclick="window.location.reload()">
                <span style="font-size: 2rem;">🔄</span>
                <div style="text-align: left;">
                    <div style="font-weight: 700; margin-bottom: 4px;">Обновить</div>
                    <small>Обновить данные</small>
                </div>
            </a>
        </div>
    </div>
    
    <!-- Последние события -->
    <div style="margin-top: 32px; background: white; border-radius: var(--border-radius-lg); padding: 32px; box-shadow: var(--shadow-md);">
        <h2 style="margin-bottom: 24px;">📋 Последние события</h2>
        
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; align-items: center; gap: 16px; padding: 16px; background: var(--light); border-radius: var(--border-radius-md);">
                <div style="width: 40px; height: 40px; background: var(--gradient-success); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">✅</div>
                <div>
                    <div style="font-weight: 600;">Система работает нормально</div>
                    <small style="color: var(--gray);">Все сервисы функционируют</small>
                </div>
                <div style="margin-left: auto; color: var(--gray);">только что</div>
            </div>
            
            <div style="display: flex; align-items: center; gap: 16px; padding: 16px; background: var(--light); border-radius: var(--border-radius-md);">
                <div style="width: 40px; height: 40px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">🖥️</div>
                <div>
                    <div style="font-weight: 600;"><?= $stats['online_computers'] ?> компьютеров онлайн</div>
                    <small style="color: var(--gray);">Активных устройств в сети</small>
                </div>
                <div style="margin-left: auto; color: var(--gray);">сейчас</div>
            </div>
        </div>
    </div>
</div>