<div class="auth-container">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="brand-content">
                <h1 class="brand-title">PC Monitoring <span class="brand-version">v.2.0</span></h1>
                <p class="brand-subtitle">Профессиональная система мониторинга</p>
                <div class="brand-features">
                    <div class="feature-item">
                        <span>Мониторинг в реальном времени</span>
                    </div>
                    <div class="feature-item">
                        <span>Детальная статистика</span>
                    </div>
                    <div class="feature-item">
                        <span>Умные уведомления</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="auth-form">
            <div class="form-header">
                <h2 class="form-title">Добро пожаловать</h2>
                <p class="form-subtitle">Войдите в систему для продолжения</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert-modern error">
                    <span class="alert-icon">!</span>
                    <span class="alert-message"><?= $error ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="/auth/login" class="login-form">
                <div class="input-group">
                    <label class="input-label">
                        Логин
                    </label>
                    <div class="input-wrapper">
                        <input
                            type="text"
                            name="username"
                            class="form-input-modern"
                            placeholder="Введите логин"
                            required
                            autocomplete="off"
                        >
                    </div>
                </div>

                <div class="input-group">
                    <label class="input-label">
                        Пароль
                    </label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            name="password"
                            class="form-input-modern"
                            placeholder="Введите пароль"
                            required
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword()">○</button>
                    </div>
                </div>

                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" name="remember">
                        <span class="checkbox-custom"></span>
                        <span class="checkbox-label">Запомнить меня</span>
                    </label>
                </div>

                <button type="submit" class="auth-button">
                    <span>Войти в систему</span>
                    <span class="button-icon">→</span>
                </button>
            </form>

            <div class="demo-credentials">
                <p class="demo-title">Тестовые данные для входа</p>
                <div class="credentials-grid">
                    <div class="credential-item">
                        <span class="cred-role admin">Админ</span>
                        <code>admin / 123456</code>
                    </div>
                    <div class="credential-item">
                        <span class="cred-role engineer">Инженер</span>
                        <code>engineer / 123456</code>
                    </div>
                    <div class="credential-item">
                        <span class="cred-role operator">Оператор</span>
                        <code>operator / 123456</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
/* Стили страницы входа вынесены в /public/css/white-minimal.css */
</style>
<script>
function togglePassword() {
    const passwordInput = document.querySelector('input[name="password"]');
    const toggleBtn = document.querySelector('.password-toggle');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleBtn.textContent = '●';
    } else {
        passwordInput.type = 'password';
        toggleBtn.textContent = '○';
    }
}

// Добавляем индикатор загрузки при отправке формы
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.querySelector('.login-form');
    const submitButton = document.querySelector('.auth-button');
    
    if (loginForm && submitButton) {
        loginForm.addEventListener('submit', function(e) {
            // Сохраняем оригинальный текст кнопки
            const originalText = submitButton.innerHTML;
            
            // Блокируем кнопку и показываем загрузку
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="loading-spinner"></span> <span>Вход...</span>';
            
            // Восстанавливаем кнопку, если что-то пошло не так (через 10 секунд)
            setTimeout(function() {
                if (submitButton.disabled) {
                    submitButton.disabled = false;
                    submitButton.innerHTML = originalText;
                }
            }, 10000);
        });
    }
});

// Авто-скрытие алерта через 5 секунд
setTimeout(function() {
    const alert = document.querySelector('.alert-modern');
    if (alert) {
        alert.style.transition = 'opacity 0.5s ease-out';
        alert.style.opacity = '0';
        setTimeout(function() {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 500);
    }
}, 5000);
</script>