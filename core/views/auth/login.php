<div class="auth-container">
    <div class="auth-card">
        <!-- Левая часть с градиентом -->
        <div class="auth-brand">
            <div class="brand-content">
                <div class="brand-icon">
                    <span class="icon-glow">🖥️</span>
                </div>
                <h1 class="brand-title">PC Monitoring</h1>
                <p class="brand-subtitle">Профессиональная система мониторинга</p>
                <div class="brand-features">
                    <div class="feature-item">
                        <span class="feature-icon">✅</span>
                        <span>Мониторинг в реальном времени</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">📊</span>
                        <span>Детальная статистика</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🔔</span>
                        <span>Умные уведомления</span>
                    </div>
                </div>
            </div>
            <div class="brand-decoration">
                <div class="decoration-circle"></div>
                <div class="decoration-circle"></div>
                <div class="decoration-circle"></div>
            </div>
        </div>
        
        <!-- Правая часть с формой входа -->
        <div class="auth-form">
            <div class="form-header">
                <h2 class="form-title">Добро пожаловать!</h2>
                <p class="form-subtitle">Войдите в систему для продолжения</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert-modern error">
                    <span class="alert-icon">⚠️</span>
                    <span class="alert-message"><?= $error ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="/auth/login" class="login-form">
                <div class="input-group">
                    <label class="input-label">
                        <span class="label-icon">👤</span>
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
                        <span class="label-icon">🔒</span>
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
                        <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" name="remember">
                        <span class="checkbox-custom"></span>
                        <span class="checkbox-label">Запомнить меня</span>
                    </label>
                    <a href="#" class="forgot-link">Забыли пароль?</a>
                </div>
                
                <button type="submit" class="auth-button">
                    <span>Войти в систему</span>
                    <span class="button-icon">→</span>
                </button>
            </form>
            
            <div class="demo-credentials">
                <p class="demo-title">Тестовые данные:</p>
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
/* Современные стили для авторизации */
.auth-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
    position: relative;
    overflow: hidden;
}

.auth-container::before {
    content: '';
    position: absolute;
    width: 2000px;
    height: 2000px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
    top: -1000px;
    right: -1000px;
    animation: rotate 30s linear infinite;
}

.auth-container::after {
    content: '';
    position: absolute;
    width: 1500px;
    height: 1500px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(255,255,255,0.05) 0%, rgba(255,255,255,0.02) 100%);
    bottom: -750px;
    left: -750px;
    animation: rotate 20s linear infinite reverse;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.auth-card {
    display: flex;
    width: 100%;
    max-width: 1100px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 40px;
    overflow: hidden;
    box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.3);
    position: relative;
    z-index: 1;
    animation: cardAppear 0.6s ease-out;
}

