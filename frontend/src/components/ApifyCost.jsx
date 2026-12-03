import { fmtUsd } from '../lib/format';

const ACTOR_META = {
  meta: { icon: '◉', name: 'Facebook Ads Library', color: 'text-accentDark bg-[#ffe3db]' },
  tiktok: { icon: '♫', name: 'TikTok Search', color: 'text-[#1c6b7d] bg-[#dcf1f6]' },
};

const actor = (key) => ACTOR_META[key] || { icon: '◆', name: key, color: 'text-ink bg-[#ebe7da]' };

/**
 * تكلفة Apify لبحث واحد: الإجمالي + التوزيع على الـ actors.
 * تُحسب على الخادم من الأسعار الفعلية (Actor Start / Result) التي أعادتها Apify لكل تشغيل.
 */
export default function ApifyCost({ cost, compact = false }) {
  if (!cost) return null;
  const byActor = cost.by_actor || [];
  const total = cost.total_usd || 0;

  if (compact) {
    return (
      <div></div>
      // <span
      //   className="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 py-1 text-[12.5px] font-bold text-ink"
      //   title={`${cost.runs || 0} تشغيل · ${cost.results || 0} نتيجة`}
      // >
      //   <span className="text-muted">💸 تكلفة </span>
      //   <b className="text-accentDark">{fmtUsd(total)}</b>
      // </span>
    );
  }

  return (
    <div></div>
    // <div className="mb-4 rounded-[14px] border border-line bg-white px-4 py-3">
    //   <div className="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1">
    //     <b className="text-[14px] text-ink">💸 التكلفة  لهذا البحث</b>
    //     <span className="text-[13px] text-muted">
    //       {cost.runs || 0} تشغيل · {cost.results || 0} نتيجة
    //     </span>
    //     <span className="flex-1" />
    //     <b className="text-[18px] text-accentDark">{fmtUsd(total)}</b>
    //   </div>

    //   <div className="flex flex-wrap gap-2">
    //     {byActor.length === 0 && <span className="text-[13px] text-muted">لا توجد تكلفة مسجّلة بعد.</span>}
    //     {byActor.map((a) => {
    //       const m = actor(a.actor);
    //       return (
    //         <span
    //           key={a.actor}
    //           className={`inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[12.5px] font-bold ${m.color}`}
    //           title={`${a.runs} تشغيل · ${a.results} نتيجة`}
    //         >
    //           <span>{m.icon}</span>
    //           {a.label || m.name}
    //           <span className="opacity-70">({a.results} نتيجة)</span>
    //           <b>{fmtUsd(a.cost_usd)}</b>
    //         </span>
    //       );
    //     })}
    //   </div>
    // </div>
  );
}
