import { useEffect, useRef } from 'react';
import { fmtNum, safeUrl } from '../lib/format';

export function TikTokGrid({ videos, onWatch }) {
  return (
    <div className="grid grid-cols-[repeat(auto-fill,minmax(210px,1fr))] gap-3.5">
      {videos.map((v) => (
        <div className="flex flex-col overflow-hidden rounded-[13px] border border-line bg-white" key={v.id}>
          <button type="button" aria-label="مشاهدة الفيديو" onClick={() => onWatch(v)}
            className="relative flex aspect-[9/16] w-full cursor-pointer items-center justify-center border-0 bg-[#0b0d10] bg-cover bg-center p-0"
            style={safeUrl(v.cover) ? { backgroundImage: `url("${v.cover.replace(/"/g, '%22')}")` } : undefined}>
            {!safeUrl(v.cover) && <div className="px-3 py-3 text-center text-[13px] text-[#9aa3af]">لا توجد صورة مصغّرة</div>}
            <div className="flex h-14 w-14 items-center justify-center rounded-full bg-black/55 text-[22px] text-white">▶</div>
            {v.verified && <span className="absolute start-2 top-2 rounded-md bg-black/65 px-2 py-0.5 text-[11px] text-white">oEmbed ✓</span>}
          </button>
          <div className="flex flex-1 flex-col gap-1.5 px-3 pb-3 pt-2.5">
            <div className="text-right text-sm font-bold" dir="ltr">{v.author ? '@' + v.author : ''}</div>
            <div className="line-clamp-3 min-h-[3.9em] text-[13px] text-muted" dir="auto">{v.caption}</div>
            <div className="flex flex-wrap gap-2.5 text-xs text-muted">
              {v.views > 0 && <span>👁 {fmtNum(v.views)}</span>}
              {v.likes > 0 && <span>♥ {fmtNum(v.likes)}</span>}
              {v.keyword && <span>🔎 {v.keyword}</span>}
            </div>
            <div className="mt-auto flex gap-2">
              <button type="button" onClick={() => onWatch(v)} className="flex-1 cursor-pointer rounded-[10px] border border-line bg-white px-2 py-[7px] text-center text-[13px] font-medium text-ink">مشاهدة</button>
              <a href={safeUrl(v.url)} target="_blank" rel="noopener noreferrer" className="flex-1 cursor-pointer rounded-[10px] border border-line bg-white px-2 py-[7px] text-center text-[13px] font-medium text-ink no-underline">فتح في تيك توك</a>
            </div>
          </div>
        </div>
      ))}
    </div>
  );
}

/** المشاهدة عبر مشغّل تيك توك الرسمي (embed.js). لا نحمّل الفيديو ولا نحفظه. */
export function TikTokModal({ video, onClose }) {
  const box = useRef(null);

  useEffect(() => {
    if (!video || !box.current) return undefined;
    const el = box.current;
    const id = String(video.external_id || '').replace(/[^0-9]/g, '');
    const cite = safeUrl(video.url).replace(/"/g, '');
    el.innerHTML = `<blockquote class="tiktok-embed" cite="${cite}" data-video-id="${id}" style="max-width:605px;min-width:300px;"><section></section></blockquote>`;
    const s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.tiktok.com/embed.js';
    el.appendChild(s);
    return () => { el.textContent = ''; };   // يوقف التشغيل
  }, [video]);

  useEffect(() => {
    if (!video) return undefined;
    const onKey = (e) => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [video, onClose]);

  if (!video) return null;
  return (
    <div className="fixed inset-0 z-[80] flex items-center justify-center bg-black/70 p-4" onClick={(e) => { if (e.target === e.currentTarget) onClose(); }}>
      <div className="max-h-[94vh] w-[min(100%,360px)] overflow-auto rounded-[14px] bg-white p-3" role="dialog" aria-modal="true">
        <button type="button" className="sticky top-0 z-[2] mb-1.5 float-left cursor-pointer rounded-[10px] border border-line bg-white px-2.5 py-1 font-sans text-[13px] font-semibold" onClick={onClose}>إغلاق ✕</button>
        <div className="min-h-[200px] clear-both" ref={box} />
      </div>
    </div>
  );
}
