#!/usr/bin/env node
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT = path.resolve(__dirname, '..');
const DIST = path.join(ROOT, 'dist');

const args = process.argv.slice(2);
let host = '127.0.0.1';
let port = 4173;

for (let i = 0; i < args.length; i++) {
  if (args[i] === '--host' && args[i + 1]) {
    host = args[++i];
  } else if (args[i] === '--port' && args[i + 1]) {
    port = Number(args[++i]);
  }
}

const MIME_TYPES = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.mjs': 'application/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.svg': 'image/svg+xml',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2',
  '.txt': 'text/plain; charset=utf-8',
};

const SECURITY_HEADERS = {
  'X-Content-Type-Options': 'nosniff',
  'X-Frame-Options': 'DENY',
  'Referrer-Policy': 'no-referrer',
  'Permissions-Policy': 'camera=(), microphone=(), geolocation=()',
  'Content-Security-Policy':
    "default-src 'self'; script-src 'self' 'unsafe-inline' https://unpkg.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: https:; connect-src 'self' https://apps.qualiadept.eu; frame-ancestors 'none'",
};

if (!fs.existsSync(DIST)) {
  console.error('dist/ directory not found. Run "npm run build" first.');
  process.exit(1);
}

const server = http.createServer((req, res) => {
  const urlPath = (req.url || '/').split('?')[0];

  // Lightweight local health mock for preview/offline testing
  if (urlPath === '/api/v1/health') {
    res.writeHead(200, {
      ...SECURITY_HEADERS,
      'Content-Type': 'application/json; charset=utf-8',
    });
    res.end(JSON.stringify({ success: true, status: 'ok', preview: true }));
    return;
  }

  let relPath = decodeURIComponent(urlPath).replace(/^\/+/, '');
  if (!relPath || relPath.endsWith('/')) {
    relPath = path.join(relPath, 'index.html');
  }

  let filePath = path.resolve(DIST, relPath);
  if (!filePath.startsWith(DIST)) {
    res.writeHead(403, SECURITY_HEADERS);
    res.end('Forbidden');
    return;
  }

  if (fs.existsSync(filePath) && fs.statSync(filePath).isDirectory()) {
    filePath = path.join(filePath, 'index.html');
  }

  if (!fs.existsSync(filePath)) {
    res.writeHead(404, SECURITY_HEADERS);
    res.end('Not Found');
    return;
  }

  const ext = path.extname(filePath).toLowerCase();
  const contentType = MIME_TYPES[ext] || 'application/octet-stream';
  const extraHeaders = {};
  if (filePath.endsWith('sw.js')) {
    extraHeaders['Service-Worker-Allowed'] = '/api/v1/docs/';
    extraHeaders['Cache-Control'] = 'no-cache';
  }

  res.writeHead(200, {
    ...SECURITY_HEADERS,
    ...extraHeaders,
    'Content-Type': contentType,
  });
  fs.createReadStream(filePath).pipe(res);
});

server.on('error', (err) => {
  console.error('Preview server error:', err.message);
  process.exit(1);
});

server.listen(port, host, () => {
  console.log(`hapifyMe preview server running at http://${host}:${port}/api/v1/docs/`);
});
