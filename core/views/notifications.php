<div class="notifications-page">
    <div class="page-header" style="margin-bottom: 28px;">
        <div>
            <h1 class="page-title" style="color: var(--text); font-size: 1.8rem; font-weight: 800; margin: 0 0 6px;">
                <i class="fa-regular fa-bell" style="color: var(--primary); margin-right: 10px;"></i>Уведомления
            </h1>
            <p class="page-description" style="color: var(--muted); margin: 0;">Системные уведомления и события</p>
        </div>
    </div>

    <div class="filters-bar" style="margin-bottom: 24px;">
        <div class="filters-row" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div class="filter-group">
                <label class="form-label">Фильтр по ПК</label>
                <input id="filter-computer" type="text" class="form-input" placeholder="ID компьютера" style="min-width: 160px;">
            </div>
            <div class="filter-group">
                <label class="form-label">Тип</label>
                <input id="filter-type" type="text" class="form-input" placeholder="cpu_high, ram_high, disk_low, screenshot" style="min-width: 220px;">
            </div>
            <button id="filter-btn" class="btn btn-primary" style="min-height: 44px;">Применить</button>
        </div>
    </div>

    <div id="notifications-list" class="notifications-list" style="display: flex; flex-direction: column; gap: 10px;"></div>
</div>

<script>
async function loadNotifications() {
    const comp = document.getElementById('filter-computer').value.trim();
    const type = document.getElementById('filter-type').value.trim();
    let url = window.buildApiUrl('notifications');
    const params = [];
    if (comp) params.push('computer_id=' + encodeURIComponent(comp));
    if (type) params.push('type=' + encodeURIComponent(type));
    if (params.length) url += '?' + params.join('&');
    const res = await fetch(url);
    const data = await res.json();
    const list = document.getElementById('notifications-list');
    list.innerHTML = '';
    if (!data || !data.success) {
        list.innerHTML = '<div class="empty-state"><i class="fa-solid fa-circle-exclamation"></i>Ошибка получения уведомлений</div>';
        return;
    }
    if (data.notifications.length === 0) {
        list.innerHTML = '<div class="empty-state"><i class="fa-regular fa-bell-slash"></i>Уведомлений не найдено</div>';
        return;
    }
    for (const n of data.notifications) {
        const el = document.createElement('div');
        el.className = 'notification-item unread';

        var icon = 'fa-bell';
        var color = 'primary';
        if (n.type && n.type.indexOf('cpu') !== -1) { icon = 'fa-microchip'; color = 'warning'; }
        else if (n.type && n.type.indexOf('ram') !== -1) { icon = 'fa-memory'; color = 'warning'; }
        else if (n.type && n.type.indexOf('disk') !== -1) { icon = 'fa-hard-drive'; color = 'danger'; }
        else if (n.type && n.type.indexOf('screenshot') !== -1) { icon = 'fa-camera'; color = 'primary'; }

        el.innerHTML =
            '<div class="notification-icon" style="color: var(--' + color + ');"><i class="fa-solid ' + icon + '"></i></div>' +
            '<div class="notification-content">' +
                '<div class="notification-title">' + (n.type || 'Уведомление') + (n.computer_id ? ' — ПК #' + n.computer_id : '') + '</div>' +
                '<div class="notification-text">' + (n.message || '') + '</div>' +
            '</div>' +
            '<div class="notification-time">' + (n.created_at || '') + '</div>';
        list.appendChild(el);
    }
}

document.getElementById('filter-btn').addEventListener('click', loadNotifications);
loadNotifications();
</script>
