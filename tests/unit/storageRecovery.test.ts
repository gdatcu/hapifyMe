import { describe, expect, it } from 'vitest';

const STORAGE_THEME_KEY = 'hapifyme_docs_theme';
const STORAGE_TOKEN_KEY = 'hapifyme_docs_jwt';

function readSafeTheme(storage: Storage): 'dark' | 'light' {
  try {
    const raw = storage.getItem(STORAGE_THEME_KEY);
    return raw === 'light' || raw === 'dark' ? raw : 'dark';
  } catch {
    return 'dark';
  }
}

function readSafeJson<T>(storage: Storage, key: string, fallback: T): T {
  try {
    const raw = storage.getItem(key);
    if (!raw) return fallback;
    return JSON.parse(raw) as T;
  } catch {
    return fallback;
  }
}

describe('Layer 1 — Storage & Corrupted localStorage Recovery', () => {
  it('recovers cleanly to default dark theme when localStorage has corrupted values', () => {
    localStorage.setItem(STORAGE_THEME_KEY, '{not-valid-json');
    expect(readSafeTheme(localStorage)).toBe('dark');

    localStorage.setItem(STORAGE_THEME_KEY, 'neon-broken');
    expect(readSafeTheme(localStorage)).toBe('dark');

    localStorage.setItem(STORAGE_THEME_KEY, 'light');
    expect(readSafeTheme(localStorage)).toBe('light');
  });

  it('recovers cleanly from malformed JSON payloads in localStorage', () => {
    localStorage.setItem('hapifyme_cached_feed', '<<<corrupted{{{');
    const result = readSafeJson(localStorage, 'hapifyme_cached_feed', []);
    expect(result).toEqual([]);
  });

  it('handles storage read/write and clearing for auth tokens', () => {
    localStorage.setItem(STORAGE_TOKEN_KEY, 'eyJhbGciOiJIUzI1NiJ9.payload.sig');
    expect(localStorage.getItem(STORAGE_TOKEN_KEY)).toContain('eyJ');

    localStorage.removeItem(STORAGE_TOKEN_KEY);
    expect(localStorage.getItem(STORAGE_TOKEN_KEY)).toBeNull();
  });
});
