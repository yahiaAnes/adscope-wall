import { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import Logo from '../components/Logo';
import { goButton, ghostButton } from '../lib/ui';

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

export function VerifyEmail() {
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);
  const [err, setErr] = useState('');

  const id = searchParams.get('id');
  const expires = searchParams.get('expires');
  const signature = searchParams.get('signature');

  useEffect(() => {
    // إذا لم توجد باراميترز في الرابط، يعني المستخدم جاء بعد التسجيل فقط ليتحقق من بريده
    if (!id || !expires || !signature) return;

    setBusy(true);
    const qs = `?id=${id}&expires=${expires}&signature=${signature}`;
    fetch(`/api/email/verify/${id}${qs}`, { credentials: 'include' })
      .then(async (r) => {
        if (!r.ok) {
          const d = await r.json().catch(() => ({}));
          throw new Error(d?.message || 'فشل التحقق من البريد الإلكتروني.');
        }
        return r.json();
      })
      .then(() => setDone(true))
      .catch((e) => setErr(e.message))
      .finally(() => setBusy(false));
  }, [id, expires, signature]);

  if (done) {
    return (
      <Shell title="تم التحقق!" sub="بريدك الإلكتروني مؤكد الآن. يمكنك تسجيل الدخول ومتابعة التصفح.">
        <div className="text-center">
          <div className="text-[48px] mb-3">✅</div>
          <button className={goButton + ' w-full'} onClick={() => navigate('/login')}>انتقل إلى تسجيل الدخول</button>
        </div>
      </Shell>
    );
  }

  // إذا كان هناك رابط التحقق ولكن فشل
  if ((id || expires || signature) && err) {
    return (
      <Shell title="فشل التحقق" sub="رابط التحقق غير صالح أو منتهي الصلاحية.">
        <div className="text-center">
          <div className="text-[48px] mb-3">❌</div>
          <p className="mb-4 text-sm text-muted">{err}</p>
          <button className={goButton} onClick={() => navigate('/resend-verification')}>إعادة إرسال رسالة التحقق</button>
          <button className={ghostButton + ' ml-2'} onClick={() => navigate('/login')}>تسجيل الدخول</button>
        </div>
      </Shell>
    );
  }

  // الحالة الافتراضية: بعد التسجيل، يُطلب من المستخدم التحقق من بريده
  return (
    <Shell title="تحقق من بريدك الإلكتروني" sub="لقد أرسلنا رسالة تأكيد إلى بريدك الإلكتروني. يرجى فتح الرسالة والنقر على رابط التحقق لتفعيل حسابك.">
      <div className="text-center">
        <div className="text-[48px] mb-3">📧</div>
        <p className="mb-4 text-sm text-muted">لم تصل الرسالة؟ تحقق من مجلد البريد غير المرغوب فيه (Spam).</p>
        <button className={goButton + ' w-full mb-3'} onClick={() => navigate('/resend-verification')}>إعادة إرسال رسالة التحقق</button>
        <button className={ghostButton + ' w-full'} onClick={() => navigate('/login')}>لديك حساب مؤكد؟ سجّل الدخول</button>
      </div>
    </Shell>
  );
}

export function ResendVerification() {
  const [busy, setBusy] = useState(false);
  const [top, setTop] = useState('');
  const [ok, setOk] = useState('');
  const [email, setEmail] = useState('');

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true); setTop(''); setOk('');
    try {
      const r = await fetch('/api/email/verify/resend', {
        method: 'POST',
        credentials: 'include',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ email }),
      });
      if (!r.ok) {
        const d = await r.json().catch(() => ({}));
        throw new Error(d?.message || 'فشل إعادة الإرسال.');
      }
      setOk('تم إعادة إرسال رسالة التحقق إلى بريدك الإلكتروني.');
    } catch (e) {
      setTop(e.message);
    } finally { setBusy(false); }
  };

  return (
    <Shell title="إعادة إرسال رسالة التحقق" sub="لم تصل إليك رسالة التحقق؟ أدخل بريدك الإلكتروني لإعادة الإرسال.">
      <form onSubmit={submit} noValidate>
        {top && <div className="mb-3.5 rounded-[10px] bg-[#f6dcda] px-3 py-2.5 text-sm font-semibold text-[#a02c25]">{top}</div>}
        {ok && <div className="mb-3.5 rounded-[10px] bg-[#dcfce7] px-3 py-2.5 text-sm font-semibold text-[#166534]">{ok}</div>}
        <label className="mb-3.5 block">
          <span className="mb-1.5 block text-[13px] font-semibold">البريد الإلكتروني</span>
          <input name="email" type="email" dir="ltr" autoComplete="email" value={email} className="w-full rounded-[10px] border border-line bg-white px-3.5 py-3 focus:border-accent focus:outline-none" onChange={(e) => setEmail(e.target.value)} />
        </label>
        <button className={goButton + ' mt-2.5 w-full'} disabled={busy}>{busy ? 'جارٍ الإرسال…' : 'إعادة الإرسال'}</button>
        <p className="mt-[18px] text-center text-sm text-muted">لديك حساب مؤكد؟ <a href="/login" className="font-extrabold text-accentDark no-underline">سجّل الدخول</a></p>
      </form>
    </Shell>
  );
}
