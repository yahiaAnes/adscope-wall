import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { errMsg, fieldErrors } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import Logo from '../components/Logo';

function Shell({ title, sub, children, foot }) {
  return (
    <div className="authpage">
      <div className="authcard">
        <div className="authlogo"><Logo /></div>
        <h1>{title}</h1>
        <p className="authsub">{sub}</p>
        {children}
        <div className="authfoot">{foot}</div>
      </div>
    </div>
  );
}

const Field = ({ label, error, ...p }) => (
  <label className="field">
    <span>{label}</span>
    <input {...p} className={error ? 'bad' : ''} />
    {error && <em>{error}</em>}
  </label>
);

export function Login() {
  const { login } = useAuth();
  const nav = useNavigate();
  const loc = useLocation();
  const [f, setF] = useState({ email: '', password: '', remember: true });
  const [errs, setErrs] = useState({});
  const [top, setTop] = useState('');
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
        {top && <div className="formerr">{top}</div>}
        <Field label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="email" value={f.email} error={errs.email}
          onChange={(e) => setF({ ...f, email: e.target.value })} />
        <Field label="كلمة المرور" type="password" dir="ltr" autoComplete="current-password" value={f.password} error={errs.password}
          onChange={(e) => setF({ ...f, password: e.target.value })} />
        <label className="tog"><input type="checkbox" checked={f.remember} onChange={(e) => setF({ ...f, remember: e.target.checked })} /> تذكّرني على هذا الجهاز</label>
        <button className="go wide" disabled={busy}>{busy ? 'جارٍ الدخول…' : 'دخول'}</button>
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
      nav('/app', { replace: true });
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
        {top && <div className="formerr">{top}</div>}
        <Field label="الاسم" autoComplete="name" value={f.name} error={errs.name} onChange={(e) => setF({ ...f, name: e.target.value })} />
        <Field label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="email" value={f.email} error={errs.email}
          onChange={(e) => setF({ ...f, email: e.target.value })} />
        <Field label="كلمة المرور (8 أحرف على الأقل)" type="password" dir="ltr" autoComplete="new-password" value={f.password} error={errs.password}
          onChange={(e) => setF({ ...f, password: e.target.value })} />
        <Field label="تأكيد كلمة المرور" type="password" dir="ltr" autoComplete="new-password" value={f.password_confirmation}
          error={errs.password_confirmation} onChange={(e) => setF({ ...f, password_confirmation: e.target.value })} />
        <button className="go wide" disabled={busy}>{busy ? 'جارٍ الإنشاء…' : 'إنشاء الحساب'}</button>
      </form>
    </Shell>
  );
}
