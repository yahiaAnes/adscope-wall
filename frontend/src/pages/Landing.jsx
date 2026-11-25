import { useEffect, useRef, useState } from 'react';
import { Link, Navigate } from 'react-router-dom';
import { http } from '../api/client';
import { useConfig } from '../api/config';
import { useAuth } from '../auth/AuthContext';
import Logo from '../components/Logo';
import ProgressDock, { TopLine } from '../components/ProgressDock';
import Results from '../components/Results';
import SearchBox from '../components/SearchBox';
import { SignupBanner, SignupWall } from '../components/SignupWall';
import { useSearchSession } from '../hooks/useSearchSession';
import { ghostButton, goButton } from '../lib/ui';

const FEATURES = [
  ['🔎', 'ابحث بالكلمات أو بصورة المنتج', 'اكتب عدة كلمات بالعربية أو الفرنسية أو الإنجليزية دفعة واحدة، أو ارفع صورة المنتج لنستخرج لك الكلمات.'],
  ['🧱', 'جدار إعلانات ميتا', 'إعلانات فيسبوك وإنستغرام في الجزائر في مكان واحد: النص، المعلن، تاريخ البداية، الحالة، ورابط الإعلان الأصلي.'],
  ['🎵', 'فيديوهات تيك توك المرجعية', 'فيديوهات مرتبطة بنفس المنتج تشاهدها عبر المشغّل الرسمي لإلهامك في صناعة إعلانك.'],
];

