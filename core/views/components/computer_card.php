<?php
$role = $role ?? ($_SESSION['user_role'] ?? 'operator');
$allHalls = $allHalls ?? ($halls ?? []);
$manualStatus = $computer['status'] ?? 'offline';
$lastPingAt = !empty($computer['last_seen']) ? strtotime((string)$computer['last_seen']) : false;
$isOnline = $lastPingAt !== false && (time() - $lastPingAt) >= 0 && (time() - $lastPingAt) < 60;
$realStatus = $isOnline ? 'online' : 'offline';

$cpuLoad = $isOnline ? (float)($computer['current_cpu'] ?? 0) : 0;
$ramPercent = 0;
if ($isOnline) {
    if (!empty($computer['current_ram_percent'])) {
        $ramPercent = (float)$computer['current_ram_percent'];
    } elseif (!empty($computer['current_ram']) && !empty($computer['ram_total'])) {
        $ramPercent = ((float)$computer['current_ram'] / (float)$computer['ram_total']) * 100;
    }
}
$diskPercent = 0;
if ($isOnline) {
    if (!empty($computer['current_disk_percent'])) {
        $diskPercent = (float)$computer['current_disk_percent'];
    } elseif (!empty($computer['current_disk']) && !empty($computer['disk_total'])) {
        $diskPercent = ((float)$computer['current_disk'] / (float)$computer['disk_total']) * 100;
    }
}

if ($manualStatus === 'maintenance') {
    $statusLabel = 'Ремонт';
    $statusKey = 'maintenance';
    $statusClass = 'maintenance';
} elseif ($manualStatus === 'rebooting') {
    $statusLabel = 'Перезагрузка';
    $statusKey = 'rebooting';
    $statusClass = 'rebooting';
} elseif ($realStatus === 'online') {
    $statusLabel = 'Онлайн';
    $statusKey = 'online';
    $statusClass = 'online';
} elseif ($realStatus === 'away') {
    $statusLabel = 'Нет связи';
    $statusKey = 'away';
    $statusClass = 'away';
} else {
    $statusLabel = 'Оффлайн';
    $statusKey = 'offline';
    $statusClass = 'offline';
}

$computerId = (int)$computer['id'];
$computerName = (string)($computer['name'] ?? '');
$computerIp = (string)($computer['ip_address'] ?? '');
$hasValidIp = filter_var($computerIp, FILTER_VALIDATE_IP) !== false;
$canRemoteConnect = $isOnline && $hasValidIp;

