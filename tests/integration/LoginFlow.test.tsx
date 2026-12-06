import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import * as SecureStore from 'expo-secure-store';
import { AuthProvider, useAuth } from '../../mobile/src/context/AuthContext';
import { LoginScreen } from '../../mobile/src/screens/LoginScreen';
import { api } from '../../mobile/src/services/api';

const AuthStateProbe = () => {
  const { user, token } = useAuth();
  return (
    <div>
      <span data-testid="auth-user">{user ? user.username : 'anonymous'}</span>
      <span data-testid="auth-token">{token || 'none'}</span>
    </div>
  );
};

describe('Layer 2 — Login & AuthProvider Integration Flow', () => {
  const mockNavigate = vi.fn();

  beforeEach(() => {
    vi.restoreAllMocks();
    mockNavigate.mockReset();
    (SecureStore as any).__resetSecureStore?.();
  });

  it('shows validation error when submitting empty credentials', async () => {
    const user = userEvent.setup();
    render(
      <AuthProvider>
        <LoginScreen navigation={{ navigate: mockNavigate }} />
      </AuthProvider>
    );

    await user.click(screen.getByTestId('login-submit'));
    expect(screen.getByTestId('login-error')).toHaveTextContent(
      'Please enter both email/username and password'
    );
  });

  it('displays server error message when login fails', async () => {
    const user = userEvent.setup();
    vi.spyOn(api, 'post').mockResolvedValueOnce({
      data: { success: false, message: 'Invalid credentials' },
    } as any);

    render(
      <AuthProvider>
        <LoginScreen navigation={{ navigate: mockNavigate }} />
      </AuthProvider>
    );

    await user.type(screen.getByTestId('login-email'), 'wrong@hapifyme.test');
    await user.type(screen.getByTestId('login-password'), 'badpass');
    await user.click(screen.getByTestId('login-submit'));

    await waitFor(() => {
      expect(screen.getByTestId('login-error')).toHaveTextContent('Invalid credentials');
    });
    expect(SecureStore.setItemAsync).not.toHaveBeenCalled();
  });

  it('persists JWT token and updates AuthContext on successful login', async () => {
    const user = userEvent.setup();
    vi.spyOn(api, 'post').mockResolvedValueOnce({
      data: {
        success: true,
        data: {
          token: 'jwt-valid-token-999',
          user: {
            id: 42,
            username: 'test_automat',
            first_name: 'Test',
            last_name: 'Automat',
            name: 'Test Automat',
          },
        },
      },
    } as any);

    render(
      <AuthProvider>
        <LoginScreen navigation={{ navigate: mockNavigate }} />
        <AuthStateProbe />
      </AuthProvider>
    );

    await user.type(screen.getByTestId('login-email'), 'test_automat');
    await user.type(screen.getByTestId('login-password'), 'Secret123!');
    await user.click(screen.getByTestId('login-submit'));

    await waitFor(() => {
      expect(screen.getByTestId('auth-user')).toHaveTextContent('test_automat');
      expect(screen.getByTestId('auth-token')).toHaveTextContent('jwt-valid-token-999');
    });
    expect(SecureStore.setItemAsync).toHaveBeenCalledWith(
      'hapifyme_jwt_token',
      'jwt-valid-token-999'
    );
  });

  it('navigates to Register screen when clicking Sign Up', async () => {
    const user = userEvent.setup();
    render(
      <AuthProvider>
        <LoginScreen navigation={{ navigate: mockNavigate }} />
      </AuthProvider>
    );

    await user.click(screen.getByTestId('login-go-register'));
    expect(mockNavigate).toHaveBeenCalledWith('Register');
  });
});
