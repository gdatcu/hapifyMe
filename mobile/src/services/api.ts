import axios from 'axios';
import * as SecureStore from 'expo-secure-store';

// Production API base URL
export const API_BASE_URL = 'https://apps.qualiadept.eu/hapifyme/api/v1';
export const ASSETS_BASE_URL = 'https://apps.qualiadept.eu/hapifyme/';

const TOKEN_KEY = 'hapifyme_jwt_token';

export const api = axios.create({
  baseURL: API_BASE_URL,
  timeout: 15000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Request interceptor to automatically attach JWT Bearer token
api.interceptors.request.use(async (config) => {
  try {
    const token = await SecureStore.getItemAsync(TOKEN_KEY);
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
  } catch (error) {
    console.warn('Error reading token from SecureStore:', error);
  }
  return config;
});

// Helper to format avatar and image URLs
export const getFullImageUrl = (path?: string | null): string => {
  if (!path) {
    return `${ASSETS_BASE_URL}assets/images/profile_pics/defaults/head_deep_blue.png`;
  }
  if (path.startsWith('http://') || path.startsWith('https://')) {
    return path;
  }
  return `${ASSETS_BASE_URL}${path.replace(/^\//, '')}`;
};

// Token storage helpers
export const saveAuthToken = async (token: string): Promise<void> => {
  await SecureStore.setItemAsync(TOKEN_KEY, token);
};

export const getAuthToken = async (): Promise<string | null> => {
  return await SecureStore.getItemAsync(TOKEN_KEY);
};

export const removeAuthToken = async (): Promise<void> => {
  await SecureStore.deleteItemAsync(TOKEN_KEY);
};

export default api;
