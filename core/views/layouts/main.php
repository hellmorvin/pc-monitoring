<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PC Monitoring System</title>
    <link rel="stylesheet" href="/public/css/white-minimal.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <div class="scanline-overlay"></div>
    <?php if (isset($_SESSION['user_id'])): ?>
    <!-- Гамбургер для мобильной версии -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Меню">
        <i class="fa-solid fa-bars"></i>
        <i class="fa-solid fa-xmark"></i>
    </button>
    <!-- Затемнённый фон при открытом меню -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <!-- Современный Header -->
    <header class="modern-header" id="sidebar">
        <div class="header-container">
            <div class="header-left">
                <a href="/" class="header-logo">
                    <span class="logo-text">PC Monitoring</span>
                </a>

                <nav class="header-nav">
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <a href="/admin/dashboard" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/dashboard') !== false ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="fa-solid fa-chart-line"></i></span>
                            <span>Дашборд</span>
                        </a>
                        <a href="/admin/computers" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/computers') !== false ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="fa-solid fa-desktop"></i></span>
                            <span>Компьютеры</span>
                        </a>
                        <a href="/admin/halls" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/halls') !== false ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="fa-solid fa-building"></i></span>
                            <span>Залы</span>
                        </a>
                        <a href="/admin/users" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/users') !== false ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="fa-solid fa-users"></i></span>
                            <span>Пользователи</span>
                        </a>
                    <?php elseif ($_SESSION['user_role'] === 'engineer'): ?>
                        <a href="/engineer/dashboard" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/engineer/dashboard') !== false ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                            <span>Дашборд</span>
                        </a>
                    <?php elseif ($_SESSION['user_role'] === 'operator'): ?>
                        <a href="/operator/dashboard" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/operator/dashboard') !== false ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="fa-solid fa-gauge-high"></i></span>
                            <span>Дашборд</span>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>

            <div class="header-right">
                <div class="header-user">

                    <span class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['username']) ?></span>
                    <span class="user-role">
                        <?php
                            $roles = [
                                'admin' => 'Админ',
                                'engineer' => 'Инженер',
                                'operator' => 'Оператор'
                            ];
                            echo $roles[$_SESSION['user_role']] ?? $_SESSION['user_role'];
                        ?>
                    </span>
                </div>

                <a href="/notifications" class="header-notifications-link" title="Уведомления">
                    <span class="nav-icon"><i class="fa-regular fa-bell"></i></span>
                    <span id="notifications-count" class="notif-count" style="display:none;">0</span>
                </a>

                <a href="/auth/logout" class="header-logout" title="Выйти">
                    <span><i class="fa-solid fa-right-from-bracket"></i></span>
                </a>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <main class="main-container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success">
                <span class="alert-icon">✓</span>
                <span class="alert-message"><?= $_SESSION['success'] ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">×</button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <span class="alert-icon">✕</span>
                <span class="alert-message"><?= $_SESSION['error'] ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">×</button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php 
        if (isset($view)) {
            $viewFile = __DIR__ . '/../' . $view . '.php';
            if (file_exists($viewFile)) {
                include $viewFile;
            } else {
                echo "<p style='color: red'>View file not found: $viewFile</p>";
            }
        }
        ?>
    </main>
    <footer>
        PC Monitoring · automated mode
    </footer>

    <script>
        (function () {
            const rawBase = <?= json_encode(rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/.')) ?>;
            window.APP_BASE = rawBase === '/' ? '' : (rawBase || '');
            window.buildApiUrl = function (path) {
                const cleanPath = String(path || '').replace(/^\/+/, '');
                const prefix = window.APP_BASE + '/index.php?url=api';
                return cleanPath ? (prefix + '/' + cleanPath) : prefix;
            };
        })();

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!form.classList || !form.classList.contains('remote-command-form')) {
                return;
            }
            const command = form.querySelector('input[name="command"]')?.value || '';
            const message = command === 'shutdown'
                ? 'Выключить выбранный компьютер?'
                : 'Перезагрузить выбранный компьютер?';
            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="/public/js/notifications.js?v=<?= time() ?>"></script>
    <script src="/public/js/api.js?v=<?= time() ?>"></script>
    <script>
        // Гамбургер-меню для мобильной версии
        (function() {
            const hamburger = document.getElementById('hamburgerBtn');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            function toggleSidebar() {
                if (!hamburger || !sidebar) return;
                const isOpen = sidebar.classList.toggle('open');
                hamburger.classList.toggle('open', isOpen);
                if (overlay) overlay.classList.toggle('show', isOpen);
            }

            function closeSidebar() {
                if (!sidebar) return;
                sidebar.classList.remove('open');
                if (hamburger) hamburger.classList.remove('open');
                if (overlay) overlay.classList.remove('show');
            }

            if (hamburger) hamburger.addEventListener('click', toggleSidebar);
            if (overlay) overlay.addEventListener('click', closeSidebar);

            if (sidebar) {
                sidebar.querySelectorAll('a').forEach(function(link) {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 768) closeSidebar();
                    });
                });
            }
    })();
</script>
</body>
</html>
