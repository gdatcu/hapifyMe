import React, { createContext, useState, useEffect, useContext, ReactNode } from 'react';
import { User } from '../types';
import api, { saveAuthToken, removeAuthToken, getAuthToken } from '../services/api';

interface AuthContextType {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  login: (login: string, password: string) => Promise<{ success: boolean; message?: string }>;
  register: (data: any) => Promise<{ success: boolean; message?: string }>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType>({} as AuthContextType);

export const AuthProvider: React.FC<{ children: ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  // Auto-login on app launch if token exists in SecureStore
  useEffect(() => {
    const bootstrapAsync = async () => {
      try {
        const storedToken = await getAuthToken();
        if (storedToken) {
          setToken(storedToken);
          // Fetch user profile from /auth/me
          const response = await api.get('/auth/me');
          if (response.data?.success && response.data?.data?.user) {
            setUser(response.data.data.user);
          } else {
            // Token invalid or expired
            await removeAuthToken();
            setToken(null);
            setUser(null);
          }
        }
      } catch (e) {
        console.warn('Auto-login failed or offline:', e);
      } finally {
        setIsLoading(false);
      }
    };

    bootstrapAsync();
  }, []);

  const login = async (loginInput: string, passwordInput: string) => {
    try {
      const response = await api.post('/auth/login', {
        email: loginInput,
        password: passwordInput,
      });

      if (response.data?.success) {
        const { token: receivedToken, user: receivedUser } = response.data.data;
        await saveAuthToken(receivedToken);
        setToken(receivedToken);
        setUser(receivedUser);
        return { success: true };
      }
      return { success: false, message: response.data?.message || 'Login failed' };
    } catch (error: any) {
      const msg = error.response?.data?.message || error.message || 'Network error';
      return { success: false, message: msg };
    }
  };

  const register = async (formData: any) => {
    try {
      const response = await api.post('/auth/register', formData);
      if (response.data?.success) {
        const { token: receivedToken, user: receivedUser } = response.data.data;
        await saveAuthToken(receivedToken);
        setToken(receivedToken);
        setUser(receivedUser);
        return { success: true };
      }
      return { success: false, message: response.data?.message || 'Registration failed' };
    } catch (error: any) {
      const msg = error.response?.data?.message || error.message || 'Registration error';
      return { success: false, message: msg };
    }
  };

  const logout = async () => {
    try {
      await api.post('/auth/logout');
    } catch (e) {
      // Ignore network errors on logout
    } finally {
      await removeAuthToken();
      setToken(null);
      setUser(null);
    }
  };

  const refreshProfile = async () => {
    try {
      const response = await api.get('/auth/me');
      if (response.data?.success && response.data?.data?.user) {
        setUser(response.data.data.user);
      }
    } catch (e) {
      console.warn('Failed to refresh profile:', e);
    }
  };

  return (
    <AuthContext.Provider value={{ user, token, isLoading, login, register, logout, refreshProfile }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => useContext(AuthContext);
