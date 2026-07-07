const si = require('systeminformation');
const axios = require('axios');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { exec } = require('child_process');

const CONFIG_FILE = path.join(__dirname, 'config.json');
const LOG_FILE = path.join(__dirname, 'agent.log');
const QUEUE_FILE = path.join(__dirname, 'queue.jsonl');
const API_KEY = 'pc-monitoring-secret-key-2024';
const MIN_UPDATE_INTERVAL = 5;
const MAX_UPDATE_INTERVAL = 300;
const MAX_QUEUE_SIZE = 5000;
const RETRY_ATTEMPTS = 2;
const RETRY_BASE_DELAY_MS = 1000;
const RETRY_MAX_DELAY_MS = 30000;
const API_TIMEOUT_MS = 3000;
const MACHINE_KEY = os.hostname();
const HIDDEN_MODE = process.argv.includes('--hidden') || process.argv.includes('/hidden');
const AGENT_STARTED_AT = new Date().toISOString();

/** Полный URL последнего успешного POST для action — сразу идём в него, без лишних попыток и логов */
const preferredApiUrlByAction = Object.create(null);

// Загрузка конфига
let config = {
    server_url: 'http://127.0.0.1:81/monitor/api',
    extra_server_urls: [],
    register_name_mode: 'hostname',
    hall_id: 1,
    hall_name: 'Общий зал',
    update_interval: 10,
    name: os.hostname(),
    auto_register: true,
    verbose: false,
    rdp: {
        enabled: true,
        auto_enable: true,
        port: 3389
    }
};

let pendingQueue = [];
let isFlushingQueue = false;
let isCycleRunning = false;
let lastSuccessfulSendAt = null;

function normalizeServerUrl(rawUrl) {
    let url = String(rawUrl || '').trim();
    if (!url) {
        url = 'http://127.0.0.1:81/monitor/api';
    }
    url = url.replace(/\/+$/, '');
    if (!url.toLowerCase().endsWith('/api')) {
        url += '/api';
    }
    return url;
}

function sanitizeConfig() {
    config.server_url = normalizeServerUrl(config.server_url);
    const rawExtras = config.extra_server_urls;
    const extras = (Array.isArray(rawExtras) ? rawExtras : rawExtras ? [rawExtras] : [])
        .map((u) => normalizeServerUrl(u))
        .filter((u) => u && u !== config.server_url);
    config.extra_server_urls = [...new Set(extras)];
    if (!/127\.0\.0\.1|localhost/i.test(config.server_url)) {
        config.extra_server_urls = config.extra_server_urls.filter(
            (u) => !/^https?:\/\/monitor(:\d+)?\//i.test(String(u || '').trim())
        );
    }
    config.hall_id = Number.isFinite(Number(config.hall_id)) ? Math.max(1, parseInt(config.hall_id, 10)) : 1;
    config.update_interval = Number.isFinite(Number(config.update_interval))
        ? Math.min(MAX_UPDATE_INTERVAL, Math.max(MIN_UPDATE_INTERVAL, parseInt(config.update_interval, 10)))
        : 10;
    config.auto_register = config.auto_register !== false;
    config.verbose = config.verbose === true;
    if (!config.rdp || typeof config.rdp !== 'object') {
        config.rdp = {};
    }
    if (config.rdp_enabled !== undefined && config.rdp.enabled === undefined) {
        config.rdp.enabled = config.rdp_enabled === true;
    }
    config.rdp.enabled = config.rdp.enabled !== false;
    config.rdp.auto_enable = config.rdp.auto_enable !== false;
    config.rdp.port = Number.isFinite(Number(config.rdp.port)) ? Math.max(1, Math.min(65535, parseInt(config.rdp.port, 10))) : 3389;

    if (config.computer_id !== undefined && config.computer_id !== null && config.computer_id !== '') {
        const parsedId = parseInt(config.computer_id, 10);
        if (Number.isFinite(parsedId) && parsedId > 0) {
            config.computer_id = parsedId;
        } else {
            delete config.computer_id;
        }
    }

    if (config._agent_machine_key && config._agent_machine_key !== MACHINE_KEY) {
        delete config.computer_id;
        delete config.name;
        config.name = MACHINE_KEY;
        console.log(`Copied config detected: reset computer_id for ${MACHINE_KEY}`);
    } else if (config.computer_id && !config._agent_machine_key) {
        delete config.computer_id;
        console.log(`Old config detected: reset computer_id for ${MACHINE_KEY}`);
    }
    config._agent_machine_key = MACHINE_KEY;

    const rnm = String(config.register_name_mode || 'hostname').toLowerCase();
    config.register_name_mode = ['sequential', 'hostname', 'client'].includes(rnm) ? rnm : 'hostname';
}

