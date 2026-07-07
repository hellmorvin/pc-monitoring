// API клиент для работы с сервером
const API = {
    baseUrl: (typeof window.buildApiUrl === 'function')
        ? window.buildApiUrl('')
        : '/index.php?url=api',
    
    // Обновить статус компьютера (для агента)
    async updateComputerStatus(data) {
        try {
            const response = await fetch(this.baseUrl + '/update-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return null;
        }
    },
    
    // Получить данные компьютера
    async getComputerData(computerId) {
        try {
            const response = await fetch(this.baseUrl + '/computer/' + computerId);
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return null;
        }
    },
    
    // Получить историю компьютера
    async getComputerHistory(computerId) {
        try {
            const response = await fetch(this.baseUrl + '/history/' + computerId);
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return null;
        }
    },
    
    // Получить все залы с компьютерами
    async getHallsWithComputers() {
        try {
            const response = await fetch(this.baseUrl + '/halls');
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return null;
        }
    },
    
    // Получить статистику
    async getStats() {
        try {
            const response = await fetch(this.baseUrl + '/stats');
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return null;
        }
    }
};

// Автоматическое обновление данных на странице
if (document.querySelector('.auto-refresh')) {
    setInterval(async () => {
        const data = await API.getHallsWithComputers();
        if (data && data.success) {
            updateComputersDisplay(data.halls);
        }
    }, 10000);
}

// Функция обновления отображения компьютеров
function updateComputersDisplay(halls) {
    console.log('Data updated:', halls);
    // Здесь можно добавить логику обновления DOM
}

// Форматирование байт в человекочитаемый вид
function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

// Форматирование процентов
function formatPercentage(value) {
    return Math.round(value) + '%';
}

// Форматирование времени
function formatUptime(seconds) {
    if (!seconds) return 'N/A';
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    return hours + 'ч ' + minutes + 'м';
}