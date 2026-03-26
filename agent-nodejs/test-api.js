const axios = require('axios');

const API_URL = 'http://pc-monitoring12/api';
const API_KEY = 'pc-monitoring-secret-key-2024';

async function testRegister() {
    console.log('🔍 Тестируем регистрацию...');
    try {
        const response = await axios.post(`${API_URL}/register`, {
            mac: '00:11:22:33:44:55',
            ip: '192.168.1.100',
            hostname: 'TEST-PC',
            hall_id: 1
        }, {
            headers: { 'X-API-Key': API_KEY }
        });
        console.log('✅ Регистрация успешна:', response.data);
        return response.data.computer_id;
    } catch (error) {
        console.error('❌ Ошибка регистрации:', error.response?.data || error.message);
    }
}

async function testSendData(computerId) {
    console.log('🔍 Тестируем отправку данных...');
    try {
        const response = await axios.post(`${API_URL}/update-status`, {
            computer_id: computerId,
            cpu_load: 25.5,
            ram_used: 8.2,
            ram_total: 16,
            status: 'online'
        }, {
            headers: { 'X-API-Key': API_KEY }
        });
        console.log('✅ Отправка данных успешна:', response.data);
    } catch (error) {
        console.error('❌ Ошибка отправки:', error.response?.data || error.message);
    }
}

async function test() {
    const computerId = await testRegister();
    if (computerId) {
        await testSendData(computerId);
    }
}

test();