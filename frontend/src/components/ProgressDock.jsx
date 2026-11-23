import { useEffect, useState } from 'react';
import { fmtTime } from '../lib/format';

const ICON = { ads: '🧱', tiktok: '🎵' };
const CLS = { running: 'run', completed: 'ok', failed: 'fail' };

/** الشريط السفلي: تقدّم عام + تقدّم الكلمات + حالة كل خطوة (مصدر × كلمة). */
export default function ProgressDock({ search, startedAt, onStop, onClose }) {
  const [now, setNow] = useState(Date.now());
  const status = search?.status;
  const live = status === 'pending' || status === 'running';

  useEffect(() => {
    if (!live) return undefined;
    const t = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(t);
  }, [live]);

  if (!search) return null;

  const steps = search.steps || [];
  const n = steps.length || 1;
  const finished = steps.filter((s) => ['completed', 'failed', 'skipped', 'cancelled'].includes(s.status));
  const running = steps.filter((s) => s.status === 'running');
  const ok = steps.filter((s) => s.status === 'completed').length;
  const fail = steps.filter((s) => s.status === 'failed').length;
  const secs = Math.max(0, Math.floor((now - startedAt) / 1000));
  const pct = status === 'completed' ? 100 : (search.progress || 0);
  const errors = steps.filter((s) => s.status === 'failed' && s.error);
  const stuck = status === 'pending' && secs > 12;

  let label = `مكتمل ${finished.length} من ${steps.length} · قيد التشغيل ${running.length}`;
  if (status === 'cancelled') label = 'تم الإيقاف';
  else if (status === 'completed') label = `انتهى ✅ ${ok} نجح · ${fail} فشل`;
  else if (status === 'failed') label = 'تعذّر إكمال البحث';
  else if (!steps.length) label = 'جارٍ تجهيز البحث…';

  return (
    <div id="dock" className="show">
      <div className="dtop"><span>{label}</span><span><b>{Math.round(pct)}%</b> · <span>{fmtTime(secs)}</span></span></div>
      <div className="dbar"><i style={{ width: pct + '%' }} /></div>
      <div className="dbar k"><i style={{ width: (finished.length / n) * 100 + '%' }} /></div>
      <div className="dsub">
        <span>{live && running.length ? 'الآن: ' + [...new Set(running.map((s) => s.keyword))].join('، ') : (status === 'completed' ? 'اكتمل الجلب' : '')}</span>
        <span>{search.ads_count || 0} إعلان · {search.videos_count || 0} فيديو</span>
      </div>
      <div className="dsteps">
        {steps.map((s) => <span key={s.id} className={'ds ' + (CLS[s.status] || '')}>{ICON[s.source]} {s.keyword}</span>)}
      </div>
      {stuck && <div className="dlog">لم يبدأ التنفيذ بعد. تأكد أن عامل الطابور يعمل: php artisan queue:work</div>}
      {errors.length > 0 && <div className="dlog">{errors.map((s) => `✖ ${s.keyword}: ${s.error}`).join('\n')}</div>}
      <div className="dact">
        {live && <button className="stop" onClick={onStop}>إيقاف</button>}
        <button onClick={onClose}>إخفاء</button>
      </div>
    </div>
  );
}

export function TopLine({ search }) {
  const live = search && (search.status === 'pending' || search.status === 'running');
  const w = !search ? 0 : live ? (search.progress || 0) : 0;
  return <div id="topline" className={live ? 'busy' : ''}><i style={{ width: w + '%' }} /></div>;
}
