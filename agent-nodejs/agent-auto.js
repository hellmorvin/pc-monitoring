const si = require('systeminformation');
const axios = require('axios');
const fs = require('fs');
const os = require('os');

const CONFIG_FILE = './config.json';
const API_KEY = 'pc-monitoring-secret-key-2024'; // Тот же ключ что в PHP

// Загружаем конфиг
let config;
try {
    config = JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));
} catch (error) {
    console.error('Ошибка загрузки config.json:', error.message);
    process.exit(1);
}

const colors = {
    reset: '\x1b[0m',
    green: '\x1b[32m',
    yellow: '\x1b[33m',
    red: '\x1b[31m',
    blue: '\x1b[34m',
    cyan: '\x1b[36m'
};

function log(message, type = 'info') {
    const timestamp = new Date().toLocaleTimeString();
    let color = colors.green;
    
    if (type === 'error') color = colors.red;
    if (type === 'warning') color = colors.yellow;
    if (type === 'success') color = colors.green;
    if (type === 'data') color = colors.cyan;
    
    console.log(`${color}[${timestamp}] [${type.toUpperCase()}] ${message}${colors.reset}`);
    
    const logMessage = `[${timestamp}] [${type.toUpperCase()}] ${message}\n`;
    fs.appendFileSync('agent.log', logMessage);
}

async function getSystemInfo() {
    try {
        // CPU информация
        const cpu = await si.currentLoad();
        const cpuLoad = cpu.currentLoad;
        
        // Температура CPU
        let cpuTemp = null;
        try {
            const temp = await si.cpuTemperature();
            if (temp.main) cpuTemp = temp.main;
        } catch (e) {}
        
        // RAM информация
        const mem = await si.mem();
        const ramTotal = mem.total / (1024 * 1024 * 1024);
        const ramUsed = (mem.total - mem.available) / (1024 * 1024 * 1024);
        const ramPercent = (ramUsed / ramTotal) * 100;
        
        // Диск информация
        const disk = await si.fsSize();
        let diskTotal = 0, diskUsed = 0;
        disk.forEach(d => {
            if (d.mount === 'C:' || d.mount === '/') {
                diskTotal = d.size / (1024 * 1024 * 1024);
                diskUsed = d.used / (1024 * 1024 * 1024);
            }
        });
        const diskPercent = (diskUsed / diskTotal) * 100;
        
        // Сеть
        const network = await si.networkStats();
        const networkSpeed = network[0] ? network[0].rx_sec / (1024 * 1024) : 0;
        
        // Процессы
        const processes = await si.processes();
        
        // Uptime
        const uptime = os.uptime();
        
        return {
            computer_id: config.computer_id,
            cpu_load: Math.round(cpuLoad * 100) / 100,
            cpu_temp: cpuTemp ? Math.round(cpuTemp) : null,
            ram_used: Math.round(ramUsed * 100) / 100,
            ram_total: Math.round(ramTotal * 100) / 100,
            ram_percent: Math.round(ramPercent * 100) / 100,
            disk_used: Math.round(diskUsed * 100) / 100,
            disk_total: Math.round(diskTotal * 100) / 100,
            disk_percent: Math.round(diskPercent * 100) / 100,
            network_speed: Math.round(networkSpeed * 100) / 100,
            processes: processes.all,
            uptime: uptime,
            status: cpuLoad > 95 ? 'rebooting' : 'online'
        };
    } catch (error) {
        log(`Ошибка сбора информации: ${error.message}`, 'error');
        return null;
    }
}

async function sendData(data) {
    try {
        log(`📊 Отправка данных на ${config.server_url}`, 'data');
        log(`📦 Данные: ${JSON.stringify(data)}`, 'data');
        
const response = await axios.post(`${config.server_url}/update-status`, data, {
    headers: { 
        'Content-Type': 'application/json', 
        'X-API-Key': API_KEY 
    },
    timeout: 5000
});
        
        log(`✅ Ответ сервера: ${JSON.stringify(response.data)}`, 'success');
        return true;
    } catch (error) {
        if (error.response) {
            log(`❌ Статус: ${error.response.status}`, 'error');
            log(`❌ Ответ: ${JSON.stringify(error.response.data)}`, 'error');
        } else if (error.request) {
            log(`❌ Нет ответа от сервера`, 'error');
        } else {
            log(`❌ Ошибка: ${error.message}`, 'error');
        }
    }
    return false;
}

function displayHeader() {
    console.clear();
    console.log(`${colors.cyan}╔════════════════════════════════════════════╗`);
    console.log(`║     PC MONITORING AGENT v3.0              ║`);
    console.log(`║     Компьютер: ${config.name} (ID: ${config.computer_id})     ║`);
    console.log(`║     Зал: ${config.hall}                     ║`);
    console.log(`║     Интервал: ${config.update_interval} сек                   ║`);
    console.log(`╚════════════════════════════════════════════╝${colors.reset}`);
    console.log('');
}

async function main() {
    displayHeader();
    log('🚀 Запуск агента мониторинга', 'info');
    log(`🌐 Сервер: ${config.server_url}`, 'info');
    log(`🔑 API Key: ${API_KEY}`, 'info');
    
    // Первый сбор данных
    log('📡 Первый сбор данных...', 'info');
    const data = await getSystemInfo();
    if (data) {
        await sendData(data);
    }
    
    // Периодический сбор
    setInterval(async () => {
        displayHeader();
        const data = await getSystemInfo();
        if (data) {
            await sendData(data);
        }
    }, config.update_interval * 1000);
}

process.on('SIGINT', () => {
    log('👋 Агент остановлен', 'info');
    process.exit(0);
});

main().catch(error => {
    log(`💥 Критическая ошибка: ${error.message}`, 'error');
    process.exit(1);
});