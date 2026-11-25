import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { errMsg } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import Logo from '../components/Logo';
import { goButton } from '../lib/ui';

function Shell({ title, sub, children, foot }) {
  return (
    <div className="grid min-h-screen place-items-center px-5 py-10">
      <div className="w-full max-w-[420px] rounded-[14px] border border-line bg-white p-7 shadow-[0_1px_2px_rgba(32,32,30,0.05)]">
        <div className="mb-3.5"><Logo /></div>
        <h1 className="mb-1 mt-0 text-[22px] font-bold">{title}</h1>
        <p className="mb-[18px] mt-0 text-sm font-normal leading-[1.8] text-muted">{sub}</p>
        {children}
        <div className="mt-[18px] text-center text-sm text-muted [&_a]:font-extrabold [&_a]:text-accentDark [&_a]:no-underline">{foot}</div>
      </div>
    </div>
  );
}

const Field = ({ label, error, ...p }) => (
  <label className="mb-3.5 block">
    <span className="mb-1.5 block text-[13px] font-semibold">{label}</span>
    <input {...p} className={'w-full rounded-[10px] border bg-white px-3.5 py-3 ' + (error ? 'border-bad' : 'border-line') + ' focus:border-accent focus:outline-none'} />
    {error && <em className="mt-1.5 block text-[13px] not-italic text-bad">{error}</em>}
  </label>
);

export function ForgotPassword() {
  const { forgotPassword } = useAuth();
  const [f, setF] = useState({ email: '' });
  const [errs, setErrs] = useState({});
  const [top, setTop] = useState('');
  const [ok, setOk] = useState('');
  const [busy, setBusy] = useState(false);

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true); setErrs({}); setTop(''); setOk('');
    try {
      await forgotPassword(f.email);
      setOk('إذا كان البريد مسجلاً، ستتلقى رابط إعادة تعيين كلمة المرور.');
    } catch (err) {
      const fe = Object.fromEntries(Object.entries(err?.response?.data?.errors || {}).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
      setErrs(fe);
      if (!Object.keys(fe).length) setTop(errMsg(err));
    } finally { setBusy(false); }
  };

  return (
    <Shell title="نسيت كلمة المرور" sub="أدخل بريدك الإلكتروني وسنرسل لك رابطًا لإعادة تعيين كلمة المرور."
      foot={<>تذكرت كلمة المرور؟ <Link to="/login">سجّل الدخول</Link></>}>
      <form onSubmit={submit} noValidate>
        {top && <div className="mb-3.5 rounded-[10px] bg-[#f6dcda] px-3 py-2.5 text-sm font-semibold text-[#a02c25]">{top}</div>}
        {ok && <div className="mb-3.5 rounded-[10px] bg-[#dcfce7] px-3 py-2.5 text-sm font-semibold text-[#166534]">{ok}</div>}
        <Field label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="email" value={f.email} error={errs.email}
          onChange={(e) => setF({ ...f, email: e.target.value })} />
        <button className={goButton + ' mt-2.5 w-full'} disabled={busy}>{busy ? 'جارٍ الإرسال …' : 'إرسال رابط إعادة التعيين'}</button>
      </form>
    </Shell>
  );
}

export function ResetPassword() {
  const { resetPassword } = useAuth();
  const [f, setF] = useState({ email: '', token: '', password: '', password_confirmation: '' });
  const [errs, setErrs] = useState({});
  const [top, setTop] = useState('');
  const [busy, setBusy] = useState(false);

  // استقبل التوكن والبريد من query params إذا كانا موجودين (رابط من البريد الإلكتروني)
  const search = new URLSearchParams(window.location.search);
  if (search.get('email')) f.email = search.get('email');
  if (search.get('token')) f.token = search.get('token');

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true); setErrs({}); setTop('');
    try {
      await resetPassword(f);
      setTop('تم إعادة تعيين كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.');
      setF({ email: '', token: '', password: '', password_confirmation: '' });
    } catch (err) {
      const fe = Object.fromEntries(Object.entries(err?.response?.data?.errors || {}).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
      setErrs(fe);
      if (!Object.keys(fe).length) setTop(errMsg(err));
    } finally { setBusy(false); }
  };

  return (
    <Shell title="إعادة تعيين كلمة المرور" sub="أدخل كلمة المرور الجديدة لحسابك."
      foot={<>تذكرت كلمة المرور؟ <Link to="/login">سجّل الدخول</Link></>}>
      <form onSubmit={submit} noValidate>
        {top && <div className="mb-3.5 rounded-[10px] bg-[#f6dcda] px-3 py-2.5 text-sm font-semibold text-[#a02c25]">{top}</div>}
        <Field label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="email" value={f.email} error={errs.email}
          onChange={(e) => setF({ ...f, email: e.target.value })} />
        <Field label="رمز إعادة التعيين" type="text" dir="ltr" autoComplete="off" value={f.token} error={errs.token}
          onChange={(e) => setF({ ...f, token: e.target.value })} />
        <Field label="كلمة المرور الجديدة (8 أحرف على الأقل)" type="password" dir="ltr" autoComplete="new-password" value={f.password} error={errs.password}
          onChange={(e) => setF({ ...f, password: e.target.value })} />
        <Field label="تأكيد كلمة المرور الجديدة" type="password" dir="ltr" autoComplete="new-password" value={f.password_confirmation}
          error={errs.password_confirmation} onChange={(e) => setF({ ...f, password_confirmation: e.target.value })} />
        <button className={goButton + ' mt-2.5 w-full'} disabled={busy}>{busy ? 'جارٍ إعادة التعيين…' : 'إعادة تعيين كلمة المرور'}</button>
      </form>
    </Shell>
  );
}
