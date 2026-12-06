#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT = path.resolve(__dirname, '..');
const DIST = path.join(ROOT, 'dist');

function copyRecursive(src, dest) {
  if (!fs.existsSync(src)) return;
  const stat = fs.statSync(src);
  if (stat.isDirectory()) {
    fs.mkdirSync(dest, { recursive: true });
    for (const entry of fs.readdirSync(src)) {
      copyRecursive(path.join(src, entry), path.join(dest, entry));
    }
  } else {
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    fs.copyFileSync(src, dest);
  }
}

fs.rmSync(DIST, { recursive: true, force: true });
fs.mkdirSync(DIST, { recursive: true });

// Copy the interactive API v1 Docs web app + offline SW
copyRecursive(path.join(ROOT, 'api/v1/docs'), path.join(DIST, 'api/v1/docs'));

// Copy icons/favicon referenced by docs
copyRecursive(path.join(ROOT, 'assets/images/icons'), path.join(DIST, 'assets/images/icons'));
copyRecursive(path.join(ROOT, 'assets/images/favicon_io'), path.join(DIST, 'assets/images/favicon_io'));

// Copy root .htaccess security headers config
if (fs.existsSync(path.join(ROOT, '.htaccess'))) {
  fs.copyFileSync(path.join(ROOT, '.htaccess'), path.join(DIST, '.htaccess'));
}

// Create a lightweight root redirect to /api/v1/docs/
const indexHtml = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="refresh" content="0; url=/api/v1/docs/">
  <title>hapifyMe</title>
</head>
<body>
  <p>Redirecting to <a href="/api/v1/docs/">hapifyMe API Documentation</a>...</p>
</body>
</html>
`;
fs.writeFileSync(path.join(DIST, 'index.html'), indexHtml, 'utf8');

console.log(`Built web preview bundle into ${DIST}`);
