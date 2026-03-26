const { exec } = require('child_process');
const util = require('util');
const execPromise = util.promisify(exec);

async function testWmic() {
    console.log('🔍 Тестируем WMIC...\n');
    
    try {
        // CPU
        const { stdout: cpu } = await execPromise('wmic cpu get name /value');
        console.log('CPU:', cpu);
        
        // RAM Type
        const { stdout: ramType } = await execPromise('wmic memorychip get MemoryType /value');
        console.log('RAM Type:', ramType);
        
        // RAM Speed
        const { stdout: ramSpeed } = await execPromise('wmic memorychip get Speed /value');
        console.log('RAM Speed:', ramSpeed);
        
        // Disk Type
        const { stdout: disk } = await execPromise('wmic diskdrive get MediaType /value');
        console.log('Disk Type:', disk);
        
        // Motherboard
        const { stdout: mb } = await execPromise('wmic baseboard get Product,Manufacturer /value');
        console.log('Motherboard:', mb);
        
        // GPU
        const { stdout: gpu } = await execPromise('wmic path win32_VideoController get name /value');
        console.log('GPU:', gpu);
        
    } catch (error) {
        console.error('Ошибка:', error.message);
    }
}

testWmic();