// Notifications polling + simple toasts
(function(){
    const API_BASE = (typeof window.buildApiUrl === 'function') ? window.buildApiUrl('') : '/index.php?url=api';

    async function fetchNotifications() {
        try {
            const res = await fetch(window.buildApiUrl('notifications'));
            const data = await res.json();
            if (data && data.success && Array.isArray(data.notifications)) {
                const unread = data.notifications.filter(n => n.is_read == 0);
                updateBadge(unread.length);
                // Show recent unread as toasts
                unread.slice(0,3).forEach(n => showToast(n.message));
            }
        } catch (e) {
            // ignore
        }
    }

    function updateBadge(count) {
        const el = document.getElementById('notifications-count');
        if (!el) return;
        if (count > 0) {
            el.style.display = 'inline-block';
            el.textContent = count;
        } else {
            el.style.display = 'none';
        }
    }

    function showToast(message) {
        const containerId = 'toast-container';
        let container = document.getElementById(containerId);
        if (!container) {
            container = document.createElement('div');
            container.id = containerId;
            container.style.position = 'fixed';
            container.style.right = '12px';
            container.style.bottom = '12px';
            container.style.zIndex = 99999;
            document.body.appendChild(container);
        }
        const t = document.createElement('div');
        t.className = 'toast-item';
        t.style.background = '#333';
        t.style.color = '#fff';
        t.style.padding = '10px 14px';
        t.style.marginTop = '8px';
        t.style.borderRadius = '6px';
        t.style.boxShadow = '0 6px 16px rgba(0,0,0,0.2)';
        t.textContent = message;
        container.appendChild(t);
        setTimeout(() => {
            t.style.opacity = '0';
            setTimeout(() => t.remove(), 500);
        }, 6000);
    }

    // Start polling
    setInterval(fetchNotifications, 8000);
    // Initial fetch
    fetchNotifications();

    // Intercept screenshot form submissions: queue screenshot and poll for result
    document.addEventListener('submit', function(ev){
        const form = ev.target;
        if (!form.classList || !form.classList.contains('screenshot-form')) return;
        ev.preventDefault();
        const formData = new FormData(form);
        // Submit via normal POST to queue the command
        fetch(form.action, { method: 'POST', body: formData, credentials: 'same-origin' })
            .then(() => {
                showToast('Команда скриншот отправлена. Ожидание...');
                const computerId = formData.get('computer_id');
                // Poll for latest screenshot
                const start = Date.now();
                const poll = setInterval(async () => {
                    try {
                        const res = await fetch(window.buildApiUrl('screenshots') + '/' + computerId);
                        const data = await res.json();
                        if (data && data.success && data.image_base64) {
                            clearInterval(poll);
                            showImageModal(data.image_base64, data.filename || 'screenshot.jpg');
                            return;
                        }
                    } catch (e) {}
                    if (Date.now() - start > 60000) {
                        clearInterval(poll);
                        showToast('Таймаут ожидания скриншота');
                    }
                }, 3000);
            }).catch(() => showToast('Не удалось отправить команду'));
    });

    function showImageModal(base64, filename) {
        const overlay = document.createElement('div');
        overlay.style.position = 'fixed';
        overlay.style.left = 0;
        overlay.style.top = 0;
        overlay.style.right = 0;
        overlay.style.bottom = 0;
        overlay.style.background = 'rgba(0,0,0,0.6)';
        overlay.style.zIndex = 99999;
        overlay.onclick = () => overlay.remove();

        const img = document.createElement('img');
        img.src = 'data:image/jpeg;base64,' + base64;
        img.style.maxWidth = '90%';
        img.style.maxHeight = '90%';
        img.style.display = 'block';
        img.style.margin = '5% auto';
        overlay.appendChild(img);
        document.body.appendChild(overlay);
    }
})();
