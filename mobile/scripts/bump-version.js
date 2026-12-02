#!/usr/bin/env node
'use strict';

const fs = require('fs');
const path = require('path');

const mobileDir = path.resolve(__dirname, '..');
const appJsonPath = path.join(mobileDir, 'app.json');
const pkgJsonPath = path.join(mobileDir, 'package.json');

const arg = (process.argv[2] || 'patch').trim();
const explicitVersionCode = process.argv[3] ? parseInt(process.argv[3], 10) : null;

const appJson = JSON.parse(fs.readFileSync(appJsonPath, 'utf8'));
const pkgJson = JSON.parse(fs.readFileSync(pkgJsonPath, 'utf8'));

const currentVersion = appJson.expo.version || pkgJson.version || '1.0.0';
const currentCode = Number(appJson.expo.android?.versionCode || 1);

const match = currentVersion.match(/^(\d+)\.(\d+)\.(\d+)$/);
if (!match) {
  console.error(`Invalid current version in app.json: "${currentVersion}"`);
  process.exit(1);
}

let [major, minor, patch] = match.slice(1).map(Number);
let nextVersion;

if (arg === 'major') {
  nextVersion = `${major + 1}.0.0`;
} else if (arg === 'minor') {
  nextVersion = `${major}.${minor + 1}.0`;
} else if (arg === 'patch') {
  nextVersion = `${major}.${minor}.${patch + 1}`;
} else if (arg === 'current') {
  nextVersion = currentVersion;
} else if (/^\d+\.\d+\.\d+$/.test(arg)) {
  nextVersion = arg;
} else {
  console.error('Usage: node scripts/bump-version.js [patch|minor|major|current|X.Y.Z] [versionCode]');
  process.exit(1);
}

const nextCode =
  explicitVersionCode && Number.isInteger(explicitVersionCode) && explicitVersionCode > 0
    ? explicitVersionCode
    : arg === 'current'
      ? currentCode
      : currentCode + 1;

appJson.expo.version = nextVersion;
appJson.expo.android = appJson.expo.android || {};
appJson.expo.android.versionCode = nextCode;
appJson.expo.ios = appJson.expo.ios || {};
appJson.expo.ios.buildNumber = String(nextCode);

pkgJson.version = nextVersion;

fs.writeFileSync(appJsonPath, JSON.stringify(appJson, null, 2) + '\n', 'utf8');
fs.writeFileSync(pkgJsonPath, JSON.stringify(pkgJson, null, 2) + '\n', 'utf8');

console.log(JSON.stringify({ version: nextVersion, versionCode: nextCode }));
