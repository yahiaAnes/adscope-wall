import { Navigate, Route, Routes } from 'react-router-dom';
import { GuestRoute, ProtectedRoute } from './auth/AuthContext';
import AppPage from './pages/AppPage';
import { Login, Register } from './pages/AuthPages';
import { VerifyEmail, ResendVerification } from './pages/VerifyEmail';
import { ForgotPassword, ResetPassword } from './pages/PasswordPages';
import Landing from './pages/Landing';

export default function App() {
  return (
    <Routes>
      <Route path="/" element={<Landing />} />
      <Route path="/login" element={<GuestRoute><Login /></GuestRoute>} />
      <Route path="/register" element={<GuestRoute><Register /></GuestRoute>} />
      <Route path="/verify-email" element={<GuestRoute><VerifyEmail /></GuestRoute>} />
      <Route path="/resend-verification" element={<GuestRoute><ResendVerification /></GuestRoute>} />
      <Route path="/forgot-password" element={<GuestRoute><ForgotPassword /></GuestRoute>} />
      <Route path="/reset-password" element={<GuestRoute><ResetPassword /></GuestRoute>} />
      <Route path="/app" element={<ProtectedRoute><AppPage /></ProtectedRoute>} />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
