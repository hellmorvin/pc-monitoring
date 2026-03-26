<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PC Monitoring System</title>
    <link rel="stylesheet" href="/public/css/style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <!-- Современный Header -->
    <header class="modern-header">
        <div class="header-container">
            <div class="header-left">
                <a href="/" class="header-logo">
                    <div class="logo-icon">🖥️</div>
                    <span class="logo-text">PC Monitoring</span>
                </a>
                
                <nav class="header-nav">
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <a href="/admin/dashboard" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/dashboard') !== false ? 'active' : '' ?>">
                            <span class="nav-icon">📊</span>
                            <span>Дашборд</span>
                        </a>
                        <a href="/admin/computers" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/computers') !== false ? 'active' : '' ?>">
                            <span class="nav-icon">🖥️</span>
                            <span>Компьютеры</span>
                        </a>
                        <a href="/admin/halls" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/halls') !== false ? 'active' : '' ?>">
                            <span class="nav-icon">🏛️</span>
                            <span>Залы</span>
                        </a>
                        <a href="/admin/users" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/users') !== false ? 'active' : '' ?>">
                            <span class="nav-icon">👥</span>
                            <span>Пользователи</span>
                        </a>
                    <?php elseif ($_SESSION['user_role'] === 'engineer'): ?>
                        <a href="/engineer/dashboard" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/engineer/dashboard') !== false ? 'active' : '' ?>">
                            <span class="nav-icon">📊</span>
                            <span>Дашборд</span>
                        </a>
                    <?php elseif ($_SESSION['user_role'] === 'operator'): ?>
                        <a href="/operator/dashboard" class="header-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/operator/dashboard') !== false ? 'active' : '' ?>">
                            <span class="nav-icon">📊</span>
                            <span>Дашборд</span>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
            
            <div class="header-right">
                <div class="header-user">
                    <div class="user-avatar">
                        <?= substr($_SESSION['user_name'] ?? $_SESSION['username'], 0, 1) ?>
                    </div>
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
                
                <a href="/auth/logout" class="header-logout" title="Выйти">
                    <span class="nav-icon">🚪</span>
                </a>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <main class="main-container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success">
                <span class="alert-icon">✅</span>
                <span class="alert-message"><?= $_SESSION['success'] ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">×</button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <span class="alert-icon">❌</span>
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="/public/js/api.js?v=<?= time() ?>"></script>
</body>
</html>