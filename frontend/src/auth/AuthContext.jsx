import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { http } from '../api/client';

const Ctx = createContext(null);
export const useAuth = () => useContext(Ctx);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let alive = true;
    http.get('/api/me')
      .then((r) => alive && setUser(r.data.user))
      .catch(() => alive && setUser(null))
      .finally(() => alive && setLoading(false));
    return () => { alive = false; };
  }, []);

  // Returning from Google OAuth: reload the user once the session cookie is set.
  useEffect(() => {
    const oauth = new URLSearchParams(window.location.search).get('oauth');
    if (oauth === 'success' || oauth === 'error') {
      http.get('/api/me')
        .then((r) => setUser(r.data.user))
        .catch(() => {});
      // Remove the ?oauth=... marker so a reload doesn't re-trigger.
      const url = new URL(window.location.href);
      url.searchParams.delete('oauth');
      window.history.replaceState({}, '', url.pathname + url.search + url.hash);
    }
  }, []);

  const login = useCallback(async (payload) => {
    const r = await http.post('/api/login', payload);
    setUser(r.data.user);
  }, []);

  const register = useCallback(async (payload) => {
    const r = await http.post('/api/register', payload);
    setUser(r.data.user);
  }, []);

  const logout = useCallback(async () => {
    try { await http.post('/api/logout'); } finally { setUser(null); }
  }, []);

  const resendVerification = useCallback(async (email) => {
    await http.post('/api/email/verify/resend', { email });
  }, []);

  const forgotPassword = useCallback(async (email) => {
    await http.post('/api/password/forgot', { email });
  }, []);

  const resetPassword = useCallback(async (payload) => {
    await http.post('/api/password/reset', payload);
  }, []);

  // Re-fetch the current user (e.g. after the Google OAuth redirect back to the SPA).
  const refresh = useCallback(async () => {
    const r = await http.get('/api/me');
    setUser(r.data.user);
    return r.data.user;
  }, []);

  const value = useMemo(() => ({
    user, loading, login, register, logout, refresh,
    resendVerification, forgotPassword, resetPassword,
  }), [user, loading, login, register, logout, refresh, resendVerification, forgotPassword, resetPassword]);
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

const Splash = () => <div className="grid min-h-screen place-items-center text-[28px] text-muted">…</div>;

export function ProtectedRoute({ children }) {
  const { user, loading } = useAuth();
  const loc = useLocation();
  if (loading) return <Splash />;
  return user ? children : <Navigate to="/login" replace state={{ from: loc.pathname }} />;
}

export function GuestRoute({ children }) {
  const { user, loading } = useAuth();
  if (loading) return <Splash />;
  return user ? <Navigate to="/app" replace /> : children;
}
