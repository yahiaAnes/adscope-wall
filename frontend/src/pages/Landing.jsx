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
      <header className="top">
        <Logo />
        <span style={{ flex: 1 }} />
        <Link className="ghost btnlink" to="/login">تسجيل الدخول</Link>
        <Link className="go" to="/register">إنشاء حساب</Link>
      </header>

      <section className="hero">
        <span className="herotag">استعلام مباشر من مكتبة إعلانات ميتا · تيك توك</span>
        <h1>اعرف ما يعلن عنه المنافسون في الجزائر <b>قبل أن تصرف دينارًا</b> على الإعلانات</h1>
        <p>ابحث بكلمات مفتاحية أو بصورة المنتج، وشاهد إعلانات ميتا وفيديوهات تيك توك المرتبطة به في مكان واحد.</p>

        {!showWall && (
          <>
            <div className="trialbox" id="trialbox">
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
            <div className="trialnote">
              {locked
                ? 'الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.'
                : `تجربة واحدة مجانية: حتى ${lim.max_keywords} كلمات، ${lim.ads_per_keyword} إعلانات و${lim.videos_per_keyword} فيديوهات لكل كلمة.`}
            </div>
            {error && <div className="trialerr">{error}</div>}
          </>
        )}
        <div ref={wallRef}>{showWall && <SignupWall />}</div>
      </section>

      {showResults && (
        <main className="trialmain">
          {locked && search && ['completed', 'failed', 'cancelled'].includes(search.status) && <SignupBanner />}
          <Results ads={ads} videos={videos} search={search} busy={busy} trial canExport={false} />
        </main>
      )}

      {!showResults && !showWall && (
        <section className="features">
          {FEATURES.map(([emo, t, d]) => (
            <div className="feat" key={t}><div className="emo">{emo}</div><h3>{t}</h3><p>{d}</p></div>
          ))}
        </section>
      )}

      <footer className="foot">
        وجود إعلان نشط أو استمراره لفترة طويلة لا يعني بالضرورة أن المنتج رابح أو أن الإعلان يحقق مبيعات.
        المنصة تساعدك على اكتشاف الفرص وجمع المؤشرات فقط. الإعلانات والفيديوهات ملك لأصحابها وتُعرض للمرجعية.
      </footer>

      {search && !dockHidden && (
        <ProgressDock search={search} startedAt={startedAt} onStop={session.stop} onClose={() => setDockHidden(true)} />
      )}
    </>
  );
}