function saveConfig() {
    fs.writeFileSync(CONFIG_FILE, JSON.stringify(config, null, 2));
}

function rotateLogIfNeeded() {
    try {
        if (!fs.existsSync(LOG_FILE)) return;
        const stat = fs.statSync(LOG_FILE);
        if (stat.size > 2 * 1024 * 1024) {
            const backup = LOG_FILE + '.1';
            if (fs.existsSync(backup)) fs.unlinkSync(backup);
            fs.renameSync(LOG_FILE, backup);
        }
    } catch (e) {
        // ignore log issues
    }
}

function appendLog(line) {
    try {
        fs.appendFileSync(LOG_FILE, `[${new Date().toISOString()}] ${line}\n`);
    } catch (e) {
        // ignore log issues
    }
}

if (HIDDEN_MODE) {
    console.clear = () => {};
    console.log = (...args) => appendLog(args.map((arg) => {
        if (typeof arg === 'string') return arg;
        try {
            return JSON.stringify(arg);
        } catch (e) {
            return String(arg);
        }
    }).join(' '));
}

function loadQueue() {
    pendingQueue = [];
    try {
        if (!fs.existsSync(QUEUE_FILE)) return;
        const lines = fs.readFileSync(QUEUE_FILE, 'utf8').split(/\r?\n/).filter(Boolean);
        for (const line of lines) {
            try {
                const item = JSON.parse(line);
                if (item && typeof item === 'object') {
                    pendingQueue.push(item);
                }
            } catch (e) {}
        }
    } catch (error) {
        console.log('⚠️ Ошибка загрузки очереди:', error.message);
    }
}

function persistQueue() {
    try {
        if (pendingQueue.length === 0) {
            if (fs.existsSync(QUEUE_FILE)) fs.unlinkSync(QUEUE_FILE);
            return;
        }
        const serialized = pendingQueue
            .slice(-MAX_QUEUE_SIZE)
            .map(item => JSON.stringify(item))
            .join('\n') + '\n';
        fs.writeFileSync(QUEUE_FILE, serialized);
    } catch (error) {
        console.log('⚠️ Ошибка сохранения очереди:', error.message);
    }
}

function enqueueData(data, reason = 'send_failed') {
    pendingQueue.push({
        ...data,
        _queued_at: new Date().toISOString(),
        _reason: reason
    });
    if (pendingQueue.length > MAX_QUEUE_SIZE) {
        pendingQueue = pendingQueue.slice(-MAX_QUEUE_SIZE);
    }
    persistQueue();
    console.log(`📦 Данные добавлены в очередь (${pendingQueue.length})`);
}

function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

async function withTimeout(promise, ms, label) {
    let timer = null;
    try {
        return await Promise.race([
            promise,
            new Promise((_, reject) => {
                timer = setTimeout(() => reject(new Error(`${label} timeout`)), ms);
            })
        ]);
    } finally {
        if (timer) clearTimeout(timer);
    }
}

async function safeSi(label, fn, fallback = null, timeoutMs = 6000) {
    try {
        return await withTimeout(Promise.resolve().then(fn), timeoutMs, label);
    } catch (error) {
        console.log(`WARN ${label}: ${error.message}`);
        return fallback;
    }
}

function isRetryableError(error) {
    const status = error?.response?.status;
    const code = error?.code;
    if ([408, 409, 425, 429, 500, 502, 503, 504].includes(status)) return true;
    if (status === 404) return true;
    if (['ECONNRESET', 'ECONNABORTED', 'ENOTFOUND', 'ECONNREFUSED', 'EAI_AGAIN', 'ETIMEDOUT'].includes(code)) return true;
    if (error?.response?.data?.retryable === true) return true;
    return false;
}

