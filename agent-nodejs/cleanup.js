const axios = require('axios');
const API_URL = 'http://pc-monitoring12/api';
const API_KEY = 'pc-monitoring-secret-key-2024';

async function deleteComputer(computerId) {
    try {
        // Здесь нужно добавить эндпоинт для удаления в API
        console.log(`Удаляем компьютер ${computerId}...`);
        // await axios.delete(`${API_URL}/computer/${computerId}`, {
        //     headers: { 'X-API-Key': API_KEY }
        // });
    } catch (error) {
        console.error(`Ошибка удаления: ${error.message}`);
    }
}

// Удаляем компьютер с ID 17 (который не работает)
deleteComputer(17);