import { useEffect, useRef, useState } from 'react';
import { fmtDate, safeUrl } from '../lib/format';
import { Avatar } from './AdViews';

function Stage({ media, idx, onPick }) {
  if (!media.length) return <div className="stage"><span className="none">لا توجد وسائط لهذا الإعلان</span></div>;
  const x = media[Math.min(idx, media.length - 1)];
  return (
    <>
      <div className="stage">
        {x.type === 'video'
          ? <video key={x.src} controls playsInline autoPlay preload="metadata" poster={x.poster || undefined} referrerPolicy="no-referrer"><source src={x.src} type="video/mp4" /></video>
          : <img key={x.src} src={x.src} referrerPolicy="no-referrer" alt="" onError={(e) => { e.currentTarget.replaceWith(Object.assign(document.createElement('span'), { className: 'none', textContent: 'تعذر تحميل الصورة' })); }} />}
      </div>
      {media.length > 1 && (
        <div className="thumbs">
          {media.map((y, j) => (
            <button key={j} className={j === idx ? 'on' : ''} onClick={() => onPick(j)}>
              {y.type === 'video'
                ? <>{y.poster ? <img src={y.poster} referrerPolicy="no-referrer" alt="" /> : null}<span className="v">▶</span></>
                : <img src={y.src} referrerPolicy="no-referrer" alt="" />}
            </button>
          ))}
        </div>
      )}
    </>
  );
}

export default function AdDrawer({ ads, selectedId, onClose, onSelect }) {
  const [mIdx, setMIdx] = useState(0);
  const body = useRef(null);
  const open = selectedId != null;
  const cur = open ? ads.findIndex((a) => a.id === selectedId) : -1;
  const ad = cur >= 0 ? ads[cur] : null;

  useEffect(() => { setMIdx(0); }, [selectedId]);

  useEffect(() => {
    if (!open) return undefined;
    const onKey = (e) => {
      if (e.key === 'Escape') onClose();
      if (e.key === 'ArrowLeft' && cur < ads.length - 1) onSelect(ads[cur + 1].id);
      if (e.key === 'ArrowRight' && cur > 0) onSelect(ads[cur - 1].id);
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [open, cur, ads, onClose, onSelect]);

  // أغلق الدرج وأوقف الفيديو لو اختفى الإعلان من القائمة (بعد تغيير الفلاتر)
  useEffect(() => { if (open && cur < 0) onClose(); }, [open, cur, onClose]);

  const media = ad?.media || [];
  const m = media[Math.min(mIdx, Math.max(0, media.length - 1))];

  return (
    <>
      <div id="veil" className={open ? 'show' : ''} onClick={onClose} />
      <div id="drawer" className={open ? 'show' : ''}>
        <div className="dh">
          <button title="السابق" disabled={cur <= 0} onClick={() => onSelect(ads[cur - 1].id)}>›</button>
          <button title="التالي" disabled={cur < 0 || cur >= ads.length - 1} onClick={() => onSelect(ads[cur + 1].id)}>‹</button>
          <div className="t">{ad ? `${ad.page_name} · ${cur + 1}/${ads.length}` : ''}</div>
          <button onClick={onClose}>✕</button>
        </div>
        <div className="dbody" ref={body}>
          {ad && (
            <>
              <Stage media={media} idx={mIdx} onPick={setMIdx} />
              <div className="dc">
                <div className="adv-row">
                  <Avatar ad={ad} />
                  <div><h2>{ad.page_name}</h2><small style={{ color: 'var(--muted)' }}>{ad.category || ''}</small></div>
                </div>
                <div className="pills">
                  <span className="pill" style={{ background: ad.is_active ? '#d9f5e6' : '#f6dcda' }}>{ad.is_active ? '● نشط' : 'متوقف'}</span>
                  {ad.display_format && <span className="pill">{ad.display_format}</span>}
                  {ad.days >= 30 && <span className="pill" style={{ background: '#fbe9bd' }}>🔥 {ad.days} يوم</span>}
                  {ad.cta_text && <span className="pill">CTA: {ad.cta_text}</span>}
                </div>
                {ad.title && <h2 style={{ fontSize: 16, marginBottom: 10 }}>{ad.title}</h2>}
                <div className="full" dir="auto">{ad.text || 'لا يوجد نص'}</div>
                <div className="kv">
                  <div>تاريخ البداية<b>{fmtDate(ad.started_at)}</b></div>
                  <div>تاريخ النهاية<b>{ad.ended_at ? fmtDate(ad.ended_at) : 'مستمر'}</b></div>
                  <div>مدة التشغيل<b>{ad.days} يوم</b></div>
                  <div>الكلمة المفتاحية<b>{ad.keyword || '—'}</b></div>
                  <div style={{ gridColumn: 'span 2' }}>المنصات<b>{(ad.platforms || []).join(' • ') || '—'}</b></div>
                </div>
                <div className="btns">
                  {safeUrl(ad.ad_url) && <a href={ad.ad_url} target="_blank" rel="noopener noreferrer">عرض في المكتبة ↗</a>}
                  {safeUrl(ad.landing_url) && <a className="alt" href={ad.landing_url} target="_blank" rel="noopener noreferrer">رابط الوجهة ↗</a>}
                  {safeUrl(ad.page_url) && <a className="alt" href={ad.page_url} target="_blank" rel="noopener noreferrer">صفحة المعلن ↗</a>}
                  {m?.src && <a className="alt" href={m.src} target="_blank" rel="noopener noreferrer" download>الوسائط ↗</a>}
                </div>
                <details>
                  <summary>بيانات خام</summary>
                  <pre>{JSON.stringify({ ad_id: ad.external_id, ...(ad.extra || {}) }, null, 2)}</pre>
                </details>
              </div>
            </>
          )}
        </div>
      </div>
    </>
  );
}
