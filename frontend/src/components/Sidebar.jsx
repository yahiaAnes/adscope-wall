const STATUS = [['all', 'الكل'], ['active', 'نشط'], ['inactive', 'متوقف']];

export const DEFAULT_FILTERS = {
  status: 'active',
  media_type: 'all',
  sort_by: 'mostRecent',
  max_items: 10,
  max_videos: 6,
  min_date: '',
  max_date: '',
  ads: true,
  tiktok: true,
};

/** فلاتر الاستخراج (تُرسل للخادم) + سجل عمليات البحث السابقة. */
export default function Sidebar({ f, setF, history, onLoad, activeId, disabled }) {
  const set = (k, v) => setF((c) => ({ ...c, [k]: v }));
  const fieldClass = 'w-full rounded-[10px] border border-line bg-white px-2.5 py-[9px] text-ink';
  const segButton = (on) => 'flex-1 cursor-pointer rounded-md px-1 py-[7px] text-[13px] ' + (on ? 'bg-white font-bold text-ink shadow-[0_1px_2px_rgba(0,0,0,0.08)]' : 'bg-transparent font-medium text-muted');

  return (
    <aside className="sticky top-[71px] h-[calc(100vh-71px)] self-start overflow-auto border-e border-line px-[18px] py-[18px] max-[900px]:static max-[900px]:h-auto max-[900px]:border-b max-[900px]:border-e-0">
      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">المصادر</h4>
      <label className="mt-1.5 flex cursor-pointer items-center gap-2 text-sm"><input type="checkbox" className="accent-accent" checked={f.ads} disabled={disabled} onChange={(e) => set('ads', e.target.checked || !f.tiktok)} /> إعلانات ميتا (فيسبوك / إنستغرام)</label>
      <label className="mt-1.5 flex cursor-pointer items-center gap-2 text-sm"><input type="checkbox" className="accent-accent" checked={f.tiktok} disabled={disabled} onChange={(e) => set('tiktok', e.target.checked || !f.ads)} /> فيديوهات تيك توك</label>

      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">حالة الإعلان</h4>
      <div className="flex gap-0.5 rounded-lg bg-[#ebe7da] p-[3px]">
        {STATUS.map(([v, l]) => <button key={v} className={segButton(f.status === v)} onClick={() => set('status', v)}>{l}</button>)}
      </div>

      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">نوع المحتوى</h4>
      <select className={fieldClass} value={f.media_type} onChange={(e) => set('media_type', e.target.value)}>
        <option value="all">الكل</option><option value="image">صور</option><option value="video">فيديو</option>
        <option value="image_and_meme">صور وMeme</option><option value="meme">Meme</option><option value="none">بدون وسائط</option>
      </select>

      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">ترتيب الاستخراج</h4>
      <select className={fieldClass} value={f.sort_by} onChange={(e) => set('sort_by', e.target.value)}>
        <option value="mostRecent">الأحدث</option><option value="impressions">مرات الظهور</option>
      </select>

      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">عدد الإعلانات لكل كلمة</h4>
      <select className={fieldClass} value={f.max_items} onChange={(e) => set('max_items', Number(e.target.value))}>
        {[10, 30, 50, 100].map((n) => <option key={n} value={n}>{n}</option>)}
      </select>

      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">عدد فيديوهات تيك توك لكل كلمة</h4>
      <select className={fieldClass} value={f.max_videos} onChange={(e) => set('max_videos', Number(e.target.value))}>
        {[6, 12, 24, 48].map((n) => <option key={n} value={n}>{n}</option>)}
      </select>

      <h4 className="mb-2 mt-[18px] text-xs font-semibold uppercase tracking-[0.5px] text-muted first:mt-0">تاريخ  بداية و نهاية الإعلان</h4>
      <div className="flex flex-col gap-2">
        <input type="date" className={fieldClass} value={f.min_date} onChange={(e) => set('min_date', e.target.value)} />
        <input type="date" className={fieldClass} value={f.max_date} onChange={(e) => set('max_date', e.target.value)} />
      </div>
      <div className="mt-1.5 text-xs text-muted">الدولة ثابتة: الجزائر 🇩🇿</div>

      {/* {history.length > 0 && (
        <>
          <h4>آخر عمليات البحث</h4>
          <div className="hist">
            {history.map((h) => (
              <button key={h.id} className={h.id === activeId ? 'on' : ''} onClick={() => onLoad(h.id)}>
                <b>{(h.keywords || []).join('، ') || '—'}</b>
                <small>{h.ads_count} إعلان · {h.videos_count} فيديو</small>
              </button>
            ))}
          </div>
        </>
      )} */}
    </aside>
  );
}