@keyframes cardAppear {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Левая часть */
.auth-brand {
    flex: 1;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 60px 40px;
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
}

.brand-content {
    position: relative;
    z-index: 2;
    color: white;
}

.brand-icon {
    font-size: 4rem;
    margin-bottom: 20px;
    position: relative;
    display: inline-block;
}

.icon-glow {
    display: inline-block;
    animation: float 3s ease-in-out infinite;
    filter: drop-shadow(0 0 20px rgba(255,255,255,0.5));
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.brand-title {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 15px;
    letter-spacing: -1px;
    line-height: 1.2;
}

.brand-subtitle {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 40px;
}

.brand-features {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.feature-item {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 1rem;
    opacity: 0.9;
}

.feature-icon {
    font-size: 1.2rem;
}

.brand-decoration {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    pointer-events: none;
}

.decoration-circle {
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
}

.decoration-circle:nth-child(1) {
    width: 300px;
    height: 300px;
    top: -150px;
    right: -150px;
}

.decoration-circle:nth-child(2) {
    width: 200px;
    height: 200px;
    bottom: -100px;
    left: -100px;
    background: rgba(255, 255, 255, 0.05);
}

.decoration-circle:nth-child(3) {
    width: 150px;
    height: 150px;
    bottom: 50px;
    right: 50px;
    background: rgba(255, 255, 255, 0.05);
}

/* Правая часть */
.auth-form {
    flex: 1;
    padding: 60px 50px;
    background: white;
}

.form-header {
    margin-bottom: 40px;
}

.form-title {
    font-size: 2rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 10px;
}

.form-subtitle {
    color: #64748b;
    font-size: 1rem;
}

/* Алерт */
.alert-modern {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    border-radius: 16px;
    margin-bottom: 30px;
    animation: slideIn 0.3s ease;
}

.alert-modern.error {
    background: #fef2f2;
    border: 1px solid #fee2e2;
    color: #991b1b;
}

@keyframes slideIn {
    from {
        transform: translateX(-20px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Форма */
.input-group {
    margin-bottom: 25px;
}

.input-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
    font-weight: 600;
    color: #475569;
    margin-bottom: 8px;
}

.label-icon {
    font-size: 1.1rem;
}

.input-wrapper {
    position: relative;
}

.form-input-modern {
    width: 100%;
    padding: 16px 20px;
    border: 2px solid #e2e8f0;
    border-radius: 16px;
    font-size: 1rem;
    transition: all 0.3s;
    background: #f8fafc;
}

.form-input-modern:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    background: white;
}

.form-input-modern::placeholder {
    color: #94a3b8;
}

.password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    color: #94a3b8;
    transition: color 0.2s;
}

.password-toggle:hover {
    color: #667eea;
}

/* Чекбокс */
.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.checkbox-container input {
    display: none;
}

.checkbox-custom {
    width: 20px;
    height: 20px;
    border: 2px solid #e2e8f0;
    border-radius: 6px;
    position: relative;
    transition: all 0.2s;
}

.checkbox-container input:checked + .checkbox-custom {
    background: #667eea;
    border-color: #667eea;
}

.checkbox-container input:checked + .checkbox-custom::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-size: 12px;
}

.checkbox-label {
    font-size: 0.95rem;
    color: #475569;
}

.forgot-link {
    color: #667eea;
    text-decoration: none;
    font-size: 0.95rem;
    font-weight: 500;
    transition: color 0.2s;
}

.forgot-link:hover {
    color: #764ba2;
    text-decoration: underline;
}

/* Кнопка входа */
.auth-button {
    width: 100%;
    padding: 18px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border: none;
    border-radius: 16px;
    color: white;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}

.auth-button::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.auth-button:hover::before {
    left: 100%;
}

.auth-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 30px -10px rgba(102, 126, 234, 0.5);
}

.button-icon {
    font-size: 1.2rem;
    transition: transform 0.2s;
}

.auth-button:hover .button-icon {
    transform: translateX(5px);
}

/* Тестовые данные */
.demo-credentials {
    margin-top: 40px;
    padding-top: 30px;
    border-top: 2px dashed #e2e8f0;
}

.demo-title {
    font-size: 0.9rem;
    color: #64748b;
    margin-bottom: 15px;
    text-align: center;
}

.credentials-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.credential-item {
    background: #f8fafc;
    padding: 12px;
    border-radius: 12px;
    text-align: center;
    border: 1px solid #e2e8f0;
    transition: all 0.2s;
}

.credential-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px -4px rgba(0, 0, 0, 0.1);
    border-color: #cbd5e1;
}

.cred-role {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-bottom: 8px;
}

.cred-role.admin {
    background: #fee2e2;
    color: #991b1b;
}

.cred-role.engineer {
    background: #ffedd5;
    color: #9a3412;
}

.cred-role.operator {
    background: #dbeafe;
    color: #1e40af;
}

.credential-item code {
    display: block;
    font-size: 0.85rem;
    color: #1e293b;
    background: white;
    padding: 4px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}

/* Адаптивность */
@media (max-width: 768px) {
    .auth-card {
        flex-direction: column;
    }
    
    .auth-brand {
        padding: 40px 30px;
    }
    
    .auth-form {
        padding: 40px 30px;
    }
    
    .credentials-grid {
        grid-template-columns: 1fr;
    }
    
    .brand-title {
        font-size: 2rem;
    }
}
</style>

<script>
function togglePassword() {
    const passwordInput = document.querySelector('input[name="password"]');
    const toggleBtn = document.querySelector('.password-toggle');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleBtn.textContent = '🔒';
    } else {
        passwordInput.type = 'password';
        toggleBtn.textContent = '👁️';
    }
}
</script>