function computeRetryDelay(attempt) {
    const base = Math.min(RETRY_MAX_DELAY_MS, RETRY_BASE_DELAY_MS * (2 ** attempt));
    const jitter = Math.floor(Math.random() * 300);
    return base + jitter;
}

function buildApiCandidates(serverUrl, action) {
    const candidates = [];
    const cleanAction = String(action || '').replace(/^\/+/, '');
    const base = normalizeServerUrl(serverUrl);
    
    // Вариант 1: Стандартный REST API (если работает mod_rewrite)
    candidates.push(`${base}/${cleanAction}`);
    
    // Вариант 2: Через index.php с query параметром
    candidates.push(`${base.replace(/\/api$/i, '/index.php?url=api')}/${cleanAction}`);
    
    // Вариант 3: Если base = http://127.0.0.1:81/monitor/api
    // Попробуем http://127.0.0.1:81/monitor/index.php?url=api/action
    const monitorMatch = base.match(/^(.+)\/monitor\/api$/);
    if (monitorMatch) {
        const baseWithoutMonitor = monitorMatch[1];
        candidates.push(`${baseWithoutMonitor}/monitor/index.php?url=api/${cleanAction}`);
    }
    
    // Вариант 4: Абсолютный путь через index.php (если находится в папке monitor)
    const baseUrl = base.replace(/\/api$/i, '');
    candidates.push(`${baseUrl}/index.php?url=api/${cleanAction}`);

    // OSPanel: папка http://127.0.0.1:PORT/monitor/api -> виртуальный хост http://monitor:PORT/api
    const folderVhost = base.match(/^((https?):\/\/)(127\.0\.0\.1|localhost)(:\d+)?\/monitor\/api$/i);
    if (folderVhost) {
        const proto = (folderVhost[2] || 'http').toLowerCase();
        const port = folderVhost[4] || '';
        const vhostBase = `${proto}://monitor${port}/api`;
        candidates.push(`${vhostBase}/${cleanAction}`);
        candidates.push(`${vhostBase.replace(/\/api$/i, '/index.php?url=api')}/${cleanAction}`);
    }

    return [...new Set(candidates)];
}

function shouldTryNextApiUrl(error) {
    const status = error?.response?.status;
    if (status === 404) return true;
    const code = error?.code;
    return ['ENOTFOUND', 'ECONNREFUSED', 'ETIMEDOUT', 'EAI_AGAIN', 'ECONNRESET', 'ECONNABORTED'].includes(code);
}

function buildAllApiCandidates(action) {
    const bases = [normalizeServerUrl(config.server_url), ...(config.extra_server_urls || [])];
    const uniqBases = [...new Set(bases.filter(Boolean))];
    const out = [];
    const seen = new Set();
    for (const base of uniqBases) {
        for (const url of buildApiCandidates(base, action)) {
            if (!seen.has(url)) {
                seen.add(url);
                out.push(url);
            }
        }
    }
    return out;
}

async function postWithFallback(action, payload) {
    const all = buildAllApiCandidates(action);
    const preferred = preferredApiUrlByAction[action];
    const candidates =
        preferred && all.includes(preferred)
            ? [preferred, ...all.filter((u) => u !== preferred)]
            : [...all];

    let lastError = null;
    for (let i = 0; i < candidates.length; i++) {
        const url = candidates[i];
        try {
            if (config.verbose) {
                console.log(`📡 API попытка: ${url}`);
            }
            const response = await axios.post(url, payload, {
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-Key': API_KEY
                },
                timeout: API_TIMEOUT_MS
            });
            preferredApiUrlByAction[action] = url;
            if (!config.verbose && i > 0) {
                console.log(`📡 API: рабочий адрес — ${url}`);
            }
            return response;
        } catch (error) {
            lastError = error;
            if (!shouldTryNextApiUrl(error)) {
                throw error;
            }
        }
    }

    delete preferredApiUrlByAction[action];
    throw lastError || new Error('API request failed');
}

