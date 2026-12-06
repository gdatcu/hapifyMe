import fs from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import { colors } from '../../mobile/src/theme/colors';

const ROOT = process.cwd();

function readJsonDataset(relativePath: string) {
  const fullPath = path.resolve(ROOT, relativePath);
  expect(fs.existsSync(fullPath), `Missing dataset: ${relativePath}`).toBe(true);
  const raw = fs.readFileSync(fullPath, 'utf8');
  // Ensure clean UTF-8 without Unicode replacement characters (mojibake guard)
  expect(raw.includes('\uFFFD'), `Corrupted UTF-8 in ${relativePath}`).toBe(false);
  return JSON.parse(raw);
}

describe('Layer 1 — Static JSON Datasets & Schema Integrity', () => {
  it('validates api/v1/docs/openapi.json schema, methods, and status responses', () => {
    const spec = readJsonDataset('api/v1/docs/openapi.json');

    expect(spec.openapi).toMatch(/^3\.\d+\.\d+$/);
    expect(spec.info?.title).toBeTruthy();
    expect(spec.info?.version).toBeTruthy();
    expect(Array.isArray(spec.servers)).toBe(true);
    expect(spec.servers.length).toBeGreaterThan(0);

    const paths = Object.entries<Record<string, any>>(spec.paths || {});
    expect(paths.length).toBeGreaterThan(10);

    const allowedMethods = new Set(['get', 'post', 'put', 'patch', 'delete', 'options', 'head']);
    for (const [route, pathItem] of paths) {
      expect(route.startsWith('/')).toBe(true);
      const ops = Object.entries(pathItem).filter(([key]) => allowedMethods.has(key));
      expect(ops.length, `No HTTP operations on ${route}`).toBeGreaterThan(0);
      for (const [method, op] of ops) {
        expect(op.summary || op.description, `Missing summary for ${method.toUpperCase()} ${route}`).toBeTruthy();
        expect(op.responses && Object.keys(op.responses).length, `Missing responses for ${method.toUpperCase()} ${route}`).toBeGreaterThan(0);
      }
    }

    expect(spec.components?.schemas).toBeDefined();
    expect(Object.keys(spec.components.schemas).length).toBeGreaterThan(0);
  });

  it('validates legacy OpenAPI/Swagger JSON specs in api-docs/', () => {
    const resolved = readJsonDataset('api-docs/hapifyMe-hapifyMe-1.0.4-resolved.json');
    const swagger = readJsonDataset('api-docs/hapifyMe-hapifyMe-1.0.4-swagger.json');

    for (const doc of [resolved, swagger]) {
      expect(doc.openapi || doc.swagger).toBeTruthy();
      expect(doc.info?.title).toBeTruthy();
      expect(Object.keys(doc.paths || {}).length).toBeGreaterThan(0);
    }
  });

  it('validates mobile/app.json Expo & Android release configuration', () => {
    const appJson = readJsonDataset('mobile/app.json');

    expect(appJson.expo?.name).toBe('hapifyMe');
    expect(appJson.expo?.slug).toBe('hapifyme');
    expect(appJson.expo?.version).toMatch(/^\d+\.\d+\.\d+$/);
    expect(appJson.expo?.android?.package).toBe('com.qualiadept.hapifyme');
    expect(Number.isInteger(appJson.expo?.android?.versionCode)).toBe(true);
    expect(appJson.expo?.android?.versionCode).toBeGreaterThan(0);
    expect(appJson.expo?.plugins).toContain('./plugins/withAndroidReleaseSigning');
  });

  it('validates mobile/eas.json build profiles', () => {
    const eas = readJsonDataset('mobile/eas.json');
    expect(eas.build).toBeDefined();
    expect(eas.build.production).toBeDefined();
  });

  it('validates mobile theme color tokens format', () => {
    const colorPattern = /^(#[0-9a-fA-F]{6}|rgba?\(.+\))$/;
    for (const [token, value] of Object.entries(colors)) {
      expect(value, `Invalid color token ${token}: ${value}`).toMatch(colorPattern);
    }
  });
});