export default function Landing() {
  const { user, loading } = useAuth();
  const cfg = useConfig();
  const lim = cfg.limits.trial;

  const session = useSearchSession('trial');
  const { search, ads, videos, busy, error, setError, trialUsed, setTrialUsed, startedAt } = session;

  const [kws, setKws] = useState([]);
  const [imageId, setImageId] = useState(null);
  const [ready, setReady] = useState(false);
  const [dockHidden, setDockHidden] = useState(false);
  const wallRef = useRef(null);

  // عند فتح الصفحة: هل استُهلكت التجربة؟ وإن كان لهذا المتصفح بحث سابق أعد عرضه.
  useEffect(() => {
    let alive = true;
    http.get('/api/trial/status')
      .then(({ data }) => {
        if (!alive) return;
        if (data.used && data.search_id) session.load(data.search_id);
        else if (data.used) setTrialUsed(true);
      })
      .catch(() => {})
      .finally(() => alive && setReady(true));
    return () => { alive = false; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useEffect(() => { setDockHidden(false); }, [search?.id]);

  if (!loading && user) return <Navigate to="/app" replace />;

  // التجربة مستهلكة ما لم يفشل البحث بسبب المزوّد (الخادم يحرّرها عندئذٍ)
  const locked = trialUsed || (!!search && search.status !== 'failed');

  const submit = (merged) => {
    setError('');
    if (locked) { wallRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    if (!merged.length) { setError('أضف كلمة مفتاحية واحدة على الأقل، أو ارفع صورة المنتج.'); return; }
    session.start({ keywords: merged, sources: ['ads', 'tiktok'], image_id: imageId });
  };

  const showResults = !!search || ads.length > 0 || videos.length > 0;
  const showWall = trialUsed && !search;

  return (
    <>
      <TopLine search={search} />
      <header className="sticky top-0 z-50 flex items-center gap-3.5 border-b border-line bg-[rgba(245,242,234,0.92)] px-5 py-3 backdrop-blur-[10px]">
        <Logo />
        <span className="flex-1" />
        <Link className={ghostButton + ' inline-flex items-center no-underline'} to="/login">تسجيل الدخول</Link>
        <Link className={goButton} to="/register">إنشاء حساب</Link>
      </header>

      <section className="relative mx-auto max-w-[860px] px-[18px] pb-[30px] pt-14 text-center before:absolute before:inset-x-0 before:top-0 before:h-px before:bg-line before:content-[''] max-[900px]:pt-[30px]">
        <div className="text-center" dir="rtl">
          {/* Badge */}
          <span className="mb-6 inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/5 px-[13px] py-[6px] text-[12.5px] font-semibold tracking-[0.2px] before:h-[7px] before:w-[7px] before:flex-none before:rounded-full before:bg-[#FBB430] before:content-['']">
            استعلام مباشر من مكتبة إعلانات ميتا · وفيديوهات تيك توك
          </span>

          {/* Headline */}
          <h1 className="mx-auto mb-5 mt-0 max-w-[820px] text-[clamp(26px,4.6vw,44px)] font-extrabold leading-[1.6] tracking-[-0.4px]">
            اعرف ما يعلن عنه المنافسون في الجزائر{" "}
            <span className="relative inline-block -rotate-[1.5deg] rounded-xl bg-[#FBB430] px-3 pb-1 text-[#14161C] shadow-[0_6px_0_rgba(0,0,0,0.25)]">
              قبل أن تصرف دينارًا
            </span>{" "}
            على الإعلانات
          </h1>

          {/* Subtitle */}
          <p className="mx-auto mb-8 mt-0 max-w-[620px] text-[clamp(15px,2vw,19px)] font-normal leading-[2] text-black/85">
            ابحث بكلمات مفتاحية أو بصورة المنتج، وشاهد إعلانات ميتا وفيديوهات تيك توك المرتبطة به{" "}
            <span className="relative inline-block whitespace-nowrap">
              في مكان واحد
              <svg
                aria-hidden="true"
                viewBox="0 0 200 12"
                preserveAspectRatio="none"
                className="absolute -bottom-2 left-0 h-[10px] w-full text-[#1EB6F0]"
              >
                <path
                  d="M3 8 C 50 3, 120 3, 197 6"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="4"
                  strokeLinecap="round"
                />
              </svg>
            </span>
            .
          </p>
        </div>
        {!showWall && (
          <>
            <div className="flex items-stretch gap-2.5 rounded-[13px] border border-line bg-white p-2.5 text-right shadow-[0_1px_2px_rgba(32,32,30,0.05)] max-[900px]:flex-col" id="trialbox">
              <SearchBox
                mode="trial"
                kws={kws}
                setKws={setKws}
                maxKeywords={lim.max_keywords}
                busy={busy || !ready}
                locked={locked}
                onSubmit={submit}
                onImageId={setImageId}
                goLabel={locked ? '🔒 سجّل للمتابعة' : '🔍 جرّب الآن'}
              />
            </div>
            <div className="mt-3 text-[13.5px] font-normal text-muted">
              {locked
                ? 'الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.'
                : `تجربة واحدة مجانية: حتى ${lim.max_keywords} كلمات، ${lim.ads_per_keyword} إعلانات و${lim.videos_per_keyword} فيديوهات لكل كلمة.`}
            </div>
            {error && <div className="mx-auto mt-3 max-w-[560px] rounded-[10px] bg-[#f6dcda] px-3.5 py-2.5 text-sm font-semibold text-[#a02c25]">{error}</div>}
          </>
        )}
        <div ref={wallRef}>{showWall && <SignupWall />}</div>
      </section>

      {showResults && (
        <main className="mx-auto max-w-[1400px] px-[18px] pb-[140px] pt-2.5">
          {locked && search && ['completed', 'failed', 'cancelled'].includes(search.status) && <SignupBanner />}
          <Results ads={ads} videos={videos} search={search} busy={busy} trial canExport={false} />
        </main>
      )}

      {!showResults && !showWall && (
        <section className="mx-auto mt-2.5 grid max-w-[1000px] grid-cols-3 gap-3.5 p-[18px] max-[900px]:grid-cols-1">
          {FEATURES.map(([emo, t, d]) => (
            <div className="rounded-[13px] border border-line bg-white p-5" key={t}><div className="text-[26px]">{emo}</div><h3 className="mb-1.5 mt-2 text-base font-bold">{t}</h3><p className="m-0 text-sm font-normal leading-[1.8] text-muted">{d}</p></div>
          ))}
        </section>
      )}

      <footer className="mx-auto mt-[30px] max-w-[760px] px-[18px] pb-[150px] text-center text-[13px] leading-[1.9] text-muted">
        وجود إعلان نشط أو استمراره لفترة طويلة لا يعني بالضرورة أن المنتج رابح أو أن الإعلان يحقق مبيعات.
        المنصة تساعدك على اكتشاف الفرص وجمع المؤشرات.
      </footer>

      {search && !dockHidden && (
        <ProgressDock search={search} startedAt={startedAt} onStop={session.stop} onClose={() => setDockHidden(true)} />
      )}
    </>
  );
}
