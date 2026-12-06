import { beforeEach, describe, expect, it, vi } from 'vitest';
import * as SecureStore from 'expo-secure-store';
import {
  API_BASE_URL,
  ASSETS_BASE_URL,
  api,
  getAuthToken,
  getFullImageUrl,
  removeAuthToken,
  saveAuthToken,
} from '../../mobile/src/services/api';

describe('Layer 1 — Mobile API Service & Token Persistence', () => {
  beforeEach(() => {
    (SecureStore as any).__resetSecureStore?.();
  });

  it('configures HTTPS production API and asset base URLs', () => {
    expect(API_BASE_URL).toMatch(/^https:\/\//);
    expect(ASSETS_BASE_URL).toMatch(/^https:\/\//);
    expect(api.defaults.baseURL).toBe(API_BASE_URL);
    expect(api.defaults.timeout).toBeGreaterThan(0);
  });

  it('formats avatar and media URLs safely across null, relative, and absolute inputs', () => {
    expect(getFullImageUrl(null)).toBe(
      `${ASSETS_BASE_URL}assets/images/profile_pics/defaults/head_deep_blue.png`
    );
    expect(getFullImageUrl(undefined)).toBe(
      `${ASSETS_BASE_URL}assets/images/profile_pics/defaults/head_deep_blue.png`
    );
    expect(getFullImageUrl('')).toBe(
      `${ASSETS_BASE_URL}assets/images/profile_pics/defaults/head_deep_blue.png`
    );
    expect(getFullImageUrl('https://cdn.example.com/pic.jpg')).toBe(
      'https://cdn.example.com/pic.jpg'
    );
    expect(getFullImageUrl('http://cdn.example.com/pic.jpg')).toBe(
      'http://cdn.example.com/pic.jpg'
    );
    expect(getFullImageUrl('/assets/images/pic.png')).toBe(
      `${ASSETS_BASE_URL}assets/images/pic.png`
    );
    expect(getFullImageUrl('assets/images/pic.png')).toBe(
      `${ASSETS_BASE_URL}assets/images/pic.png`
    );
  });

  it('saves, retrieves, and removes JWT auth token via SecureStore', async () => {
    expect(await getAuthToken()).toBeNull();

    await saveAuthToken('jwt-token-abc');
    expect(await getAuthToken()).toBe('jwt-token-abc');

    await removeAuthToken();
    expect(await getAuthToken()).toBeNull();
  });

  it('attaches Authorization Bearer header via request interceptor when token exists', async () => {
    await saveAuthToken('secret-jwt-123');
    const handlers = (api.interceptors.request as any).handlers;
    const interceptor = handlers[0].fulfilled;

    const config = await interceptor({ headers: {} });
    expect(config.headers.Authorization).toBe('Bearer secret-jwt-123');
  });

  it('recovers gracefully when SecureStore throws during request interception', async () => {
    const warnSpy = vi.spyOn(console, 'warn').mockImplementation(() => {});
    vi.mocked(SecureStore.getItemAsync).mockRejectedValueOnce(new Error('Keystore corrupted'));

    const handlers = (api.interceptors.request as any).handlers;
    const interceptor = handlers[0].fulfilled;

    const config = await interceptor({ headers: {} });
    expect(config.headers.Authorization).toBeUndefined();
    expect(warnSpy).toHaveBeenCalled();

    warnSpy.mockRestore();
  });
});