// Для всех ролей открываем отдельную страницу
$detailUrl = "/{$role}/viewComputer/{$computerId}";
?>
<div class="computer-product-card <?= htmlspecialchars($statusClass) ?>"
     data-computer-id="<?= $computerId ?>"
     data-computer-name="<?= htmlspecialchars(strtolower($computerName)) ?>"
     data-computer-ip="<?= htmlspecialchars(strtolower($computerIp)) ?>"
     data-computer-status="<?= htmlspecialchars($statusKey) ?>"
     data-computer-manual-status="<?= htmlspecialchars($manualStatus) ?>"
     data-computer-hall="<?= (int)($hall['id'] ?? $computer['hall_id'] ?? 0) ?>">
    <div class="product-card-top">
        <div class="product-status-badge <?= htmlspecialchars($statusClass) ?> computer-status">
            <?= htmlspecialchars($statusLabel) ?>
        </div>
        <?php if ($role === 'admin'): ?>
            <button class="menu-dots delete-btn" type="button" data-id="<?= $computerId ?>" data-name="<?= htmlspecialchars($computerName) ?>" title="Удалить">❌</button>
        <?php endif; ?>
    </div>

    <div class="product-card-body" onclick="location.href='<?= $detailUrl ?>'">
        <h3 class="product-name"><?= htmlspecialchars($computerName) ?></h3>

        <?php if (!empty($computer['cpu_model'])): ?>
            <p class="product-spec"><?= htmlspecialchars($computer['cpu_model']) ?></p>
        <?php endif; ?>

        <div class="product-meta">
            <div class="product-meta-item">
                <span class="meta-label">IP</span>
                <span class="meta-value"><?= $computerIp !== '' ? htmlspecialchars($computerIp) : '-' ?></span>
            </div>
            <div class="product-meta-item">
                <span class="meta-label">Активность</span>
                <span class="meta-value"><?= !empty($computer['last_seen']) ? date('H:i', strtotime($computer['last_seen'])) : '-' ?></span>
            </div>
        </div>

        <div class="product-metrics">
            <?php
            $metrics = [
                ['CPU', $cpuLoad, 'cpu'],
                ['RAM', $ramPercent, 'ram'],
                ['DISK', $diskPercent, 'disk'],
            ];
            foreach ($metrics as [$label, $value, $class]):
            ?>
                <div class="product-metric">
                    <div class="metric-header">
                        <span><?= $label ?></span>
                        <span><?= $isOnline ? round($value) . '%' : '-' ?></span>
                    </div>
                    <div class="metric-bar">
                        <?php
                            $pct = min(max((float)$value, 0), 100);
                            $bg = '#e0e0e0';
                            if ($class === 'cpu') {
                                if ($pct > 90) $bg = '#ef4444';
                                elseif ($pct > 70) $bg = '#f59e0b';
                                else $bg = '#2196f3';
                            } elseif ($class === 'ram') {
                                if ($pct > 90) $bg = '#ef4444';
                                elseif ($pct > 70) $bg = '#f59e0b';
                                else $bg = '#4caf50';
                            } elseif ($class === 'disk') {
                                if ($pct > 90) $bg = '#ef4444';
                                elseif ($pct > 70) $bg = '#f59e0b';
                                else $bg = '#ff9800';
                            }
                        ?>
                        <div class="metric-fill <?= $class ?>" style="width: <?= $pct ?>%; background: <?= $bg ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($isOnline && !empty($computer['cpu_temp'])): ?>
                <div class="product-metric">
                    <div class="metric-header">
                        <span>TEMP</span>
                        <span><?= round((float)$computer['cpu_temp']) ?>°C</span>
                    </div>
                    <div class="metric-bar">
                        <?php
                            $temp = min((float)$computer['cpu_temp'], 100);
                            $tempBg = $temp > 80 ? '#ef4444' : ($temp > 60 ? '#f59e0b' : '#3b82f6');
                        ?>
                        <div class="metric-fill temp" style="width: <?= $temp ?>%; background: <?= $tempBg ?>;"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="product-card-footer pc-card-actions" onclick="event.stopPropagation();">
        <button
            type="button"
            class="pc-card-btn pc-card-btn-primary remote-connect-btn"
            data-ip="<?= htmlspecialchars($computerIp) ?>"
            data-name="<?= htmlspecialchars($computerName) ?>"
            onclick="openRdpConnection(event, this)"
            <?= $canRemoteConnect ? '' : 'disabled' ?>
            title="<?= $canRemoteConnect ? 'Скачать RDP-файл' : 'Хост недоступен' ?>"
        >Подключиться</button>

        <form method="POST" action="/<?= htmlspecialchars($role) ?>/remoteCommand" class="remote-command-form">
            <input type="hidden" name="computer_id" value="<?= $computerId ?>">
            <input type="hidden" name="command" value="reboot">
            <button type="submit" class="pc-card-btn remote-command-btn" data-command="reboot">Перезагрузка</button>
        </form>

        <form method="POST" action="/<?= htmlspecialchars($role) ?>/remoteCommand" class="remote-command-form">
            <input type="hidden" name="computer_id" value="<?= $computerId ?>">
            <input type="hidden" name="command" value="shutdown">
            <button type="submit" class="pc-card-btn pc-card-btn-danger remote-command-btn" data-command="shutdown">Выключить</button>
        </form>

        <?php if ($role === 'admin' && !empty($allHalls)): ?>
            <form method="POST" action="/admin/moveComputer">
                <input type="hidden" name="computer_id" value="<?= $computerId ?>">
                <select name="hall_id" onchange="this.form.submit()" class="status-select-full">
                    <?php foreach ($allHalls as $moveHall): ?>
                        <option value="<?= (int)$moveHall['id'] ?>" <?= (int)$computer['hall_id'] === (int)$moveHall['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($moveHall['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>

        <form method="POST" action="/<?= htmlspecialchars($role) ?>/updateStatus">
            <input type="hidden" name="computer_id" value="<?= $computerId ?>">
            <select name="status" onchange="this.form.submit()" class="status-select-full">
                <option value="online" <?= $manualStatus === 'online' ? 'selected' : '' ?>>Онлайн</option>
                <option value="offline" <?= $manualStatus === 'offline' ? 'selected' : '' ?>>Оффлайн</option>
                <option value="rebooting" <?= $manualStatus === 'rebooting' ? 'selected' : '' ?>>Перезагрузка</option>
                <option value="maintenance" <?= $manualStatus === 'maintenance' ? 'selected' : '' ?>>Ремонт</option>
            </select>
        </form>
    </div>
</div>
<?php if (!defined('RDP_CONNECT_SCRIPT_RENDERED')): ?>
<?php define('RDP_CONNECT_SCRIPT_RENDERED', true); ?>
<script>
function isValidRemoteIp(ip) {
    const value = String(ip || '').trim();
    const ipv4 = /^(25[0-5]|2[0-4]\d|1?\d?\d)(\.(25[0-5]|2[0-4]\d|1?\d?\d)){3}$/;
    const ipv6 = /^([0-9a-f]{0,4}:){2,7}[0-9a-f]{0,4}$/i;
    return ipv4.test(value) || ipv6.test(value);
}

function downloadRdpFile(ip, name) {
    const safeName = String(name || 'computer').replace(/[^\w.-]+/g, '_') || 'computer';
    const rdpContent = [
        'full address:s:' + ip,
        'audiomode:i:0',
        'disable wallpaper:i:1',
        'prompt for credentials:i:1'
    ].join('\r\n') + '\r\n';
    const blob = new Blob([rdpContent], { type: 'application/x-rdp' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = safeName + '.rdp';
    document.body.appendChild(link);
    link.click();
    URL.revokeObjectURL(link.href);
    link.remove();
}

function openRdpConnection(event, button) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }

    if (!button || button.disabled) return;

    const ip = String(button.dataset.ip || '').trim();
    const name = String(button.dataset.name || 'computer').trim();
    if (!isValidRemoteIp(ip)) {
        alert('Некорректный IP адрес');
        return;
    }

    downloadRdpFile(ip, name);

    const protocolUrl = 'rdp://full%20address=s:' + encodeURIComponent(ip) + '&audiomode=i:0&disable%20wallpaper=i:1';
    const iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    iframe.src = protocolUrl;
    document.body.appendChild(iframe);
    window.setTimeout(function () {
        iframe.remove();
    }, 1000);
}
</script>
<?php endif; ?>
