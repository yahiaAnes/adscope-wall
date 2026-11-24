import { useEffect, useRef, useState } from 'react';
import { fmtDate, safeUrl } from '../lib/format';
import { Avatar } from './AdViews';

function Stage({ media, idx, onPick }) {
  if (!media.length) return <div className="flex h-[min(62vh,560px)] items-center justify-center bg-[#0c0c0b]"><span className="text-[#8d8879]">لا توجد وسائط لهذا الإعلان</span></div>;
  const x = media[Math.min(idx, media.length - 1)];
  return (
    <>
      <div className="flex h-[min(62vh,560px)] items-center justify-center bg-[#0c0c0b]">
        {x.type === 'video'
          ? <video key={x.src} controls playsInline autoPlay preload="metadata" poster={x.poster || undefined} referrerPolicy="no-referrer" className="block h-auto max-h-full w-auto max-w-full object-contain"><source src={x.src} type="video/mp4" /></video>
          : <img key={x.src} src={x.src} referrerPolicy="no-referrer" alt="" onError={(e) => { e.currentTarget.replaceWith(Object.assign(document.createElement('span'), { className: 'text-[#8d8879]', textContent: 'تعذر تحميل الصورة' })); }} className="block h-auto max-h-full w-auto max-w-full object-contain" />}
      </div>
      {media.length > 1 && (
        <div className="flex gap-1.5 overflow-auto bg-[#161614] px-4 py-2.5">
          {media.map((y, j) => (
            <button key={j} className={'relative flex-none overflow-hidden rounded-lg border-2 border-transparent bg-[#333] p-0 h-[54px] w-[54px]' + (j === idx ? ' border-accent' : '')} onClick={() => onPick(j)}>
              {y.type === 'video'
                ? <>{y.poster ? <img src={y.poster} referrerPolicy="no-referrer" alt="" className="h-full w-full object-cover" /> : null}<span className="absolute inset-0 flex items-center justify-center bg-black/35 text-[14px] text-white">▶</span></>
                : <img src={y.src} referrerPolicy="no-referrer" alt="" className="h-full w-full object-cover" />}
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
      <div className={'fixed inset-0 z-[130] bg-[rgba(20,18,12,0.55)] transition-opacity duration-200 ' + (open ? 'pointer-events-auto opacity-100' : 'pointer-events-none opacity-0')} onClick={onClose} />
      <div className={'fixed bottom-0 left-0 top-0 z-[140] flex w-[min(620px,100%)] flex-col bg-white transition-transform duration-[250ms] ease-in-out ' + (open ? 'translate-x-0' : '-translate-x-[102%]')}>
        <div className="flex items-center gap-2.5 border-b border-line px-4 py-3">
          <button title="السابق" disabled={cur <= 0} onClick={() => onSelect(ads[cur - 1].id)} className="h-9 w-9 cursor-pointer rounded-[10px] bg-[#f3efe4] text-base hover:bg-[#e8e2d1] disabled:opacity-50">›</button>
          <button title="التالي" disabled={cur < 0 || cur >= ads.length - 1} onClick={() => onSelect(ads[cur + 1].id)} className="h-9 w-9 cursor-pointer rounded-[10px] bg-[#f3efe4] text-base hover:bg-[#e8e2d1] disabled:opacity-50">‹</button>
          <div className="min-w-0 flex-1 overflow-hidden text-ellipsis whitespace-nowrap font-bold">{ad ? `${ad.page_name} · ${cur + 1}/${ads.length}` : ''}</div>
          <button onClick={onClose} className="h-9 w-9 cursor-pointer rounded-[10px] bg-[#f3efe4] text-base hover:bg-[#e8e2d1]">✕</button>
        </div>
        <div className="flex-1 overflow-auto" ref={body}>
          {ad && (
            <>
              <Stage media={media} idx={mIdx} onPick={setMIdx} />
              <div className="px-5 pb-10 pt-[18px]">
                <div className="flex items-center gap-3">
                  <Avatar ad={ad} className="h-12 w-12" />
                  <div><h2 className="m-0 text-lg leading-[1.3]">{ad.page_name}</h2><small className="text-muted">{ad.category || ''}</small></div>
                </div>
                <div className="my-3.5 flex flex-wrap gap-1.5">
                  <span className={'rounded-[7px] px-[11px] py-[3px] text-xs font-medium ' + (ad.is_active ? 'bg-[#d9f5e6]' : 'bg-[#f6dcda]')}>{ad.is_active ? '● نشط' : 'متوقف'}</span>
                  {ad.display_format && <span className="rounded-[7px] bg-[#f0ece0] px-[11px] py-[3px] text-xs font-medium">{ad.display_format}</span>}
                  {ad.days >= 30 && <span className="rounded-[7px] bg-[#fbe9bd] px-[11px] py-[3px] text-xs font-medium">🔥 {ad.days} يوم</span>}
                  {ad.cta_text && <span className="rounded-[7px] bg-[#f0ece0] px-[11px] py-[3px] text-xs font-medium">CTA: {ad.cta_text}</span>}
                </div>
                {ad.title && <h2 className="mb-2.5 mt-0 text-base">{ad.title}</h2>}
                <div className="whitespace-pre-wrap rounded-xl bg-[#faf8f2] px-4 py-3.5 text-[14.5px] leading-[1.9] [overflow-wrap:anywhere]" dir="auto">{ad.text || 'لا يوجد نص'}</div>
                <div className="my-4 grid grid-cols-2 gap-2.5">
                  <div className="rounded-[10px] bg-[#faf8f2] px-3 py-2.5 text-xs text-muted">تاريخ البداية<b className="mt-0.5 block text-sm text-ink">{fmtDate(ad.started_at)}</b></div>
                  <div className="rounded-[10px] bg-[#faf8f2] px-3 py-2.5 text-xs text-muted">تاريخ النهاية<b className="mt-0.5 block text-sm text-ink">{ad.ended_at ? fmtDate(ad.ended_at) : 'مستمر'}</b></div>
                  <div className="rounded-[10px] bg-[#faf8f2] px-3 py-2.5 text-xs text-muted">مدة التشغيل<b className="mt-0.5 block text-sm text-ink">{ad.days} يوم</b></div>
                  <div className="rounded-[10px] bg-[#faf8f2] px-3 py-2.5 text-xs text-muted">الكلمة المفتاحية<b className="mt-0.5 block text-sm text-ink">{ad.keyword || '—'}</b></div>
                  <div className="col-span-2 rounded-[10px] bg-[#faf8f2] px-3 py-2.5 text-xs text-muted">المنصات<b className="mt-0.5 block text-sm text-ink">{(ad.platforms || []).join(' • ') || '—'}</b></div>
                </div>
                <div className="flex flex-wrap gap-2">
                  {safeUrl(ad.ad_url) && <a href={ad.ad_url} target="_blank" rel="noopener noreferrer" className="rounded-[10px] bg-ink px-3.5 py-[9px] text-[13px] font-bold text-white no-underline">عرض في المكتبة ↗</a>}
                  {safeUrl(ad.landing_url) && <a className="rounded-[10px] bg-[#f0ece0] px-3.5 py-[9px] text-[13px] font-bold text-ink no-underline" href={ad.landing_url} target="_blank" rel="noopener noreferrer">رابط صفحة الهبوط ↗</a>}
                  {safeUrl(ad.page_url) && <a className="rounded-[10px] bg-[#f0ece0] px-3.5 py-[9px] text-[13px] font-bold text-ink no-underline" href={ad.page_url} target="_blank" rel="noopener noreferrer">صفحة المعلن ↗</a>}
                  {m?.src && <a className="rounded-[10px] bg-[#f0ece0] px-3.5 py-[9px] text-[13px] font-bold text-ink no-underline" href={m.src} target="_blank" rel="noopener noreferrer" download>الوسائط ↗</a>}
                </div>
                <details className="mt-4">
                  <summary className="cursor-pointer text-[13px] font-bold text-muted">بيانات خام</summary>
                  <pre dir="ltr" className="mt-2 rounded-[10px] bg-[#faf8f2] p-3 text-left text-[11px] whitespace-pre-wrap [overflow-wrap:anywhere]">{JSON.stringify({ ad_id: ad.external_id, ...(ad.extra || {}) }, null, 2)}</pre>
                </details>
              </div>
            </>
          )}
        </div>
      </div>
    </>
  );
}
