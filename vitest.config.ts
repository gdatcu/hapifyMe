import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      'react-native': path.resolve(__dirname, 'tests/mocks/react-native.tsx'),
      '@expo/vector-icons': path.resolve(__dirname, 'tests/mocks/expo-vector-icons.tsx'),
      'expo-secure-store': path.resolve(__dirname, 'tests/mocks/expo-secure-store.ts'),
      'expo-image-picker': path.resolve(__dirname, 'tests/mocks/expo-image-picker.ts'),
      'axios': path.resolve(__dirname, 'mobile/node_modules/axios'),
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./src/test/setup.ts'],
    include: [
      'tests/unit/**/*.test.{ts,tsx}',
      'tests/integration/**/*.test.{ts,tsx}',
      'tests/security/**/*.test.{ts,tsx}',
    ],
    exclude: ['tests/e2e/**', 'tests/appium/**', 'node_modules/**', 'mobile/node_modules/**'],
    coverage: {
      provider: 'v8',
      reporter: ['text', 'html', 'json-summary'],
      reportsDirectory: './coverage',
      include: ['mobile/src/**/*.{ts,tsx}'],
      exclude: ['mobile/src/types/**'],
    },
  },
});
