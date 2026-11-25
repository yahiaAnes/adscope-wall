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

  const resendVerification = useCallback(async () => {
    await http.post('/api/email/verify/resend');
  }, []);

  const forgotPassword = useCallback(async (email) => {
    await http.post('/api/password/forgot', { email });
  }, []);

  const resetPassword = useCallback(async (payload) => {
    await http.post('/api/password/reset', payload);
  }, []);

  const value = useMemo(() => ({
    user, loading, login, register, logout,
    resendVerification, forgotPassword, resetPassword,
  }), [user, loading, login, register, logout, resendVerification, forgotPassword, resetPassword]);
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
