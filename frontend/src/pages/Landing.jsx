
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
  {
    icon: '◉',
    title: 'مكتبة إعلانات ميتا',
    tag: '01 / META ADS',
    color: 'orange',
    description:
      'ادخل إلى عالم إعلانات فيسبوك وإنستغرام. اكتشف النصوص الإعلانية، المعلنين، تاريخ البداية والحالة.',
    detail: 'Facebook + Instagram',
  },
  {
    icon: '♫',
    title: 'فيديوهات تيك توك',
    tag: '02 / TIKTOK',
    color: 'blue',
    description:
      'اكتشف فيديوهات مرتبطة بمنتجاتك. شاهد كيف يقدم الآخرون منتجاتهم واستلهم أفكاراً لإعلاناتك.',
    detail: 'Video inspiration',
  },
  {
    icon: '⌕',
    title: 'بحث بالكلمات والصور',
    tag: '03 / SMART SEARCH',
    color: 'green',
    description:
      'اكتب بالعربية أو الفرنسية أو الإنجليزية، أو ارفع صورة منتجك للعثور على كلمات بحث مناسبة.',
    detail: 'Keywords + image search',
  },
];

const STEPS = [
  {
    n: '01',
    title: 'أدخل المنتج',
    desc: 'اكتب اسم المنتج. الوصف ديالو أو ارفع صورته.',
    icon: '⌕',
  },
  {
    n: '02',
    title: 'استكشف النتائج',
    desc: 'شاهد الإعلانات والفيديوهات المرتبطة به.',
    icon: '◈',
  },
  {
    n: '03',
    title: 'حلّل واستلهم',
    desc: 'اجمع الأفكار والمؤشرات قبل إطلاق حملتك.',
    icon: '↗',
  },
];

const FAQS = [
  ['ما هي AdScope؟',
    'منصة تساعد أصحاب المتاجر والمسوقين في الجزائر على البحث عن المنتجات واستكشاف إعلانات ميتا وفيديوهات تيك توك المرتبطة بها.'],
  ['هل يمكن البحث بصورة المنتج؟',
    'نعم، يمكنك رفع صورة المنتج للمساعدة في استخراج كلمات مفتاحية مناسبة للبحث.'],
  ['هل يمكنني التجربة دون حساب؟',
    'نعم، يمكنك البدء بتجربة مجانية واحدة دون إنشاء حساب. بعد استهلاكها، يمكنك التسجيل لمتابعة استخدام المنصة.'],
  ['هل الإعلان النشط يعني أن المنتج مربح؟',
    'لا. نشاط الإعلان أو استمراره لا يثبت وجود مبيعات أو أرباح. استخدم هذه البيانات كمؤشرات بحثية فقط.'],
  ['ما المنصات التي تدعمها الخدمة؟',
    'تتيح المنصة استكشاف إعلانات فيسبوك وإنستغرام من مكتبة إعلانات ميتا، بالإضافة إلى فيديوهات تيك توك المرتبطة بكلمات البحث.'],
];

function Reveal({ children, className = '', delay = 0 }) {
  const ref = useRef(null);
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const node = ref.current;
    if (!node) return;

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setVisible(true);
          observer.disconnect();
        }
      },
      { threshold: 0.12 }
    );

    observer.observe(node);
    return () => observer.disconnect();
  }, []);

  return (
    <div
      ref={ref}
      className={`reveal ${visible ? 'reveal-visible' : ''} ${className}`}
      style={{ '--reveal-delay': `${delay}ms` }}
    >
      {children}
    </div>
  );
}

function SectionIntro({ eyebrow, title, description }) {
  return (
    <div className="mb-12 max-w-[650px]" dir="rtl">
      <div className="mb-5 flex items-center gap-3">
        <span className="h-[2px] w-9 bg-[#FBB430]" />
        <span className="text-xs font-black tracking-[1.5px] text-[#A16D12]">
          {eyebrow}
        </span>
      </div>
      <h2 className="mb-5 text-3xl font-black leading-[1.6] tracking-tight sm:text-5xl">
        {title}
      </h2>
      <p className="max-w-[540px] text-sm leading-8 text-[#77746D] sm:text-base">
        {description}
      </p>
    </div>
  );
}

