import { createContext, useContext } from 'react';
import type { AuthUser, LoginPayload, RegisterPayload } from '@rezella/shared';

export interface AuthContextValue {
  token: string | null;
  user: AuthUser | null;
  isLoadingUser: boolean;
  isAuthenticated: boolean;
  login: (payload: LoginPayload) => Promise<void>;
  register: (payload: RegisterPayload) => Promise<void>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
}

export const AuthContext = createContext<AuthContextValue | null>(null);

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return ctx;
}
