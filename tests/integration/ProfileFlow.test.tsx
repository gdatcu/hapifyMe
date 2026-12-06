import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import * as SecureStore from 'expo-secure-store';
import { AuthProvider } from '../../mobile/src/context/AuthContext';
import { ProfileScreen } from '../../mobile/src/screens/ProfileScreen';
import { api } from '../../mobile/src/services/api';

describe('Layer 2 — ProfileScreen & Auth Lifecycle Integration Flow', () => {
  const mockNavigate = vi.fn();

  beforeEach(() => {
    vi.restoreAllMocks();
    mockNavigate.mockReset();
    (SecureStore as any).__resetSecureStore?.();
  });

  it('auto-authenticates from SecureStore, loads user profile & posts, navigates to Settings, and logs out', async () => {
    const user = userEvent.setup();
    await SecureStore.setItemAsync('hapifyme_jwt_token', 'persisted-jwt-123');

    vi.spyOn(api, 'get').mockImplementation(async (url: string) => {
      if (url === '/auth/me') {
        return {
          data: {
            success: true,
            data: {
              user: {
                id: 7,
                username: 'qa_engineer',
                first_name: 'Elena',
                last_name: 'Popescu',
                name: 'Elena Popescu',
                num_posts: 12,
                num_likes: 34,
                friends_count: 8,
              },
            },
          },
        } as any;
      }
      if (url === '/users/qa_engineer/posts') {
        return {
          data: {
            success: true,
            data: [],
          },
        } as any;
      }
      return { data: { success: false } } as any;
    });

    const postSpy = vi.spyOn(api, 'post').mockResolvedValue({ data: { success: true } } as any);

    render(
      <AuthProvider>
        <ProfileScreen navigation={{ navigate: mockNavigate }} />
      </AuthProvider>
    );

    await waitFor(() => {
      expect(screen.getByTestId('profile-full-name')).toHaveTextContent('Elena Popescu');
      expect(screen.getByTestId('profile-handle')).toHaveTextContent('@qa_engineer');
      expect(screen.getByTestId('profile-stat-posts')).toHaveTextContent('12');
      expect(screen.getByTestId('profile-stat-likes')).toHaveTextContent('34');
    });

    // Navigate to Settings
    await user.click(screen.getByTestId('profile-settings'));
    expect(mockNavigate).toHaveBeenCalledWith('Settings');

    // Trigger Logout and verify SecureStore token removal
    await user.click(screen.getByTestId('profile-logout'));
    await waitFor(() => {
      expect(postSpy).toHaveBeenCalledWith('/auth/logout');
      expect(SecureStore.deleteItemAsync).toHaveBeenCalledWith('hapifyme_jwt_token');
    });
  });
});
