import { useEffect, useRef } from 'react';
import { fmtNum, safeUrl } from '../lib/format';

export function TikTokGrid({ videos, onWatch }) {
  return (
    <div className="tt-cards">
      {videos.map((v) => (
        <div className="tt-card" key={v.id}>
          <button type="button" className="tt-thumb" aria-label="مشاهدة الفيديو" onClick={() => onWatch(v)}
            style={safeUrl(v.cover) ? { backgroundImage: `url("${v.cover.replace(/"/g, '%22')}")` } : undefined}>
            {!safeUrl(v.cover) && <div className="tt-noimg">لا توجد صورة مصغّرة</div>}
            <div className="tt-play">▶</div>
            {v.verified && <span className="tt-badge">oEmbed ✓</span>}
          </button>
          <div className="tt-body">
            <div className="tt-author">{v.author ? '@' + v.author : ''}</div>
            <div className="tt-caption" dir="auto">{v.caption}</div>
            <div className="tt-stats">
              {v.views > 0 && <span>👁 {fmtNum(v.views)}</span>}
              {v.likes > 0 && <span>♥ {fmtNum(v.likes)}</span>}
              {v.keyword && <span>🔎 {v.keyword}</span>}
            </div>
            <div className="tt-actions">
              <button type="button" onClick={() => onWatch(v)}>مشاهدة</button>
              <a href={safeUrl(v.url)} target="_blank" rel="noopener noreferrer">فتح في تيك توك</a>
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
    <div className="tt-modal open" onClick={(e) => { if (e.target === e.currentTarget) onClose(); }}>
      <div className="tt-modal-box" role="dialog" aria-modal="true">
        <button type="button" className="tt-modal-close" onClick={onClose}>إغلاق ✕</button>
        <div className="tt-modal-body" ref={box} />
      </div>
    </div>
  );
}
