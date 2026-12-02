import { useCallback, useMemo, useState, type ReactNode } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import type { AuthUser, LoginPayload, RegisterPayload } from '@rezella/shared';
import {
  fetchCurrentUser,
  loginAccount,
  logoutAccount,
  registerAccount,
} from './apiClient';
import { AuthContext, type AuthContextValue } from './useAuth';

const TOKEN_STORAGE_KEY = 'rezella_session_token';

function readStoredToken(): string | null {
  try {
    return window.sessionStorage.getItem(TOKEN_STORAGE_KEY);
  } catch {
    return null;
  }
}

function writeStoredToken(token: string | null): void {
  try {
    if (token) {
      window.sessionStorage.setItem(TOKEN_STORAGE_KEY, token);
    } else {
      window.sessionStorage.removeItem(TOKEN_STORAGE_KEY);
    }
  } catch {
    // Ignore storage errors in restricted browser contexts.
  }
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [token, setToken] = useState<string | null>(() => readStoredToken());

  const meQuery = useQuery({
    queryKey: ['me', token],
    queryFn: ({ signal }) => fetchCurrentUser(token!, signal),
    enabled: Boolean(token),
    retry: false,
  });

  const setSession = useCallback(
    (nextToken: string | null, nextUser: AuthUser | null) => {
      writeStoredToken(nextToken);
      setToken(nextToken);
      if (nextToken && nextUser) {
        queryClient.setQueryData(['me', nextToken], { user: nextUser, request_id: '' });
      } else {
        queryClient.removeQueries({ queryKey: ['me'] });
      }
    },
    [queryClient],
  );

  const login = useCallback(
    async (payload: LoginPayload) => {
      const result = await loginAccount(payload);
      setSession(result.token, result.user);
    },
    [setSession],
  );

  const register = useCallback(
    async (payload: RegisterPayload) => {
      const result = await registerAccount(payload);
      setSession(result.token, result.user);
    },
    [setSession],
  );

  const logout = useCallback(async () => {
    const activeToken = token;
    setSession(null, null);
    if (activeToken) {
      try {
        await logoutAccount(activeToken);
      } catch {
        // Local session is already cleared even if token was already revoked.
      }
    }
  }, [setSession, token]);

  const refreshUser = useCallback(async () => {
    if (token) {
      await queryClient.invalidateQueries({ queryKey: ['me', token] });
    }
  }, [queryClient, token]);

  const value = useMemo<AuthContextValue>(
    () => ({
      token,
      user: meQuery.data?.user ?? null,
      isLoadingUser: Boolean(token) && meQuery.isPending,
      isAuthenticated: Boolean(token && meQuery.data?.user),
      login,
      register,
      logout,
      refreshUser,
    }),
    [token, meQuery.data?.user, meQuery.isPending, login, register, logout, refreshUser],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
