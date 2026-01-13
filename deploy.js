import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const rootDir = __dirname;
const frontendDir = path.join(rootDir, 'frontend');
const backendPublicDir = path.join(rootDir, 'backend', 'public');
const sourceDir = path.join(frontendDir, '.output', 'public');

console.log('🚀 Starting Deployment...');

// 1. Generate Nuxt (Static)
console.log('📦 Generating Frontend...');
try {
    execSync('npm run generate', { cwd: frontendDir, stdio: 'inherit' });
} catch (error) {
    console.error('❌ Generation failed');
    process.exit(1);
}

// 2. Clean Destination (backend/public)
// We want to remove _nuxt, and html files.
// Preserve index.php, uploads, api (if any)
console.log('🧹 Cleaning old assets...');
if (fs.existsSync(backendPublicDir)) {
    const files = fs.readdirSync(backendPublicDir);
    for (const file of files) {
        if (file === 'index.php' || file === 'uploads' || file === '.gitkeep') {
            continue;
        }
        const filePath = path.join(backendPublicDir, file);
        fs.rmSync(filePath, { recursive: true, force: true });
    }
} else {
    fs.mkdirSync(backendPublicDir, { recursive: true });
}

// 3. Copy Files
console.log('Bd Copying new assets...');
if (fs.existsSync(sourceDir)) {
    fs.cpSync(sourceDir, backendPublicDir, { recursive: true });
    console.log('✅ Assets copied successfully.');
} else {
    console.error('❌ Source directory not found: ' + sourceDir);
    process.exit(1);
}

console.log('🎉 Deployment Complete! content is in backend/public');