async function postWithRetry(action, payload) {
    let lastError = null;
    for (let attempt = 0; attempt < RETRY_ATTEMPTS; attempt++) {
        try {
            return await postWithFallback(action, payload);
        } catch (error) {
            lastError = error;
            if (!isRetryableError(error) || attempt === RETRY_ATTEMPTS - 1) {
                throw error;
            }
            const delay = computeRetryDelay(attempt);
            console.log(`⏳ Retry ${attempt + 1}/${RETRY_ATTEMPTS - 1} через ${delay}мс (${action})`);
            await sleep(delay);
        }
    }
    throw lastError || new Error('Request failed');
}

async function getWithFallback(action) {
    const all = buildAllApiCandidates(action);
    const preferred = preferredApiUrlByAction[`GET:${action}`];
    const candidates =
        preferred && all.includes(preferred)
            ? [preferred, ...all.filter((u) => u !== preferred)]
            : [...all];

    let lastError = null;
    for (const url of candidates) {
        try {
            if (config.verbose) {
                console.log(`API GET: ${url}`);
            }
            const response = await axios.get(url, {
                headers: { 'X-API-Key': API_KEY },
                timeout: API_TIMEOUT_MS
            });
            preferredApiUrlByAction[`GET:${action}`] = url;
            return response;
        } catch (error) {
            lastError = error;
            if (!shouldTryNextApiUrl(error)) {
                throw error;
            }
        }
    }

    delete preferredApiUrlByAction[`GET:${action}`];
    throw lastError || new Error('API GET failed');
}

async function checkServerHealth() {
    try {
        const response = await getWithFallback('health');
        if (response.data && response.data.success) {
            console.log(`API OK: ${preferredApiUrlByAction['GET:health']}`);
            return true;
        }
        console.log(`API health returned unexpected response: ${JSON.stringify(response.data)}`);
    } catch (error) {
        const status = error?.response?.status;
        const detail = status ? `${status}: ${JSON.stringify(error.response.data)}` : (error.code || error.message);
        console.log(`API is not reachable from this PC: ${detail}`);
        console.log(`Check OpenServer, Windows Firewall, port 81, and config server_url: ${config.server_url}`);
    }
    return false;
}

async function verifyCurrentComputerId() {
    if (!config.computer_id) {
        return false;
    }

    try {
        const response = await getWithFallback(`computer/${config.computer_id}`);
        if (response.data && response.data.success && response.data.computer) {
            console.log(`Computer ID OK: ${config.computer_id}`);
            return true;
        }
    } catch (error) {
        if (error?.response?.status === 404) {
            console.log(`Computer ID ${config.computer_id} not found on server; registering again`);
            delete config.computer_id;
            saveConfig();
            return false;
        }
        const detail = error?.response?.status || error.code || error.message;
        console.log(`Could not verify computer_id (${detail}); will try to continue`);
        return true;
    }

    delete config.computer_id;
    saveConfig();
    return false;
}

try {
    if (fs.existsSync(CONFIG_FILE)) {
        const fileConfig = JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));
        config = { ...config, ...fileConfig };
    }
} catch (error) {
    console.log('⚠️ Ошибка загрузки config:', error.message);
}

sanitizeConfig();
saveConfig();
loadQueue();

// Выбор «домашнего» IPv4: не 172.17–19 (часто Docker/WSL), не виртуальные адаптеры по имени.
function shouldSkipIfaceName(name) {
    if (!name) return false;
    return /virtual|docker|wsl|hyper-v|vethernet|default switch|tap|vmware|virtualbox|vbox|zerotier|tailscale|vpn|nordlynx|wireguard|bluetooth|loopback/i.test(
        name
    );
}

function scoreLanIp(address, ifname) {
    if (ifname && shouldSkipIfaceName(ifname)) return -1;
    const parts = String(address)
        .split('.')
        .map((x) => parseInt(x, 10));
    if (parts.length !== 4 || parts.some((n) => Number.isNaN(n))) return -1;
    const [a, b] = parts;
    if (a === 127) return -1;
    if (a === 169 && b === 254) return -1;
    if (a === 172 && (b === 17 || b === 18 || b === 19)) return 25;
    if (a === 192 && b === 168) return 300;
    if (a === 10) return 200;
    if (a === 172 && b >= 16 && b <= 31) return 150;
    return 40;
}

