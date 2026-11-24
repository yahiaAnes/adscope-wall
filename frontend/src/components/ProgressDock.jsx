import { useEffect, useState } from 'react';
import { fmtTime } from '../lib/format';

const ICON = { ads: '🧱', tiktok: '🎵' };
const CLS = {
  running: 'bg-[#5a2b1f] text-[#ffb39f]',
  completed: 'bg-[#1b4a33] text-[#8ae0b0]',
  failed: 'bg-[#5a2323] text-[#ff9b9b]',
};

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
    <div className="fixed bottom-5 start-5 z-[90] w-[min(380px,calc(100%-40px))] rounded-[13px] bg-ink px-4 py-3.5 text-white shadow-[0_12px_32px_-8px_rgba(0,0,0,0.35)]">
      <div className="flex items-center justify-between text-[13px]"><span>{label}</span><span><b className="text-[20px] font-bold">{Math.round(pct)}%</b> · <span>{fmtTime(secs)}</span></span></div>
      <div className="my-2.5 h-1.5 overflow-hidden rounded-full bg-[#3a3832]"><div className="h-full bg-gradient-to-r from-accent to-gold transition-[width] duration-500" style={{ width: pct + '%' }} /></div>
      <div className="mb-2 h-1 overflow-hidden rounded-full bg-[#3a3832]"><div className="h-full bg-[#9d9889] transition-[width] duration-500" style={{ width: (finished.length / n) * 100 + '%' }} /></div>
      <div className="flex justify-between gap-2.5 text-xs text-[#b9b4a6]">
        <span className="min-w-0 overflow-hidden text-ellipsis whitespace-nowrap">{live && running.length ? 'الآن: ' + [...new Set(running.map((s) => s.keyword))].join('، ') : (status === 'completed' ? 'اكتمل الجلب' : '')}</span>
        <span className="whitespace-nowrap">{search.ads_count || 0} إعلان · {search.videos_count || 0} فيديو</span>
      </div>
      <div className="mt-2.5 flex max-h-[84px] flex-wrap gap-[5px] overflow-auto">
        {steps.map((s) => <span key={s.id} className={'rounded-md px-2 py-0.5 text-[11px] ' + (CLS[s.status] || 'bg-[#34322c] text-[#b9b4a6]')}>{ICON[s.source]} {s.keyword}</span>)}
      </div>
      {stuck && <div className="mt-2 max-h-14 overflow-auto whitespace-pre-wrap text-[11px] text-[#8d8879]">لم يبدأ التنفيذ بعد. تأكد أن عامل الطابور يعمل: php artisan queue:work</div>}
      {errors.length > 0 && <div className="mt-2 max-h-14 overflow-auto whitespace-pre-wrap text-[11px] text-[#8d8879]">{errors.map((s) => `✖ ${s.keyword}: ${s.error}`).join('\n')}</div>}
      <div className="mt-2.5 flex gap-2">
        {live && <button className="flex-1 cursor-pointer rounded-lg bg-[#7a2a22] py-1.5 text-xs font-bold text-white" onClick={onStop}>إيقاف</button>}
        <button className="flex-1 cursor-pointer rounded-lg bg-[#34322c] py-1.5 text-xs font-bold text-white" onClick={onClose}>إخفاء</button>
      </div>
    </div>
  );
}

export function TopLine({ search }) {
  const live = search && (search.status === 'pending' || search.status === 'running');
  const w = !search ? 0 : live ? (search.progress || 0) : 0;
  return (
    <div className="fixed inset-x-0 top-0 z-[100] h-1 bg-transparent">
      <div className={'h-full bg-gradient-to-r from-accent to-gold transition-[width] duration-500 ease-in-out rounded-r' + (live ? ' shadow-[0_0_12px_#FF5938]' : '')} style={{ width: w + '%' }} />
    </div>
  );
}
