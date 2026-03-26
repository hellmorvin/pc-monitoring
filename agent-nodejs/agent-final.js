const si = require('systeminformation');
const axios = require('axios');
const fs = require('fs');
const os = require('os');

const CONFIG_FILE = './config.json';
const LOG_FILE = './agent.log';
const API_KEY = 'pc-monitoring-secret-key-2024';

// Загрузка конфига
let config = {
    server_url: 'http://pc-monitoring12/api',
    hall_id: 1,
    hall_name: 'Общий зал',
    update_interval: 10,
    name: os.hostname(),
    auto_register: true
};

try {
    if (fs.existsSync(CONFIG_FILE)) {
        const fileConfig = JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));
        config = { ...config, ...fileConfig };
    } else {
        fs.writeFileSync(CONFIG_FILE, JSON.stringify(config, null, 2));
    }
} catch (error) {
    console.log('⚠️ Ошибка загрузки config:', error.message);
}

// Получение MAC адреса (исправлено)
async function getMacAddress() {
    try {
        const networkInterfaces = os.networkInterfaces();
        for (const name of Object.keys(networkInterfaces)) {
            for (const iface of networkInterfaces[name]) {
                if (!iface.internal && iface.mac !== '00:00:00:00:00:00') {
                    return iface.mac;
                }
            }
        }
    } catch (error) {
        console.log('⚠️ Ошибка получения MAC:', error.message);
    }
    return '00:00:00:00:00:00';
}

// Получение IP (исправлено)
async function getLocalIp() {
    try {
        const networkInterfaces = os.networkInterfaces();
        for (const name of Object.keys(networkInterfaces)) {
            for (const iface of networkInterfaces[name]) {
                if (!iface.internal && iface.family === 'IPv4') {
                    return iface.address;
                }
            }
        }
    } catch (error) {
        console.log('⚠️ Ошибка получения IP:', error.message);
    }
    return '0.0.0.0';
}

// Регистрация компьютера
async function registerComputer() {
    try {
        const hostname = os.hostname();
        const mac = await getMacAddress();
        const ip = await getLocalIp();
        
        console.log(`🔑 Регистрация: ${hostname} (${ip}) MAC: ${mac}`);
        
        const response = await axios.post(`${config.server_url}/register`, {
            hostname: hostname,
            mac: mac,
            name: config.name || hostname,
            hall_id: config.hall_id,
            ip: ip
        }, {
            headers: { 
                'Content-Type': 'application/json', 
                'X-API-Key': API_KEY 
            },
            timeout: 5000
        });
        
        if (response.data.success && response.data.computer_id) {
            config.computer_id = response.data.computer_id;
            
            // Если сервер вернул имя в формате ПК-XX, обновляем локальное имя
            if (response.data.computer && response.data.computer.name) {
                config.name = response.data.computer.name;
            }
            
            fs.writeFileSync(CONFIG_FILE, JSON.stringify(config, null, 2));
            console.log(`✅ Регистрация успешна! ID: ${config.computer_id}, Имя: ${config.name}`);
            return true;
        } else {
            console.log(`❌ Ошибка регистрации: ${response.data.error || 'Unknown'}`);
        }
    } catch (error) {
        console.log(`❌ Ошибка регистрации: ${error.message}`);
        if (error.response) {
            console.log(`   Ответ сервера:`, error.response.data);
        }
    }
    return false;
}

