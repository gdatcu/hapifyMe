import { vi } from 'vitest';

export const requestMediaLibraryPermissionsAsync = vi.fn(async () => ({
  granted: true,
  status: 'granted',
}));

export const launchImageLibraryAsync = vi.fn(async () => ({
  canceled: true,
  assets: [],
}));
