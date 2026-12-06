import fs from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const ROOT = process.cwd();

function collectFiles(dir: string, exts: string[]): string[] {
  if (!fs.existsSync(dir)) return [];
  const results: string[] = [];
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      if (entry.name === 'node_modules' || entry.name === '__tests__') continue;
      results.push(...collectFiles(full, exts));
    } else if (
      exts.some((ext) => entry.name.endsWith(ext)) &&
      !entry.name.includes('.test.') &&
      !entry.name.includes('.spec.')
    ) {
      results.push(full);
    }
  }
  return results;
}

const TRACKING_PATTERNS = [
  /google-analytics\.com/i,
  /googletagmanager\.com/i,
  /\bgtag\s*\(/,
  /\bfbq\s*\(/,
  /mixpanel/i,
  /amplitude\.com/i,
  /hotjar\.com/i,
  /cdn\.segment\.com/i,
  /posthog/i,
];

describe('Layer 4 — Static Security & Privacy Gates', () => {
  it('mobile/src TypeScript files contain zero unsafe DOM/code-execution sinks or tracking SDKs', () => {
    const files = collectFiles(path.join(ROOT, 'mobile/src'), ['.ts', '.tsx']);
    expect(files.length).toBeGreaterThan(0);

    const forbiddenSinks = [
      { name: 'dangerouslySetInnerHTML', regex: /dangerouslySetInnerHTML/ },
      { name: 'eval(', regex: /\beval\s*\(/ },
      { name: 'new Function(', regex: /\bnew\s+Function\s*\(/ },
      { name: '.innerHTML =', regex: /\.innerHTML\s*=/ },
      { name: 'document.write(', regex: /document\.write\s*\(/ },
    ];

    const violations: string[] = [];

    for (const file of files) {
      const content = fs.readFileSync(file, 'utf8');
      const rel = path.relative(ROOT, file);

      for (const sink of forbiddenSinks) {
        if (sink.regex.test(content)) {
          violations.push(`${rel}: forbidden sink "${sink.name}"`);
        }
      }
      for (const tracker of TRACKING_PATTERNS) {
        if (tracker.test(content)) {
          violations.push(`${rel}: unauthorized tracking pattern ${tracker}`);
        }
      }
    }

    expect(violations).toEqual([]);
  });

  it('api/v1/docs/docs.js contains zero eval/Function/document.write sinks or tracking SDKs', () => {
    const docsJsPath = path.join(ROOT, 'api/v1/docs/docs.js');
    const content = fs.readFileSync(docsJsPath, 'utf8');

    expect(content).not.toMatch(/\beval\s*\(/);
    expect(content).not.toMatch(/\bnew\s+Function\s*\(/);
    expect(content).not.toMatch(/document\.write\s*\(/);

    for (const tracker of TRACKING_PATTERNS) {
      expect(content).not.toMatch(tracker);
    }
  });

  it('.htaccess enforces strict HTTP security headers including CSP', () => {
    const htaccessPath = path.join(ROOT, '.htaccess');
    expect(fs.existsSync(htaccessPath)).toBe(true);
    const content = fs.readFileSync(htaccessPath, 'utf8');

    expect(content).toContain('X-Content-Type-Options "nosniff"');
    expect(content).toContain('X-Frame-Options "DENY"');
    expect(content).toContain('Referrer-Policy "no-referrer"');
    expect(content).toContain('Permissions-Policy');
    expect(content).toContain('Content-Security-Policy');
    expect(content).toContain("default-src 'self'");
    expect(content).toContain("frame-ancestors 'none'");
  });
});