async function getSystemInfo() {
    try {
        // CPU информация
        const cpu = await si.currentLoad();
        const cpuInfo = await si.cpu();
        
        // RAM информация
        const mem = await si.mem();
        let memLayout = [];
        try {
            memLayout = await si.memLayout();
        } catch (e) {}
        
        // Диск информация
        const disk = await si.fsSize();
        let diskLayout = [];
        try {
            diskLayout = await si.diskLayout();
        } catch (e) {}
        
        // GPU информация (ИСПРАВЛЕНО)
        let gpuName = null, gpuLoad = null, gpuTemp = null, gpuMemory = null;
        try {
            const graphics = await si.graphics();
            
            if (graphics && graphics.controllers && graphics.controllers.length > 0) {
                // Фильтруем виртуальные устройства
                const realGpus = graphics.controllers.filter(gpu => 
                    gpu.model && 
                    !gpu.model.toLowerCase().includes('idd') && 
                    !gpu.model.toLowerCase().includes('virtual') &&
                    !gpu.model.toLowerCase().includes('remote') &&
                    !gpu.model.toLowerCase().includes('mirror')
                );
                
                // Если есть реальные видеокарты - берем первую
                if (realGpus.length > 0) {
                    const mainGpu = realGpus[0];
                    gpuName = mainGpu.model || mainGpu.name;
                    gpuLoad = mainGpu.utilizationGpu || 0;
                    
                    if (mainGpu.memoryTotal) {
                        gpuMemory = (mainGpu.memoryTotal / (1024 * 1024)).toFixed(0);
                    }
                    
                    console.log(`🎮 Обнаружена видеокарта: ${gpuName}`);
                } else {
                    // Если не нашли реальных - логируем все найденные
                    console.log('⚠️ Найдены только виртуальные GPU:', 
                        graphics.controllers.map(g => g.model).join(', '));
                }
            }
        } catch (e) {
            console.log('⚠️ Ошибка получения GPU:', e.message);
        }
        
        // Системная информация
        let system = null;
        try {
            system = await si.system();
        } catch (e) {}
        
        // OS информация
        let osInfo = null;
        try {
            osInfo = await si.osInfo();
        } catch (e) {}
        
        // Температура
        let temp = null;
        try {
            temp = await si.cpuTemperature();
        } catch (e) {}
        
        // Процессы
        let processes = null;
        try {
            processes = await si.processes();
        } catch (e) {}
        
        // Сеть
        let network = [];
        try {
            network = await si.networkStats();
        } catch (e) {}
        
        // Расчет RAM
        const ramTotal = mem.total / (1024 * 1024 * 1024);
        const ramUsed = (mem.total - mem.available) / (1024 * 1024 * 1024);
        const ramPercent = (ramUsed / ramTotal) * 100;
        
        // Получаем RAM тип и скорость
        let ramType = null, ramSpeed = null;
        if (memLayout && memLayout.length > 0) {
            ramType = memLayout[0].type || null;
            ramSpeed = memLayout[0].clockSpeed || null;
        }
        
        // Диск
        let diskTotal = 0, diskUsed = 0, diskType = null;
        const systemDisk = disk.find(d => d.mount === 'C:' || d.mount === '/' || d.mount === 'C:\\');
        if (systemDisk) {
            diskTotal = systemDisk.size / (1024 * 1024 * 1024);
            diskUsed = systemDisk.used / (1024 * 1024 * 1024);
        }
        
        // Получаем тип диска
        if (diskLayout && diskLayout.length > 0) {
            const mainDisk = diskLayout.find(d => d.type === 'SSD' || d.type === 'NVMe');
            if (mainDisk) {
                diskType = mainDisk.type;
            } else if (diskLayout[0]) {
                diskType = diskLayout[0].type;
            }
        }
        
        // Материнская плата
        let motherboard = null;
        if (system) {
            motherboard = (system.manufacturer || '') + ' ' + (system.model || '');
            if (motherboard.trim() === '') motherboard = null;
        }
        
        // Операционная система
        let osStr = null;
        if (osInfo) {
            osStr = (osInfo.distro || '') + ' ' + (osInfo.release || '');
            if (osStr.trim() === '') osStr = null;
        }
        
        // IP адрес
        let ipAddress = '0.0.0.0';
        try {
            const networkInterfaces = os.networkInterfaces();
            for (const name of Object.keys(networkInterfaces)) {
                for (const iface of networkInterfaces[name]) {
                    if (!iface.internal && iface.family === 'IPv4') {
                        ipAddress = iface.address;
                        break;
                    }
                }
            }
        } catch (e) {}
        
        // Температура CPU
        let cpuTemp = null;
        if (temp && temp.main && temp.main > 0) {
            cpuTemp = parseFloat(temp.main.toFixed(1));
        }
        
        // Определение активности
        const cpuLoadPercent = cpu.currentLoad;
        let activityLevel = 'low', activityText = 'Низкая';
        if (cpuLoadPercent > 50) { activityLevel = 'high'; activityText = 'Высокая'; }
        else if (cpuLoadPercent > 20) { activityLevel = 'medium'; activityText = 'Средняя'; }
        
        // Сетевая скорость
        const networkSpeed = network[0] ? network[0].rx_sec / (1024 * 1024) : 0;
        
        const result = {
            computer_id: config.computer_id,
            status: 'online',
            cpu_model: cpuInfo ? (cpuInfo.manufacturer + ' ' + cpuInfo.brand) : null,
            cpu_cores: cpuInfo ? cpuInfo.cores : null,
            cpu_load: parseFloat(cpuLoadPercent.toFixed(2)),
            cpu_temp: cpuTemp,
            ram_used: parseFloat(ramUsed.toFixed(2)),
            ram_total: parseFloat(ramTotal.toFixed(2)),
            ram_percent: parseFloat(ramPercent.toFixed(1)),
            ram_type: ramType,
            ram_speed: ramSpeed,
            disk_used: parseFloat(diskUsed.toFixed(2)),
            disk_total: parseFloat(diskTotal.toFixed(2)),
            disk_percent: diskTotal > 0 ? parseFloat((diskUsed / diskTotal * 100).toFixed(1)) : 0,
            disk_type: diskType,
            motherboard: motherboard,
            os: osStr,
            gpu_name: gpuName,
            gpu_load: gpuLoad,
            gpu_temp: gpuTemp,
            gpu_memory: gpuMemory,
            activity_level: activityLevel,
            activity_text: activityText,
            processes: processes ? processes.all : 0,
            uptime: os.uptime(),
            network_speed: parseFloat(networkSpeed.toFixed(2)),
            ip_address: ipAddress,
            timestamp: new Date().toISOString()
        };
        
        // Выводим для отладки
        console.log(`📊 Собрана информация:`);
        console.log(`   💻 CPU: ${result.cpu_model} (${result.cpu_cores} ядер) ${result.cpu_load}%`);
        console.log(`   🎮 GPU: ${result.gpu_name || 'Не определена'} | Загрузка: ${result.gpu_load}%`);
        console.log(`   🧠 RAM: ${result.ram_used}/${result.ram_total}GB ${result.ram_type || ''} ${result.ram_speed || ''}MHz`);
        console.log(`   💾 DISK: ${result.disk_used}/${result.disk_total}GB (${result.disk_type || 'Не определен'})`);
        console.log(`   🌐 IP: ${result.ip_address}`);
        
        return result;
    } catch (error) {
        console.log(`❌ Ошибка сбора: ${error.message}`);
        console.log(error.stack);
        return null;
    }
}