function pickPreferredNetworkEndpoint() {
    let best = null;
    try {
        const ni = os.networkInterfaces();
        for (const ifname of Object.keys(ni)) {
            const list = ni[ifname];
            if (!list) continue;
            for (const iface of list) {
                if (!iface || iface.internal || iface.family !== 'IPv4') continue;
                const sc = scoreLanIp(iface.address, ifname);
                if (sc < 0) continue;
                if (!best || sc > best.score) {
                    best = { address: iface.address, mac: iface.mac, score: sc, ifname };
                }
            }
        }
    } catch (e) {}
    if (best) return best;
    try {
        const ni = os.networkInterfaces();
        for (const ifname of Object.keys(ni)) {
            for (const iface of ni[ifname] || []) {
                if (!iface.internal && iface.family === 'IPv4' && iface.address && iface.address !== '127.0.0.1') {
                    return { address: iface.address, mac: iface.mac, score: 0, ifname };
                }
            }
        }
    } catch (e) {}
    return { address: '0.0.0.0', mac: '00:00:00:00:00:00', score: -1, ifname: '' };
}

async function getMacAddress() {
    const ep = pickPreferredNetworkEndpoint();
    if (ep.mac && ep.mac !== '00:00:00:00:00:00') return String(ep.mac).toLowerCase();
    try {
        const ni = os.networkInterfaces();
        for (const ifname of Object.keys(ni)) {
            for (const iface of ni[ifname] || []) {
                if (!iface.internal && iface.mac && iface.mac !== '00:00:00:00:00:00') {
                    return String(iface.mac).toLowerCase();
                }
            }
        }
    } catch (error) {
        console.log('⚠️ Ошибка получения MAC:', error.message);
    }
    return '00:00:00:00:00:00';
}

async function getLocalIp() {
    return pickPreferredNetworkEndpoint().address;
}

async function getRdpStatus() {
    const status = {
        enabled: false,
        port: config.rdp && config.rdp.port ? config.rdp.port : 3389,
        host: await getLocalIp(),
        available: process.platform === 'win32'
    };

    if (process.platform !== 'win32') {
        return status;
    }

    const rdpState = await runSystemCommand('reg query "HKLM\\SYSTEM\\CurrentControlSet\\Control\\Terminal Server" /v fDenyTSConnections');
    if (rdpState.success && /0x0/i.test(rdpState.result || '')) {
        status.enabled = true;
    }

    const portState = await runSystemCommand('reg query "HKLM\\SYSTEM\\CurrentControlSet\\Control\\Terminal Server\\WinStations\\RDP-Tcp" /v PortNumber');
    const match = String(portState.result || '').match(/0x([0-9a-f]+)/i);
    if (match) {
        status.port = parseInt(match[1], 16);
    }

    return status;
}

async function ensureRdpConfigured() {
    if (process.platform !== 'win32' || !config.rdp || config.rdp.enabled !== true || config.rdp.auto_enable !== true) {
        return await getRdpStatus();
    }

    const before = await getRdpStatus();
    if (before.enabled) {
        return before;
    }

    if (!(await isWindowsAdmin())) {
        const message = 'RDP is disabled and the agent is not running as administrator. Run agent-nodejs\\enable-rdp-admin.bat once as administrator, then restart the agent.';
        console.log(message);
        appendLog(message);
        return before;
    }

    console.log('RDP is disabled; trying to enable Remote Desktop and firewall rules');
    const enableRdp = await runSystemCommand('reg add "HKLM\\SYSTEM\\CurrentControlSet\\Control\\Terminal Server" /v fDenyTSConnections /t REG_DWORD /d 0 /f');
    const enableNla = await runSystemCommand('reg add "HKLM\\SYSTEM\\CurrentControlSet\\Control\\Terminal Server\\WinStations\\RDP-Tcp" /v UserAuthentication /t REG_DWORD /d 1 /f');
    const enableFirewall = await runSystemCommand(
        'powershell -NoProfile -ExecutionPolicy Bypass -Command "$groups = @(\'Remote Desktop\',\'Удаленный рабочий стол\',\'@FirewallAPI.dll,-28752\'); foreach ($group in $groups) { Enable-NetFirewallRule -DisplayGroup $group -ErrorAction SilentlyContinue }; Get-NetFirewallRule -Name \'RemoteDesktop*\' -ErrorAction SilentlyContinue | Enable-NetFirewallRule -ErrorAction SilentlyContinue"'
    );
    await runSystemCommand('sc config TermService start= demand');
    await runSystemCommand('net start TermService');

    const after = await getRdpStatus();
    const detail = [
        `registry=${enableRdp.success ? 'ok' : enableRdp.result}`,
        `nla=${enableNla.success ? 'ok' : enableNla.result}`,
        `firewall=${enableFirewall.success ? 'ok' : enableFirewall.result}`,
        `enabled=${after.enabled}`
    ].join(' | ');
    console.log(`RDP configure result: ${detail}`);
    appendLog(`RDP configure result: ${detail}`);
    return after;
}

