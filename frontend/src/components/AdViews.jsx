import { fmtDate, safeUrl } from '../lib/format';

export const Avatar = ({ ad }) => (safeUrl(ad.avatar)
  ? <img src={ad.avatar} referrerPolicy="no-referrer" alt="" onError={(e) => { e.currentTarget.style.visibility = 'hidden'; }} />
  : <div className="av" />);

function Thumb({ ad }) {
  const m = ad.media || [];
  return (
    <div className="thumb">
      {ad.thumb
        ? <img src={ad.thumb} loading="lazy" referrerPolicy="no-referrer" alt="" onError={(e) => { e.currentTarget.replaceWith(Object.assign(document.createElement('div'), { className: 'ph', textContent: '🎬' })); }} />
        : <div className="ph">{ad.kind === 'video' ? '🎬' : '📝'}</div>}
      {ad.kind === 'video' && <div className="play"><span>▶</span></div>}
      {ad.is_active && <span className="badge live">● نشط</span>}
      {ad.days >= 30 && <span className="badge hot">🔥 {ad.days}ي</span>}
      {m.length > 1 && <span className="multi">{m.length} وسائط</span>}
    </div>
  );
}

export function Wall({ ads, onOpen }) {
  return (
    <div className="wall">
      {ads.map((a) => (
        <article className="tile" key={a.id} onClick={() => onOpen(a.id)}>
          <Thumb ad={a} />
          <div className="tinfo">
            <div className="tname"><Avatar ad={a} /><span>{a.page_name}</span></div>
            <div className="ttext" dir="auto">{a.text || '—'}</div>
            <div className="tmeta"><span>{fmtDate(a.started_at)}</span><span>{a.keyword || ''}</span></div>
          </div>
        </article>
      ))}
    </div>
  );
}

const KIND = { video: '🎬 فيديو', image: '🖼 صورة', none: '📝' };

export function AdsTable({ ads, onOpen }) {
  return (
    <div className="tablewrap">
      <table>
        <thead>
          <tr><th></th><th>المعلن</th><th>النص</th><th>الحالة</th><th>البداية</th><th>المدة</th><th>النوع</th><th>الكلمة</th></tr>
        </thead>
        <tbody>
          {ads.map((a) => (
            <tr className="r" key={a.id} onClick={() => onOpen(a.id)}>
              <td>{a.thumb ? <img className="mini" src={a.thumb} loading="lazy" referrerPolicy="no-referrer" alt="" /> : <div className="mini" />}</td>
              <td><b>{a.page_name}</b></td>
              <td><div className="ex" dir="auto">{a.text || '—'}</div></td>
              <td><span className={'st ' + (a.is_active ? 'on' : 'off')}>{a.is_active ? 'نشط' : 'متوقف'}</span></td>
              <td>{fmtDate(a.started_at)}</td>
              <td>{a.days >= 30 ? '🔥 ' : ''}{a.days} يوم</td>
              <td>{KIND[a.kind]}</td>
              <td>{a.keyword || ''}</td>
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
    <div className="advs">
      {arr.map((g) => (
        <div className="adv" key={g.k} onClick={() => onPick(g.k, g.first.page_name)}>
          <div className="advh">
            <Avatar ad={g.first} />
            <div><b>{g.first.page_name}</b><small>{g.first.category || ''}</small></div>
          </div>
          <div className="nums">
            <div><strong>{g.items.length}</strong><span>إعلان</span></div>
            <div><strong>{g.items.filter((i) => i.is_active).length}</strong><span>نشط</span></div>
            <div><strong>{Math.max(...g.items.map((i) => i.days))}</strong><span>أطول مدة (يوم)</span></div>
          </div>
          <div className="strip">
            {g.items.slice(0, 4).map((i) => (i.thumb
              ? <img key={i.id} src={i.thumb} loading="lazy" referrerPolicy="no-referrer" alt="" />
              : <div key={i.id} className="ph" />))}
          </div>
        </div>
      ))}
    </div>
  );
}