// Отправка данных
async function sendData(data) {
    if (!data) return false;
    
    try {
        const url = `${config.server_url}/update-status`;
        console.log(`📤 Отправка на ${url}`);
        
        const response = await axios.post(url, data, {
            headers: {
                'Content-Type': 'application/json',
                'X-API-Key': API_KEY
            },
            timeout: 5000
        });
        
        if (response.data.success) {
            console.log(`✅ Данные отправлены`);
            return true;
        } else {
            console.log(`⚠️ Ошибка: ${response.data.error || 'Unknown'}`);
        }
    } catch (error) {
        if (error.response) {
            console.log(`❌ ${error.response.status}: ${JSON.stringify(error.response.data)}`);
        } else if (error.code === 'ECONNREFUSED') {
            console.log(`❌ Сервер недоступен`);
        } else {
            console.log(`❌ Ошибка: ${error.message}`);
        }
    }
    return false;
}

// Основной цикл
async function main() {
    console.clear();
    console.log(`╔════════════════════════════════════════════╗`);
    console.log(`║     PC MONITORING AGENT v3.0              ║`);
    console.log(`║     Компьютер: ${(config.name || 'Unknown').padEnd(20)} ║`);
    console.log(`║     Computer ID: ${(config.computer_id || 'Not set').toString().padEnd(15)} ║`);
    console.log(`║     Зал: ${(config.hall_name || 'Общий зал').padEnd(25)} ║`);
    console.log(`║     Интервал: ${config.update_interval} сек                   ║`);
    console.log(`╚════════════════════════════════════════════╝`);
    console.log('');
    
    console.log('🚀 Запуск агента мониторинга');
    console.log(`🌐 Сервер: ${config.server_url}`);
    
    // Регистрация если нет ID
    if (!config.computer_id && config.auto_register) {
        console.log('🔑 Компьютер не зарегистрирован, выполняем регистрацию...');
        const registered = await registerComputer();
        if (!registered) {
            console.log('❌ Регистрация не удалась');
            process.exit(1);
        }
    }
    
    // Первый сбор
    console.log('📡 Первый сбор данных...');
    const data = await getSystemInfo();
    if (data) {
        await sendData(data);
    }
    
    // Периодический сбор
    setInterval(async () => {
        const data = await getSystemInfo();
        if (data) {
            await sendData(data);
        }
    }, config.update_interval * 1000);
}

process.on('SIGINT', () => {
    console.log('👋 Агент остановлен');
    process.exit(0);
});

main().catch(error => {
    console.log(`💥 Ошибка: ${error.message}`);
    console.log(error.stack);
    process.exit(1);
});