// Регистрация компьютера
async function registerComputer() {
    try {
        const hostname = os.hostname();
        const mac = await getMacAddress();
        const ip = await getLocalIp();
        const rdpStatus = await getRdpStatus();
        
        console.log(`🔑 Регистрация: ${hostname} (${ip}) MAC: ${mac}`);
        
        const response = await postWithRetry('register', {
            hostname: hostname,
            mac: mac,
            hall_id: config.hall_id,
            ip: ip,
            rdp_enabled: rdpStatus.enabled,
            rdp_port: rdpStatus.port,
            register_name_mode: config.register_name_mode,
            ...(config.register_name_mode === 'client' ? { name: config.name || hostname } : {})
        });
        
        if (response.data.success && response.data.computer_id) {
            config.computer_id = response.data.computer_id;
            
            // Если сервер вернул имя в формате ПК-XX, обновляем локальное имя
            if (response.data.computer && response.data.computer.name) {
                config.name = response.data.computer.name;
            }
            
            saveConfig();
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
        console.log('Collecting system info: CPU/RAM/DISK...');
        const cpu = await safeSi('currentLoad', () => si.currentLoad(), { currentLoad: 0 });
        const cpuInfo = await safeSi('cpu', () => si.cpu(), null);
        
        // RAM информация
        const mem = await safeSi('mem', () => si.mem(), { total: 0, available: 0 });
        const memLayout = await safeSi('memLayout', () => si.memLayout(), []);
        
        // Диск информация
        const disk = await safeSi('fsSize', () => si.fsSize(), []);
        const diskLayout = await safeSi('diskLayout', () => si.diskLayout(), []);
        
        // GPU информация (ИСПРАВЛЕНО)
        console.log('Collecting system info: GPU...');
        let gpuName = null, gpuLoad = null, gpuTemp = null, gpuMemory = null;
        try {
            // Добавляем таймаут 5 секунд для предотвращения зависания
            const graphics = await withTimeout(si.graphics(), 5000, 'GPU detection');
            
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
                    gpuTemp = mainGpu.temperatureGpu || null;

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
        console.log('Collecting system info: OS/Sensors...');
        let system = await safeSi('system', () => si.system(), null);
        
        // OS информация
        let osInfo = await safeSi('osInfo', () => si.osInfo(), null);
        
        // Температура
        let temp = await safeSi('cpuTemperature', () => si.cpuTemperature(), null);

        // Температура CPU - пробуем разные источники
        let cpuTemp = null;
        if (temp) {
            if (temp.main && temp.main > 0) {
                cpuTemp = parseFloat(temp.main.toFixed(1));
            } else if (temp.max && temp.max > 0) {
                cpuTemp = parseFloat(temp.max.toFixed(1));
            } else if (temp.cores && temp.cores.length > 0) {
                const validTemps = temp.cores.filter(t => t > 0);
                if (validTemps.length > 0) {
                    cpuTemp = parseFloat((validTemps.reduce((a, b) => a + b, 0) / validTemps.length).toFixed(1));
                }
            }
        }
        
        // Процессы
        console.log('Collecting system info: Processes/Network...');
        let processes = await safeSi('processes', () => si.processes(), null, 8000);
        
        // Сеть
        let network = await safeSi('networkStats', () => si.networkStats(), []);
        
        // Расчет RAM
        const ramTotal = mem.total / (1024 * 1024 * 1024);
        const ramUsed = (mem.total - mem.available) / (1024 * 1024 * 1024);
        const ramPercent = ramTotal > 0 ? (ramUsed / ramTotal) * 100 : 0;
        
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
        
        const ipAddress = await getLocalIp();
        const macAddress = await getMacAddress();
        const rdpStatus = await getRdpStatus();

        // Определение активности
        const cpuLoadPercent = cpu.currentLoad;
        let activityLevel = 'low', activityText = 'Низкая';
        if (cpuLoadPercent > 50) { activityLevel = 'high'; activityText = 'Высокая'; }
        else if (cpuLoadPercent > 20) { activityLevel = 'medium'; activityText = 'Средняя'; }
        
        // Сетевая скорость
        const networkSpeed = network[0] ? network[0].rx_sec / (1024 * 1024) : 0;
        
        const result = {
            computer_id: config.computer_id,
            hostname: os.hostname(),
            mac: macAddress,
            register_name_mode: config.register_name_mode,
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
            rdp_enabled: rdpStatus.enabled,
            rdp_port: rdpStatus.port,
            rdp_host: rdpStatus.host,
            agent_started_at: AGENT_STARTED_AT,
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
async function sendData(data, options = {}) {
    if (!data) return false;
    const fromQueue = options.fromQueue === true;
    const quiet = options.quiet === true;

    try {
        const response = await postWithRetry('update-status', data);

        if (response.data.success) {
            if (!quiet) {
                console.log(`✅ Данные отправлены`);
            }
            lastSuccessfulSendAt = new Date().toISOString();
            return true;
        } else {
            if (!quiet) {
                console.log(`⚠️ Ошибка: ${response.data.error || 'Unknown'}`);
            }
        }
    } catch (error) {
        if (error.response) {
            console.log(`❌ ${error.response.status}: ${JSON.stringify(error.response.data)}`);

            // Если компьютер не найден (404) - сбрасываем ID для перерегистрации
            const shouldReregister =
                (error.response.status === 404 && (error.response.data.error_code === 'COMPUTER_NOT_FOUND' || error.response.data.error === 'Computer not found')) ||
                error.response.data.error_code === 'COMPUTER_ID_MISMATCH';
            if (shouldReregister) {
                console.log(`🔄 Компьютер удален на сервере, требуется перерегистрация...`);
                // For queued old packets, do not reset current agent identity.
                if (!fromQueue) {
                    delete config.computer_id;
                    saveConfig();
                    console.log(`ID reset; registering again now`);
                    if (options.retryAfterRegister !== false && await registerComputer()) {
                        data.computer_id = config.computer_id;
                        return sendData(data, { ...options, retryAfterRegister: false });
                    }
                } else {
                    console.log(`ℹ️ Пакет из очереди со старым ID пропущен`);
                }
            }
        } else if (['ECONNREFUSED', 'ENOTFOUND', 'ETIMEDOUT', 'EAI_AGAIN', 'ECONNRESET'].includes(error.code)) {
            console.log(`❌ Сервер недоступен (${error.code}). Проверьте server_url / extra_server_urls, hosts и доступность порта с этой машины.`);
        } else {
            console.log(`❌ Ошибка: ${error.message}`);
        }
    }
    return false;
}

async function flushQueue() {
    if (isFlushingQueue || pendingQueue.length === 0 || !config.computer_id) {
        return;
    }
    isFlushingQueue = true;
    try {
        console.log(`📤 Сброс очереди: ${pendingQueue.length} элементов`);
        let sent = 0;
        while (pendingQueue.length > 0 && sent < 100) {
            const packet = pendingQueue[0];
            // Rebind queued samples to current registered computer_id.
            packet.computer_id = config.computer_id;
            const ok = await sendData(packet, { fromQueue: true, quiet: true });
            if (!ok) break;
            pendingQueue.shift();
            sent++;
        }
        persistQueue();
        if (sent > 0) {
            console.log(`✅ Отправлено из очереди: ${sent}, осталось: ${pendingQueue.length}`);
        }
    } finally {
        isFlushingQueue = false;
    }
}

// Основной цикл
function runSystemCommand(command) {
    return new Promise((resolve) => {
        exec(command, { windowsHide: true }, (error, stdout, stderr) => {
            if (error) {
                resolve({ success: false, result: stderr || error.message });
                return;
            }
            resolve({ success: true, result: stdout || 'scheduled' });
        });
    });
}

async function isWindowsAdmin() {
    if (process.platform !== 'win32') {
        return false;
    }
    const result = await runSystemCommand('net session');
    return result.success === true;
}

async function executeRemoteCommand(command) {
    const name = String(command.command || '').toLowerCase();
    if (name === 'reboot') {
        return process.platform === 'win32'
            ? runSystemCommand('shutdown /r /t 10 /f')
            : runSystemCommand('shutdown -r +1');
    }
    if (name === 'shutdown') {
        return process.platform === 'win32'
            ? runSystemCommand('shutdown /s /t 10 /f')
            : runSystemCommand('shutdown -h +1');
    }
    if (name === 'enable-rdp') {
        const status = await ensureRdpConfigured();
        return { success: status.enabled === true, result: JSON.stringify(status) };
    }
    return { success: false, result: `Unsupported command: ${name}` };
}

async function completeRemoteCommand(command, result) {
    try {
        await postWithRetry(`commands/${command.id}/complete`, {
            computer_id: config.computer_id,
            success: result.success === true,
            result: result.result || ''
        });
    } catch (error) {
        console.log(`Command completion failed: ${error.message}`);
    }
}

async function pollRemoteCommands() {
    if (!config.computer_id) return;
    try {
        const response = await getWithFallback(`commands/${config.computer_id}`);
        const commands = response.data && response.data.success ? (response.data.commands || []) : [];
        for (const command of commands) {
            console.log(`Remote command received: ${command.command} #${command.id}`);
            const result = await executeRemoteCommand(command);
            await completeRemoteCommand(command, result);
        }
    } catch (error) {
        if (config.verbose) {
            console.log(`Remote command poll failed: ${error.message}`);
        }
    }
}

async function main() {
    rotateLogIfNeeded();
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
    if (config.extra_server_urls && config.extra_server_urls.length) {
        console.log(`🌐 Доп. адреса API (LAN и т.п.): ${config.extra_server_urls.join(', ')}`);
    }
    appendLog(`Agent started | server=${config.server_url} | extras=${(config.extra_server_urls || []).join(';')} | interval=${config.update_interval}s | queue=${pendingQueue.length}`);
    await ensureRdpConfigured();
    await checkServerHealth();
    await verifyCurrentComputerId();
    
    // Регистрация если нет ID
    if (!config.computer_id && config.auto_register) {
        console.log('🔑 Компьютер не зарегистрирован, выполняем регистрацию...');
        const registered = await registerComputer();
        if (!registered) {
            console.log('❌ Регистрация не удалась, агент продолжит попытки');
        }
    }
    
    // Первый сбор
    console.log('📡 Первый сбор данных...');
    const data = await getSystemInfo();
    if (data) {
        const sent = await sendData(data);
        if (!sent) {
            enqueueData(data, 'initial_send_failed');
        }
        await flushQueue();
        await pollRemoteCommands();
    }
    
    // Периодический сбор
    setInterval(async () => {
        if (isCycleRunning) {
            console.log('Previous cycle is still running, skipping this tick');
            return;
        }
        isCycleRunning = true;
        try {
        rotateLogIfNeeded();
        // Проверяем наличие ID, если нет - регистрируемся
        if (!config.computer_id && config.auto_register) {
            console.log('🔑 Компьютер не зарегистрирован, выполняем регистрацию...');
            const registered = await registerComputer();
            if (!registered) {
                console.log('❌ Регистрация не удалась, пропускаем цикл');
                appendLog('Registration failed in cycle');
                return;
            }
        }

        await flushQueue();
        const data = await getSystemInfo();
        if (data) {
            const sent = await sendData(data);
            if (!sent) {
                enqueueData(data, 'cycle_send_failed');
            }
            await flushQueue();
            await pollRemoteCommands();
        }
        appendLog(`Cycle done | queue=${pendingQueue.length} | last_success=${lastSuccessfulSendAt || 'none'}`);
        } finally {
            isCycleRunning = false;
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
