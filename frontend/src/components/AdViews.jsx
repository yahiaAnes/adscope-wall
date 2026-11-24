import { fmtDate, safeUrl } from '../lib/format';

export const Avatar = ({ ad, className = 'h-6 w-6' }) => (safeUrl(ad.avatar)
  ? <img src={ad.avatar} referrerPolicy="no-referrer" alt="" onError={(e) => { e.currentTarget.style.visibility = 'hidden'; }} className={`flex-none rounded-full object-cover ${className}`} />
  : <div className={`flex-none rounded-full bg-[#ddd] ${className}`} />);

function Thumb({ ad }) {
  const m = ad.media || [];
  return (
    <div className="relative bg-[#222]">
      {ad.thumb
        ? <img src={ad.thumb} loading="lazy" referrerPolicy="no-referrer" alt="" onError={(e) => { e.currentTarget.replaceWith(Object.assign(document.createElement('div'), { className: 'flex h-40 items-center justify-center bg-gradient-to-br from-[#2a2926] to-[#46433c] text-[34px] text-white', textContent: '🎬' })); }} className="block h-auto max-h-[420px] w-full object-cover" />
        : <div className="flex h-40 items-center justify-center bg-gradient-to-br from-[#2a2926] to-[#46433c] text-[34px] text-white">{ad.kind === 'video' ? '🎬' : '📝'}</div>}
      {ad.kind === 'video' && <div className="pointer-events-none absolute inset-0 flex items-center justify-center"><span className="flex h-12 w-12 items-center justify-center rounded-full bg-black/55 text-[18px] text-white backdrop-blur-[4px]">▶</span></div>}
      {ad.is_active && <span className="absolute start-2 top-2 rounded-md bg-ok px-[9px] py-[3px] text-[11px] font-bold text-white">● نشط</span>}
      {ad.days >= 30 && <span className="absolute end-2 top-2 rounded-md bg-gold px-[9px] py-[3px] text-[11px] font-bold text-white">🔥 {ad.days}ي</span>}
      {m.length > 1 && <span className="absolute bottom-2 end-2 rounded-full bg-black/65 px-2 py-0.5 text-[11px] text-white">{m.length} وسائط</span>}
    </div>
  );
}

export function Wall({ ads, onOpen }) {
  return (
    <div className="columns-[250px] gap-3.5">
      {ads.map((a) => (
        <article className="mb-3.5 cursor-pointer break-inside-avoid overflow-hidden rounded-[13px] border border-line bg-card transition duration-[180ms] hover:-translate-y-0.5 hover:border-[#cfcaba]" key={a.id} onClick={() => onOpen(a.id)}>
          <Thumb ad={a} />
          <div className="px-[13px] pb-[13px] pt-[11px]">
            <div className="flex items-center gap-2 text-[13.5px] font-bold"><Avatar ad={a} /><span className="overflow-hidden text-ellipsis whitespace-nowrap">{a.page_name}</span></div>
            <div className="mt-[7px] line-clamp-3 text-[13px] text-[#4a473f] [overflow-wrap:anywhere]" dir="auto">{a.text || '—'}</div>
            <div className="mt-[9px] flex justify-between text-[11.5px] text-muted"><span>{fmtDate(a.started_at)}</span><span>{a.keyword || ''}</span></div>
          </div>
        </article>
      ))}
    </div>
  );
}

const KIND = { video: '🎬 فيديو', image: '🖼 صورة', none: '📝' };

export function AdsTable({ ads, onOpen }) {
  return (
    <div className="overflow-auto rounded-[13px] border border-line bg-white">
      <table className="w-full border-collapse text-[13px]">
        <thead>
          <tr><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap"></th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">المعلن</th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">النص</th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">الحالة</th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">البداية</th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">المدة</th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">النوع</th><th className="sticky top-0 border-b border-line bg-[#faf8f2] px-3 py-[11px] text-start text-xs text-muted whitespace-nowrap">الكلمة</th></tr>
        </thead>
        <tbody>
          {ads.map((a) => (
            <tr className="group cursor-pointer" key={a.id} onClick={() => onOpen(a.id)}>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]">{a.thumb ? <img className="block h-12 w-12 rounded-lg bg-[#222] object-cover" src={a.thumb} loading="lazy" referrerPolicy="no-referrer" alt="" /> : <div className="block h-12 w-12 rounded-lg bg-[#222]" />}</td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]"><b>{a.page_name}</b></td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]"><div className="line-clamp-2 max-w-[340px] [overflow-wrap:anywhere]" dir="auto">{a.text || '—'}</div></td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]"><span className={'inline-block rounded-md px-[9px] py-0.5 text-[11px] font-bold ' + (a.is_active ? 'bg-[#d9f5e6] text-[#0c7a43]' : 'bg-[#f6dcda] text-[#a02c25]')}>{a.is_active ? 'نشط' : 'متوقف'}</span></td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]">{fmtDate(a.started_at)}</td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]">{a.days >= 30 ? '🔥 ' : ''}{a.days} يوم</td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]">{KIND[a.kind]}</td>
              <td className="border-b border-[#f0ece0] px-3 py-2.5 align-middle group-hover:bg-[#fffaf5]">{a.keyword || ''}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export function Advertisers({ ads, onPick }) {
  const groups = new Map();
  for (const a of ads) {
    const k = a.page_id || a.page_name;
    if (!groups.has(k)) groups.set(k, { k, first: a, items: [] });
    groups.get(k).items.push(a);
  }
  const arr = [...groups.values()].sort((x, y) => y.items.length - x.items.length);

  return (
    <div className="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-3.5">
      {arr.map((g) => (
        <div className="cursor-pointer rounded-[13px] border border-line bg-white p-4 transition duration-[180ms] hover:-translate-y-0.5 hover:border-[#cfcaba]" key={g.k} onClick={() => onPick(g.k, g.first.page_name)}>
          <div className="flex items-center gap-2.5">
            <Avatar ad={g.first} className="h-11 w-11" />
            <div><b className="block leading-[1.3]">{g.first.page_name}</b><small className="text-muted">{g.first.category || ''}</small></div>
          </div>
          <div className="my-3.5 grid grid-cols-3 gap-2">
            <div className="rounded-[10px] bg-[#faf8f2] p-2 text-center"><strong className="block text-xl font-bold">{g.items.length}</strong><span className="text-[11px] text-muted">إعلان</span></div>
            <div className="rounded-[10px] bg-[#faf8f2] p-2 text-center"><strong className="block text-xl font-bold">{g.items.filter((i) => i.is_active).length}</strong><span className="text-[11px] text-muted">نشط</span></div>
            <div className="rounded-[10px] bg-[#faf8f2] p-2 text-center"><strong className="block text-xl font-bold">{Math.max(...g.items.map((i) => i.days))}</strong><span className="text-[11px] text-muted">أطول مدة (يوم)</span></div>
          </div>
          <div className="flex gap-1.5">
            {g.items.slice(0, 4).map((i) => (i.thumb
              ? <img key={i.id} src={i.thumb} loading="lazy" referrerPolicy="no-referrer" alt="" className="aspect-square w-full min-w-0 flex-1 rounded-lg bg-[#222] object-cover" />
              : <div key={i.id} className="aspect-square w-full min-w-0 flex-1 rounded-lg bg-[#222]" />))}
          </div>
        </div>
      ))}
    </div>
  );
}
