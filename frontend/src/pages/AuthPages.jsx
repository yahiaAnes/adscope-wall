import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { errMsg, fieldErrors } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import GoogleButton from '../components/GoogleButton';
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

export function Login() {
  const { login } = useAuth();
  const nav = useNavigate();
  const loc = useLocation();
  const [f, setF] = useState({ email: '', password: '', remember: true });
  const [errs, setErrs] = useState({});
  const [top, setTop] = useState(() => (new URLSearchParams(loc.search).get('oauth') === 'error'
    ? 'تعذّر تسجيل الدخول باستخدام Google. حاول مرة أخرى.'
    : ''));
  const [busy, setBusy] = useState(false);

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true); setErrs({}); setTop('');
    try {
      await login(f);
      nav(loc.state?.from || '/app', { replace: true });
    } catch (err) {
      const fe = fieldErrors(err);
      setErrs(fe);
      if (!Object.keys(fe).length) setTop(errMsg(err));
    } finally { setBusy(false); }
  };

  return (
    <Shell title="تسجيل الدخول" sub="أهلًا بعودتك. تابع بحثك عن الإعلانات والمنتجات."
      foot={<>ليس لديك حساب؟ <Link to="/register">أنشئ حسابًا مجانيًا</Link></>}>
      <form onSubmit={submit} noValidate>
        {top && <div className="mb-3.5 rounded-[10px] bg-[#f6dcda] px-3 py-2.5 text-sm font-semibold text-[#a02c25]">{top}</div>}
        <GoogleButton redirect={loc.state?.from || '/app'} />
        <Field label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="email" value={f.email} error={errs.email}
          onChange={(e) => setF({ ...f, email: e.target.value })} />
        <Field label="كلمة المرور" type="password" dir="ltr" autoComplete="current-password" value={f.password} error={errs.password}
          onChange={(e) => setF({ ...f, password: e.target.value })} />
        <div className="mt-2.5 flex items-center justify-between">
          <label className="flex cursor-pointer items-center gap-2 text-[13px]"><input type="checkbox" className="accent-accent" checked={f.remember} onChange={(e) => setF({ ...f, remember: e.target.checked })} /> تذكّرني على هذا الجهاز</label>
          <Link to="/forgot-password" className="text-[13px] font-extrabold text-accentDark no-underline">نسيت كلمة المرور؟</Link>
        </div>
        <button className={goButton + ' mt-2.5 w-full'} disabled={busy}>{busy ? 'جارٍ الدخول…' : 'دخول'}</button>
      </form>
    </Shell>
  );
}

export function Register() {
  const { register } = useAuth();
  const nav = useNavigate();
  const [f, setF] = useState({ name: '', email: '', password: '', password_confirmation: '' });
  const [errs, setErrs] = useState({});
  const [top, setTop] = useState('');
  const [busy, setBusy] = useState(false);

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true); setErrs({}); setTop('');
    try {
      await register(f);
      nav('/verify-email', { replace: true });
    } catch (err) {
      const fe = fieldErrors(err);
      setErrs(fe);
      if (!Object.keys(fe).length) setTop(errMsg(err));
    } finally { setBusy(false); }
  };

  return (
    <Shell title="إنشاء حساب" sub="الاستعمال مجاني. أنشئ حسابك وتابع التصفح بلا حدود التجربة."
      foot={<>لديك حساب؟ <Link to="/login">سجّل الدخول</Link></>}>
      <form onSubmit={submit} noValidate>
        {top && <div className="mb-3.5 rounded-[10px] bg-[#f6dcda] px-3 py-2.5 text-sm font-semibold text-[#a02c25]">{top}</div>}
        <GoogleButton redirect="/app" label="إنشاء الحساب باستخدام Google" />
        <Field label="الاسم" autoComplete="name" value={f.name} error={errs.name} onChange={(e) => setF({ ...f, name: e.target.value })} />
        <Field label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="email" value={f.email} error={errs.email}
          onChange={(e) => setF({ ...f, email: e.target.value })} />
        <Field label="كلمة المرور (8 أحرف على الأقل)" type="password" dir="ltr" autoComplete="new-password" value={f.password} error={errs.password}
          onChange={(e) => setF({ ...f, password: e.target.value })} />
        <Field label="تأكيد كلمة المرور" type="password" dir="ltr" autoComplete="new-password" value={f.password_confirmation}
          error={errs.password_confirmation} onChange={(e) => setF({ ...f, password_confirmation: e.target.value })} />
        <button className={goButton + ' mt-2.5 w-full'} disabled={busy}>{busy ? 'جارٍ الإنشاء…' : 'إنشاء الحساب'}</button>
      </form>
    </Shell>
  );
}