export default function Landing() {
  const { user, loading } = useAuth();
  const cfg = useConfig();
  const lim = cfg.limits.trial;

  const session = useSearchSession('trial');

  const {
    search,
    ads,
    videos,
    busy,
    error,
    setError,
    trialUsed,
    setTrialUsed,
    startedAt,
  } = session;

  const [kws, setKws] = useState([]);
  const [imageId, setImageId] = useState(null);
  const [ready, setReady] = useState(false);
  const [dockHidden, setDockHidden] = useState(false);

  const wallRef = useRef(null);

  useEffect(() => {
    let alive = true;

    http.get('/api/trial/status')
      .then(({ data }) => {
        if (!alive) return;

        if (data.used && data.search_id) {
          session.load(data.search_id);
        } else if (data.used) {
          setTrialUsed(true);
        }
      })
      .catch(() => {})
      .finally(() => alive && setReady(true));

    return () => {
      alive = false;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useEffect(() => {
    setDockHidden(false);
  }, [search?.id]);

  if (!loading && user) return <Navigate to="/app" replace />;

  const locked = trialUsed || (!!search && search.status !== 'failed');

  const submit = (merged) => {
    setError('');

    if (locked) {
      wallRef.current?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      });
      return;
    }

    if (!merged.length) {
      setError('أضف كلمة مفتاحية واحدة على الأقل، أو ارفع صورة المنتج.');
      return;
    }

    session.start({
      keywords: merged,
      sources: ['ads', 'tiktok'],
      image_id: imageId,
    });
  };

  const showResults = !!search || ads.length > 0 || videos.length > 0;
  const showWall = trialUsed && !search;

  return (
    <div className="creative-page min-h-screen overflow-hidden bg-[#F5F1E8] text-[#20221F]" dir="rtl">
      <style>{`
        .creative-page {
          --ink: #20221F;
          --paper: #F5F1E8;
          --yellow: #FBB430;
          --blue: #32B9D7;
        }

        html {
          scroll-behavior: smooth;
        }

        .reveal {
          opacity: 0;
          transform: translateY(28px);
          transition:
            opacity .75s cubic-bezier(.2,.7,.2,1),
            transform .75s cubic-bezier(.2,.7,.2,1);
          transition-delay: var(--reveal-delay, 0ms);
        }

        .reveal-visible {
          opacity: 1;
          transform: translateY(0);
        }

        .float-slow {
          animation: floatSlow 5s ease-in-out infinite;
        }

        .float-delayed {
          animation: floatSlow 6s ease-in-out infinite 1.3s;
        }

        .wiggle {
          animation: wiggle 4s ease-in-out infinite;
        }

        .marquee-track {
          animation: marquee 28s linear infinite;
          width: max-content;
        }

        .marquee-track:hover {
          animation-play-state: paused;
        }

        .hero-doodle {
          animation: doodle 5s ease-in-out infinite;
          transform-origin: center;
        }

        .feature-card {
          transition: transform .35s ease, box-shadow .35s ease;
        }

        .feature-card:hover {
          transform: translateY(-8px) rotate(-.5deg);
          box-shadow: 8px 12px 0 rgba(32,34,31,.10);
        }

        .faq-item[open] .faq-plus {
          transform: rotate(45deg);
          background: #FBB430;
        }

        @keyframes floatSlow {
          0%, 100% { transform: translateY(0) rotate(0); }
          50% { transform: translateY(-13px) rotate(3deg); }
        }

        @keyframes wiggle {
          0%, 100% { transform: rotate(-3deg); }
          50% { transform: rotate(3deg); }
        }

        @keyframes marquee {
          from { transform: translateX(0); }
          to { transform: translateX(50%); }
        }

        @keyframes doodle {
          0%, 100% { transform: rotate(-4deg) scale(1); }
          50% { transform: rotate(4deg) scale(1.06); }
        }

        @media (prefers-reduced-motion: reduce) {
          .reveal, .float-slow, .float-delayed, .wiggle,
          .marquee-track, .hero-doodle {
            animation: none !important;
            transition: none !important;
          }
          .reveal {
            opacity: 1;
            transform: none;
          }
          html { scroll-behavior: auto; }
        }
      `}</style>

      <TopLine search={search} />

      {/* NAVIGATION */}
      <header className="sticky top-0 z-50 border-b border-[#20221F]/10 bg-[#F5F1E8]/90 backdrop-blur-xl">
        <div className="mx-auto flex h-[76px] max-w-[1250px] items-center gap-5 px-5 sm:px-8">
          <Logo />

          <nav className="hidden flex-1 items-center justify-center gap-8 text-sm font-bold text-[#77746D] lg:flex">
            <a href="#features" className="transition hover:text-[#D18A0B]">اكتشف المنصة</a>
            <a href="#how" className="transition hover:text-[#D18A0B]">كيف تعمل؟</a>
            <a href="#faq" className="transition hover:text-[#D18A0B]">الأسئلة الشائعة</a>
          </nav>

          <div className="mr-auto flex items-center gap-2">
            <Link
              className={ghostButton + ' inline-flex items-center no-underline text-xs sm:text-sm'}
              to="/login"
            >
              دخول
            </Link>
            <Link
              className={goButton + ' inline-flex items-center no-underline text-xs sm:text-sm'}
              to="/register"
            >
              إنشاء حساب <span className="mr-1">↗</span>
            </Link>
          </div>
        </div>
      </header>

      {/* HERO */}
      <section className="relative px-5 pb-20 pt-14 sm:px-8 sm:pb-28 sm:pt-20">
        <div className="pointer-events-none absolute -right-32 top-16 h-80 w-80 rounded-full bg-[#FBB430]/15 blur-[100px]" />
        <div className="pointer-events-none absolute -left-28 top-32 h-72 w-72 rounded-full bg-[#32B9D7]/10 blur-[100px]" />

        <div className="relative mx-auto grid max-w-[1200px] items-center gap-12 lg:grid-cols-[1.15fr_.85fr]">

          {/* HERO TEXT */}
          <div className="relative z-10 text-right" dir="rtl">
            <div className="mb-8 inline-flex rotate-[-1deg] items-center gap-2 border-2 border-[#20221F] bg-white px-4 py-2 text-xs font-black shadow-[3px_3px_0_#20221F]">
              <span className="h-2 w-2 rounded-full bg-[#FBB430]" />
              مساحة بحثك عن المنتجات الرابحة
            </div>

            <h1 className="mb-7 text-[38px] font-black leading-[1.65] tracking-[-1.5px] sm:text-5xl lg:text-[61px] lg:leading-[1.55]">
              اعرف ما يعلن عنه المنافسون في الجزائر{" "}
              <span className="relative inline-block -rotate-[1.5deg] rounded-xl bg-[#FBB430] px-3 pb-1 text-[#14161C] shadow-[0_6px_0_rgba(0,0,0,0.25)]">
                قبل أن تصرف دينارًا
              </span>{" "}
              على الإعلانات
            </h1>

            <p className="mb-8 max-w-[620px] text-base leading-9 text-[#6F6D66] sm:text-lg">
              لا تدخل السوق وأنت مغمض العينين. ابحث عن المنتجات، اكتشف
              إعلانات المنافسين، وشاهد أفكار الفيديوهات التي يمكنك
              الاستلهام منها.
            </p>

            <div className="mb-9 flex flex-wrap items-center gap-4">
              <a
                href="#trialbox"
                className="inline-flex items-center gap-3 rounded-xl border-2 border-[#20221F] bg-[#20221F] px-7 py-4 text-sm font-black text-white no-underline shadow-[4px_4px_0_#FBB430] transition hover:-translate-y-1 hover:shadow-[6px_7px_0_#FBB430]"
              >
                جرّب البحث مجاناً
                <span className="text-[#FBB430]">←</span>
              </a>

              <a
                href="#how"
                className="inline-flex items-center gap-2 text-sm font-bold text-[#55534D] underline decoration-[#FBB430] decoration-2 underline-offset-8"
              >
                كيف تعمل المنصة؟
              </a>
            </div>

            <div className="flex flex-wrap gap-x-6 gap-y-3 text-xs font-bold text-[#77746D]">
              <span>✓ بدون بطاقة بنكية</span>
              <span>✓ بحث بالعربية والفرنسية</span>
              <span>✓ بحث بالصورة</span>
            </div>

            {/* Decorative handwritten arrow */}
            <svg
              className="hero-doodle absolute -bottom-16 left-4 hidden w-28 text-[#D99518] lg:block"
              viewBox="0 0 120 70"
              fill="none"
              aria-hidden="true"
            >
              <path
                d="M5 10 C 50 0, 110 15, 75 55 M75 55 L73 35 M75 55 L94 43"
                stroke="currentColor"
                strokeWidth="3"
                strokeLinecap="round"
                strokeLinejoin="round"
              />
            </svg>
          </div>

          {/* HERO VISUAL */}
          <div className="relative mx-auto w-full max-w-[460px] lg:mr-auto">
            <div className="absolute -right-7 top-10 h-40 w-40 rounded-full border-2 border-dashed border-[#D9A344]/50" />
            <div className="absolute -bottom-8 -left-6 h-32 w-32 rounded-full bg-[#32B9D7]/15 blur-2xl" />

            {/* Main visual */}
            <div className="relative rotate-[2deg] rounded-[26px] border-2 border-[#20221F] bg-[#20221F] p-3 shadow-[12px_14px_0_rgba(32,34,31,.13)]">
              <div className="overflow-hidden rounded-[17px] bg-[#EAE5DA]">
                <div className="flex items-center justify-between border-b border-black/10 px-4 py-3">
                  <span className="text-[10px] font-black tracking-widest text-[#77746D]">PRODUCT RADAR</span>
                  <span className="flex items-center gap-1.5 text-[10px] font-bold text-[#287D5B]">
                    <span className="h-2 w-2 rounded-full bg-[#38A875]" />
                    LIVE RESEARCH
                  </span>
                </div>

                <div className="p-4">
                  <div className="mb-4 flex items-center gap-3 rounded-xl border border-black/10 bg-white p-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#FBB430]/20 text-xl">⌕</div>
                    <div className="flex-1">
                      <div className="mb-1 text-[9px] font-bold text-[#AAA59A]">SEARCHING FOR</div>
                      <div className="text-xs font-black text-[#252620]">منتجات جديدة...</div>
                    </div>
                    <span className="text-[#D18A0B]">↗</span>
                  </div>

                  <div className="grid grid-cols-2 gap-3">
                    <div className="rounded-xl bg-white p-3">
                      <div className="mb-3 flex items-center justify-between">
                        <span className="text-[10px] font-bold text-[#77746D]">META ADS</span>
                        <span>🧱</span>
                      </div>
                      <div className="mb-2 h-20 overflow-hidden rounded-lg bg-[#E9E4D9]">
                        <div className="flex h-full items-center justify-center text-4xl">📦</div>
                      </div>
                      <div className="h-1.5 w-4/5 rounded-full bg-[#E6E2DA]" />
                      <div className="mt-2 h-1.5 w-2/5 rounded-full bg-[#FBB430]" />
                    </div>

                    <div className="rounded-xl bg-white p-3">
                      <div className="mb-3 flex items-center justify-between">
                        <span className="text-[10px] font-bold text-[#77746D]">TIKTOK</span>
                        <span>🎵</span>
                      </div>
                      <div className="mb-2 flex h-20 items-center justify-center rounded-lg bg-[#C9EAF0] text-4xl">🎬</div>
                      <div className="h-1.5 w-4/5 rounded-full bg-[#E6E2DA]" />
                      <div className="mt-2 h-1.5 w-3/5 rounded-full bg-[#32B9D7]" />
                    </div>
                  </div>

                  <div className="mt-3 flex items-center justify-between rounded-xl bg-[#FBB430] p-3">
                    <div>
                      <div className="text-[9px] font-black text-[#6E4C0A]">YOUR NEXT MOVE</div>
                      <div className="mt-1 text-xs font-black text-[#20221F]">اكتشف أفكاراً جديدة</div>
                    </div>
                    <span className="text-xl">↗</span>
                  </div>
                </div>
              </div>
            </div>

            {/* Floating stickers */}
            <div className="float-slow absolute -right-5 top-4 z-20 rotate-[-9deg] rounded-xl border-2 border-[#20221F] bg-[#FBB430] px-4 py-3 shadow-[3px_4px_0_#20221F]">
              <div className="text-[9px] font-black">FIND IT.</div>
              <div className="text-sm font-black">حلّلها!</div>
            </div>

            <div className="float-delayed absolute -bottom-8 -left-4 z-20 rotate-[7deg] rounded-xl border-2 border-[#20221F] bg-white px-4 py-3 shadow-[3px_4px_0_#20221F]">
              <div className="text-[9px] font-bold text-[#888]">SEARCH SMARTER</div>
              <div className="text-sm font-black">ليس مجرد بحث 🔥</div>
            </div>

            <div className="wiggle absolute -left-7 top-1/2 z-20 hidden h-14 w-14 items-center justify-center rounded-full border-2 border-[#20221F] bg-[#32B9D7] text-2xl font-black lg:flex">
              ✳
            </div>
          </div>
        </div>

        {/* SEARCH BOX */}
        <div id="trialbox" className="relative z-20 mx-auto mt-24 max-w-[960px] scroll-mt-28">
          {!showWall && (
            <div className="rounded-[20px] border-2 border-[#20221F] bg-white p-4 shadow-[8px_8px_0_#20221F] sm:p-7">
              <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                  <div className="text-lg font-black">هيا نبداو البحث؟</div>
                  <div className="mt-1 text-xs text-[#88847B]">
                    اكتب كلمة أو ارفع صورة. الباقي علينا.
                  </div>
                </div>
                <span className="rotate-[-2deg] border border-[#E4C37D] bg-[#FFF6DE] px-3 py-2 text-[10px] font-black text-[#96640E]">
                  YOUR FREE SEARCH ✦
                </span>
              </div>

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

              <div className="mt-4 flex flex-wrap justify-center gap-x-6 gap-y-2 border-t border-black/10 pt-4 text-xs text-[#858078]">
                {locked ? (
                  <span>التجربة المجانية مستهلكة. سجّل للمتابعة.</span>
                ) : (
                  <>
                    <span>حتى {lim.max_keywords} كلمات</span>
                    <span>{lim.ads_per_keyword} إعلانات لكل كلمة</span>
                    <span>{lim.videos_per_keyword} فيديوهات لكل كلمة</span>
                  </>
                )}
              </div>
            </div>
          )}

          {error && (
            <div className="mt-4 rounded-xl bg-[#F6DCDA] px-4 py-3 text-sm font-bold text-[#A02C25]">
              {error}
            </div>
          )}

          <div ref={wallRef} className="mt-4">
            {showWall && <SignupWall />}
          </div>
        </div>
      </section>

      {/* RESULTS */}
      {showResults && (
        <main className="mx-auto max-w-[1400px] px-4 pb-[140px] pt-5 sm:px-8">
          {locked && search && ['completed', 'failed', 'cancelled'].includes(search.status) && (
            <SignupBanner />
          )}
          <Results
            ads={ads}
            videos={videos}
            search={search}
            busy={busy}
            trial
            canExport={false}
          />
        </main>
      )}

      {!showResults && !showWall && (
        <>
          {/* MOVING STRIP */}
          <div className="overflow-hidden border-y-2 border-[#20221F] bg-[#FBB430] py-4">
            <div className="marquee-track flex items-center gap-8 whitespace-nowrap" dir="ltr">
              {Array.from({ length: 2 }).map((_, i) => (
                <div key={i} className="flex items-center gap-8 text-sm font-black tracking-wide text-[#20221F]">
                  <span>META ADS</span><span>✳</span>
                  <span>TIKTOK RESEARCH</span><span>✳</span>
                  <span>PRODUCT HUNTING</span><span>✳</span>
                  <span>COMPETITOR INSIGHTS</span><span>✳</span>
                  <span>SMART SEARCH</span><span>✳</span>
                  <span>ECOMMERCE ALGERIA</span><span>✳</span>
                </div>
              ))}
            </div>
          </div>

          {/* FEATURES */}
          <section id="features" className="scroll-mt-24 px-5 py-24 sm:px-8">
            <div className="mx-auto max-w-[1200px]">
              <Reveal>
                <SectionIntro
                  eyebrow="THE TOOLBOX / 01"
                  title={<>ثلاث أدوات. <span className="text-[#D99518]">رؤية أوضح للسوق.</span></>}
                  description="كل شيء تحتاجه للبحث عن المنتجات واستكشاف المنافسة، بدون التنقل بين عشرات المواقع."
                />
              </Reveal>

              <div className="grid gap-5 md:grid-cols-3">
                {FEATURES.map((f, i) => (
                  <Reveal key={f.tag} delay={i * 120}>
                    <article className={`feature-card relative h-full overflow-hidden rounded-[20px] border-2 border-[#20221F] p-7 ${f.color === 'orange' ? 'bg-[#FBB430]' : f.color === 'blue' ? 'bg-[#BCE9EE]' : 'bg-[#E1E9C9]'}`}>
                      <div className="mb-12 flex items-center justify-between">
                        <span className="text-[10px] font-black tracking-widest">{f.tag}</span>
                        <span className="text-3xl">{f.icon}</span>
                      </div>

                      <h3 className="mb-4 text-2xl font-black">{f.title}</h3>
                      <p className="mb-8 text-sm leading-8 text-[#41423C]">{f.description}</p>

                      <div className="flex items-center justify-between border-t border-black/20 pt-4">
                        <span className="text-[10px] font-bold">{f.detail}</span>
                        <span className="text-xl">↗</span>
                      </div>

                      <span className="pointer-events-none absolute -bottom-16 -left-12 h-36 w-36 rounded-full border-[20px] border-black/[0.035]" />
                    </article>
                  </Reveal>
                ))}
              </div>
            </div>
          </section>

          {/* HOW IT WORKS */}
          <section id="how" className="scroll-mt-24 bg-[#EAE5D9] px-5 py-24 sm:px-8">
            <div className="mx-auto max-w-[1150px]">
              <Reveal>
                <SectionIntro
                  eyebrow="NO COMPLICATED PROCESS / 02"
                  title={<>من الفكرة إلى البحث. <span className="text-[#D99518]">ببساطة.</span></>}
                  description="ما تحتاجش خبرة تقنية ولا خطوات معقدة. ثلاث خطوات فقط."
                />
              </Reveal>

              <div className="grid gap-5 md:grid-cols-3">
                {STEPS.map((step, i) => (
                  <Reveal key={step.n} delay={i * 130}>
                    <div className="relative border-t-2 border-[#20221F] pt-6">
                      <div className="mb-7 flex items-center justify-between">
                        <span className="text-5xl font-black text-[#D4CDBD]">{step.n}</span>
                        <span className="flex h-14 w-14 items-center justify-center rounded-full border-2 border-[#20221F] bg-[#FBB430] text-2xl font-black">
                          {step.icon}
                        </span>
                      </div>
                      <h3 className="mb-3 text-xl font-black">{step.title}</h3>
                      <p className="text-sm leading-8 text-[#77746D]">{step.desc}</p>
                    </div>
                  </Reveal>
                ))}
              </div>
            </div>
          </section>

          {/* EDITORIAL BENEFITS */}
          <section className="px-5 py-24 sm:px-8">
            <div className="mx-auto grid max-w-[1200px] gap-12 lg:grid-cols-2 lg:items-center">
              <Reveal>
                <div className="relative rotate-[-2deg] border-2 border-[#20221F] bg-[#32B9D7] p-7 shadow-[10px_10px_0_#20221F] sm:p-10">
                  <span className="absolute -right-4 -top-5 rotate-[8deg] bg-[#FBB430] px-4 py-2 text-xs font-black shadow-[2px_3px_0_#20221F]">
                    THINK BEFORE YOU SPEND ✳
                  </span>

                  <div className="mb-10 text-xs font-black tracking-widest">A BETTER WAY TO RESEARCH</div>
                  <h3 className="mb-6 text-4xl font-black leading-[1.6] sm:text-5xl">
                    ميش كل منتج عليه إعلان يستاهل دراهمك.
                  </h3>
                  <p className="max-w-[420px] text-sm font-medium leading-8 text-[#28434A]">
                    اجمع المؤشرات، افهم طريقة المنافسين في التسويق،
                    وادرس المحتوى قبل أن تتخذ قرارك.
                  </p>

                  <div className="mt-12 flex items-center justify-between border-t-2 border-black/20 pt-5">
                    <span className="text-xs font-black">RESEARCH. THINK. DECIDE.</span>
                    <span className="text-3xl">↗</span>
                  </div>
                </div>
              </Reveal>

              <div dir="rtl">
                <Reveal>
                  <SectionIntro
                    eyebrow="WHY IT MATTERS / 03"
                    title={<>البحث الجيد يوفر عليك <span className="text-[#D99518]">قرارات عشوائية.</span></>}
                    description="المنصة ليست آلة لتوقع الأرباح. إنها مساحة تجمع لك مؤشرات تساعدك على فهم السوق."
                  />
                </Reveal>

                <div className="space-y-5">
                  {[
                    ['01', 'افهم المنافسة', 'اكتشف كيف يقدم المنافسون منتجاتهم وما نوع الرسائل الإعلانية التي يستخدمونها.'],
                    ['02', 'استلهم أفكاراً', 'ابحث عن زوايا تسويقية وأفكار فيديوهات جديدة لمنتجاتك.'],
                    ['03', 'وفّر وقتك', 'اجمع بيانات البحث من أكثر من منصة في مكان واحد.'],
                  ].map(([n, title, desc], i) => (
                    <Reveal key={n} delay={i * 100}>
                      <div className="flex gap-5 border-b border-[#DCD6CA] pb-5">
                        <span className="text-sm font-black text-[#D99518]">{n}</span>
                        <div>
                          <h3 className="mb-2 font-black">{title}</h3>
                          <p className="text-sm leading-7 text-[#77746D]">{desc}</p>
                        </div>
                      </div>
                    </Reveal>
                  ))}
                </div>
              </div>
            </div>
          </section>

          {/* AUDIENCE */}
          <section className="bg-[#20221F] px-5 py-24 text-[#F5F1E8] sm:px-8">
            <div className="mx-auto max-w-[1200px]">
              <Reveal>
                <div className="mb-12 flex flex-wrap items-end justify-between gap-6">
                  <div dir="rtl">
                    <div className="mb-4 text-xs font-black tracking-widest text-[#FBB430]">MADE FOR ECOMMERCE</div>
                    <h2 className="text-3xl font-black sm:text-5xl">لمن هذه المساحة؟</h2>
                  </div>
                  <p className="max-w-[370px] text-sm leading-8 text-white/55" dir="rtl">
                    لكل شخص يريد أن يفهم ما يحدث في سوق التجارة الإلكترونية قبل اتخاذ قراراته.
                  </p>
                </div>
              </Reveal>

              <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {[
                  ['🛍️', 'أصحاب المتاجر'],
                  ['📢', 'المسوقون'],
                  ['🚀', 'الباحثون عن المنتجات'],
                  ['🎥', 'صناع المحتوى'],
                ].map(([icon, title], i) => (
                  <Reveal key={title} delay={i * 100}>
                    <div className="group rounded-xl border border-white/15 p-6 transition hover:-translate-y-2 hover:border-[#FBB430] hover:bg-white/[0.06]">
                      <div className="mb-8 text-3xl transition group-hover:scale-125">{icon}</div>
                      <h3 className="text-sm font-black">{title}</h3>
                    </div>
                  </Reveal>
                ))}
              </div>
            </div>
          </section>

          {/* FAQ */}
          <section id="faq" className="scroll-mt-24 px-5 py-24 sm:px-8">
            <div className="mx-auto grid max-w-[1150px] gap-12 lg:grid-cols-[.8fr_1.2fr]">
              <Reveal>
                <div dir="rtl">
                  <div className="mb-5 text-xs font-black tracking-widest text-[#A16D12]">GOOD QUESTIONS / 04</div>
                  <h2 className="mb-5 text-4xl font-black leading-[1.5]">
                    عندك سؤال؟
                    <br />
                    <span className="text-[#D99518]">خلينا نجاوبك.</span>
                  </h2>
                  <p className="max-w-[340px] text-sm leading-8 text-[#77746D]">
                    كل ما تحتاج معرفته حول البحث، المنصة والتجربة المجانية.
                  </p>
                  <div className="wiggle mt-8 inline-block rotate-[-3deg] border-2 border-[#20221F] bg-[#FBB430] px-5 py-3 text-sm font-black shadow-[4px_4px_0_#20221F]">
                    لا يوجد سؤال غبي ✳
                  </div>
                </div>
              </Reveal>

              <div className="space-y-3">
                {FAQS.map(([q, a], i) => (
                  <Reveal key={q} delay={i * 70}>
                    <details className="faq-item group border-b border-[#DCD6CA] py-5">
                      <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-right text-sm font-black leading-7 marker:hidden">
                        {q}
                        <span className="faq-plus flex h-9 w-9 flex-none items-center justify-center rounded-full border border-[#20221F] text-lg transition">
                          +
                        </span>
                      </summary>
                      <p className="mt-4 max-w-[600px] text-sm leading-8 text-[#77746D]">
                        {a}
                      </p>
                    </details>
                  </Reveal>
                ))}
              </div>
            </div>
          </section>

          {/* FINAL CTA */}
          <section className="px-5 pb-24 sm:px-8">
            <Reveal>
              <div className="relative mx-auto max-w-[1200px] overflow-hidden rounded-[24px] border-2 border-[#20221F] bg-[#FBB430] px-6 py-16 text-center shadow-[8px_8px_0_#20221F] sm:px-12 sm:py-20">
                <div className="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full border-[35px] border-black/[0.06]" />
                <div className="pointer-events-none absolute -bottom-32 -left-20 h-72 w-72 rounded-full border-[35px] border-black/[0.06]" />

                <div className="relative">
                  <div className="mb-6 inline-block rotate-[-3deg] border-2 border-[#20221F] bg-white px-4 py-2 text-[10px] font-black shadow-[3px_3px_0_#20221F]">
                    YOUR NEXT PRODUCT STARTS HERE
                  </div>

                  <h2 className="mx-auto mb-5 max-w-[720px] text-3xl font-black leading-[1.6] sm:text-5xl">
                    جاهز تشوف السوق بعين مختلفة؟
                  </h2>

                  <p className="mx-auto mb-9 max-w-[550px] text-sm leading-8 text-[#5D471D]">
                    ابدأ تجربتك المجانية واكتشف ما يمكن أن تجده في عالم إعلانات المنتجات.
                  </p>

                  <a
                    href="#trialbox"
                    className="inline-flex items-center gap-3 rounded-xl border-2 border-[#20221F] bg-[#20221F] px-8 py-4 text-sm font-black text-white no-underline shadow-[4px_4px_0_white] transition hover:-translate-y-1"
                  >
                    هيا نبداو البحث
                    <span className="text-[#FBB430]">←</span>
                  </a>
                </div>
              </div>
            </Reveal>
          </section>

          {/* FOOTER */}
          <footer className="border-t-2 border-[#20221F] bg-[#EAE5D9] px-5 py-10 sm:px-8">
            <div className="mx-auto flex max-w-[1200px] flex-col items-center justify-between gap-6 sm:flex-row">
              <div className="text-center sm:text-right">
                <Logo />
                <p className="mt-3 text-xs leading-7 text-[#77746D]">
                  بحث أذكى. أفكار أفضل. قرارات مدروسة.
                </p>
              </div>

              <div className="flex flex-wrap justify-center gap-5 text-xs font-bold text-[#77746D]">
                <a href="#features">المميزات</a>
                <a href="#how">كيف تعمل؟</a>
                <a href="#faq">الأسئلة الشائعة</a>
                <Link to="/login">تسجيل الدخول</Link>
                <Link to="/register">إنشاء حساب</Link>
              </div>
            </div>

            <div className="mx-auto mt-8 max-w-[1200px] border-t border-[#20221F]/15 pt-6 text-center text-[11px] leading-7 text-[#89857C]">
              © {new Date().getFullYear()} AdScope. جميع الحقوق محفوظة.
              <br />
              وجود إعلان نشط أو استمراره لفترة طويلة لا يعني بالضرورة أن المنتج مربح أو أن الإعلان يحقق مبيعات.
              المنصة تساعدك على اكتشاف الفرص وجمع المؤشرات.
            </div>
          </footer>
        </>
      )}

      {search && !dockHidden && (
        <ProgressDock
          search={search}
          startedAt={startedAt}
          onStop={session.stop}
          onClose={() => setDockHidden(true)}
        />
      )}
    </div>
  );
}
