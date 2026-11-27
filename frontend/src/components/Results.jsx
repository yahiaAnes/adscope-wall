import { useCallback, useMemo, useState } from 'react';
import { adsToCsv, downloadFile } from '../lib/format';
import { Advertisers, AdsTable, Wall } from './AdViews';
import AdDrawer from './AdDrawer';
import ApifyCost from './ApifyCost';
import { TikTokGrid, TikTokModal } from './TikTok';
import { bar, emptyBox, emptyTitle, ghostButton } from '../lib/ui';

const lc = (s) => String(s || '').toLowerCase();
const viewButton = (on) => 'cursor-pointer rounded-md px-3.5 py-[7px] text-[13.5px] ' + (on ? 'bg-white font-bold text-ink shadow-[0_1px_2px_rgba(0,0,0,0.08)]' : 'bg-transparent font-medium text-muted');

/**
 * منطقة النتائج: 4 عروض (جدار / جدول / معلنون / تيك توك) + بحث وفلاتر محلية + تصدير.
 * البيانات تصل حيّة من الخادم أثناء الجلب، والفلاتر هنا تعمل على ما وصل فقط.
 * تكلفة Apify (search.cost) تُعرض كرقم صغير في الشريط وبانٍ تفصيلي فوق النتائج.
 */
export default function Results({ ads, videos, search, busy, trial, onClearKeywords, keywordCount, canExport = true, showCost = true }) {
  const [view, setView] = useState('wall');
  const [q, setQ] = useState('');
  const [fKind, setFKind] = useState('');
  const [fSort, setFSort] = useState('days');
  const [vSort, setVSort] = useState('api');
  const [adv, setAdv] = useState(null);          // { key, name }
  const [selected, setSelected] = useState(null);
  const [watching, setWatching] = useState(null);

  const shownAds = useMemo(() => {
    const t = lc(q).trim();
    let list = ads.filter((a) => {
      if (fKind && a.kind !== fKind) return false;
      if (adv && (a.page_id || a.page_name) !== adv.key) return false;
      if (t && !lc([a.page_name, a.text, a.title, a.landing_url, a.keyword].join(' ')).includes(t)) return false;
      return true;
    });
    list = [...list].sort(fSort === 'new'
      ? (x, y) => new Date(y.started_at || 0) - new Date(x.started_at || 0)
      : (x, y) => y.days - x.days);
    return list;
  }, [ads, q, fKind, fSort, adv]);

  const shownVideos = useMemo(() => {
    const t = lc(q).trim();
    let list = videos.filter((v) => !t || lc([v.author, v.caption, v.keyword].join(' ')).includes(t));
    if (vSort === 'views') list = [...list].sort((a, b) => b.views - a.views);
    else if (vSort === 'likes') list = [...list].sort((a, b) => b.likes - a.likes);
    return list;
  }, [videos, q, vSort]);

  const closeDrawer = useCallback(() => setSelected(null), []);
  const closeWatch = useCallback(() => setWatching(null), []);

  const hasAny = ads.length > 0 || videos.length > 0;
  const isTik = view === 'tiktok';
  const cost = showCost ? search?.cost : null;
  const adsWanted = !search || (search.sources || []).includes('ads');
  const tikWanted = !search || (search.sources || []).includes('tiktok');

  const exportCsv = () => downloadFile(adsToCsv(shownAds), `adscope-${Date.now()}.csv`, 'text/csv;charset=utf-8');
  const exportJson = () => downloadFile(JSON.stringify(shownAds, null, 2), `adscope-${Date.now()}.json`, 'application/json');

  let body;
  if (isTik) {
    if (!videos.length) {
      body = (
        <div className={emptyBox}>
          <b className={emptyTitle}>{busy && tikWanted ? 'جارٍ جلب الفيديوهات…' : 'لا توجد فيديوهات'}</b>
          {tikWanted ? 'ستظهر فيديوهات تيك توك هنا فور وصولها.' : 'لم تُفعَّل فيديوهات تيك توك في هذا البحث.'}
        </div>
      );
    } else if (!shownVideos.length) {
      body = <div className={emptyBox}><b className={emptyTitle}>لا نتائج</b>غيّر البحث.</div>;
    } else {
      body = <TikTokGrid videos={shownVideos} onWatch={setWatching} />;
    }
  } else if (!ads.length) {
    body = busy && adsWanted
      ? <div className={emptyBox}><b className={emptyTitle}>جارٍ جلب الإعلانات…</b>ستظهر هنا فور وصولها.</div>
      : <div className={emptyBox}><b className={emptyTitle}>{hasAny ? 'لا توجد إعلانات' : 'ابدأ باستخراج الإعلانات'}</b>{hasAny ? 'لا توجد إعلانات لهذه الكلمات.' : 'أضف كلمات مفتاحية في الأعلى واضغط Enter، ثم «استخرج».'}</div>;
  } else if (!shownAds.length) {
    body = <div className={emptyBox}><b className={emptyTitle}>لا نتائج</b>غيّر الفلاتر أو البحث.</div>;
 } else if (view === 'table') {
    body = <AdsTable ads={shownAds} onOpen={setSelected} />;
  } else if (view === 'advs') {
    body = <Advertisers ads={shownAds} onPick={(key, name) => { setAdv({ key, name }); setView('wall'); }} />;
  } else {
    body = <Wall ads={shownAds} onOpen={setSelected} />;
  }

  return (
    <>
      {/* {search?.demo && (
        <div className="demobar">
          ⚠️ هذه <b>بيانات تجريبية</b> وليست من Apify. عامل الطابور (queue:work) يعمل بإعدادات قديمة أو أن ADSCOPE_SOURCE=fake.
          أوقف <code>dev.sh</code> وأعد تشغيله ثم ابحث من جديد.
        </div>
      )} */}
      <div className={bar}>
        <div className="flex gap-1 rounded-lg bg-[#ebe7da] p-[3px]">
          <button className={viewButton(view === 'wall')} onClick={() => setView('wall')}>🧱 الجدار</button>
          <button className={viewButton(view === 'table')} onClick={() => setView('table')}>📋 الجدول</button>
          <button className={viewButton(view === 'advs')} onClick={() => setView('advs')}>🏪 المعلنون</button>
          <button className={viewButton(view === 'tiktok')} onClick={() => setView('tiktok')}>🎵 تيك توك{videos.length ? ` (${videos.length})` : ''}</button>
        </div>
        <input className="min-w-[200px] flex-1 rounded-[10px] border border-line bg-white px-[13px] py-[9px]" value={q} onChange={(e) => setQ(e.target.value)} placeholder={isTik ? 'بحث في الوصف، الحساب…' : 'بحث في النص، المعلن، الرابط…'} />
        {isTik ? (
          <select className={ghostButton} value={vSort} onChange={(e) => setVSort(e.target.value)}>
            <option value="api">كما وصلت من البحث</option>
            <option value="views">الأكثر مشاهدة</option>
            <option value="likes">الأكثر إعجابًا</option>
          </select>
        ) : (
          <>
            <select className={ghostButton} value={fKind} onChange={(e) => setFKind(e.target.value)}>
              <option value="">كل المحتوى</option><option value="video">فيديو فقط</option><option value="image">صور فقط</option>
            </select>
            <select className={ghostButton} value={fSort} onChange={(e) => setFSort(e.target.value)}>
              <option value="days">الأطول تشغيلاً</option><option value="new">الأحدث</option>
            </select>
          </>
        )}
      </div>

      <div className={bar + ' -mt-1.5'}>
        {onClearKeywords && keywordCount > 0 && (
          <>
            <span className="text-[13px] text-muted">{keywordCount} كلمة</span>
            <button className={ghostButton} onClick={onClearKeywords}>مسح الكلمات</button>
          </>
        )}
        <span className="text-[13px] text-muted">
          {hasAny ? `${isTik ? shownVideos.length : shownAds.length} / ${isTik ? videos.length : ads.length} ${isTik ? 'فيديو' : 'إعلان'}` : ''}
        </span>
        {cost ? <ApifyCost cost={cost} compact /> : null}
        {adv && !isTik && <span className="inline-flex items-center gap-1.5 rounded-lg bg-[#ffe3db] py-1 pe-1.5 ps-3 text-[13px] font-bold text-accentDark">🏪 {adv.name} <button className="h-[18px] w-[18px] cursor-pointer rounded-full p-0 text-[11px] font-extrabold text-accentDark" onClick={() => setAdv(null)}>✕</button></span>}
        <span className="flex-1" />
        {canExport && !isTik && ads.length > 0 && (
          <>
            <button className={ghostButton} onClick={exportCsv}>CSV ⬇</button>
            <button className={ghostButton} onClick={exportJson}>JSON ⬇</button>
          </>
        )}
      </div>

      <ApifyCost cost={cost} />

      <div>{body}</div>

      <AdDrawer ads={shownAds} selectedId={selected} onClose={closeDrawer} onSelect={setSelected} />
      <TikTokModal video={watching} onClose={closeWatch} />
    </>
  );
}
