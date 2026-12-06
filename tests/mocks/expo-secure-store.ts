import { vi } from 'vitest';

const store = new Map<string, string>();

export const setItemAsync = vi.fn(async (key: string, value: string) => {
  store.set(key, value);
});

export const getItemAsync = vi.fn(async (key: string) => {
  return store.has(key) ? store.get(key)! : null;
});

export const deleteItemAsync = vi.fn(async (key: string) => {
  store.delete(key);
});

export const __resetSecureStore = () => {
  store.clear();
  setItemAsync.mockClear();
  getItemAsync.mockClear();
  deleteItemAsync.mockClear();
};
