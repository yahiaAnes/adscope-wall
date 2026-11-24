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

  return (
    <aside>
      <h4>المصادر</h4>
      <label className="tog"><input type="checkbox" checked={f.ads} disabled={disabled} onChange={(e) => set('ads', e.target.checked || !f.tiktok)} /> إعلانات ميتا (فيسبوك / إنستغرام)</label>
      <label className="tog"><input type="checkbox" checked={f.tiktok} disabled={disabled} onChange={(e) => set('tiktok', e.target.checked || !f.ads)} /> فيديوهات تيك توك</label>

      <h4>حالة الإعلان</h4>
      <div className="seg">
        {STATUS.map(([v, l]) => <button key={v} className={f.status === v ? 'on' : ''} onClick={() => set('status', v)}>{l}</button>)}
      </div>

      <h4>نوع المحتوى</h4>
      <select value={f.media_type} onChange={(e) => set('media_type', e.target.value)}>
        <option value="all">الكل</option><option value="image">صور</option><option value="video">فيديو</option>
        <option value="image_and_meme">صور وMeme</option><option value="meme">Meme</option><option value="none">بدون وسائط</option>
      </select>

      <h4>ترتيب الاستخراج</h4>
      <select value={f.sort_by} onChange={(e) => set('sort_by', e.target.value)}>
        <option value="mostRecent">الأحدث</option><option value="impressions">مرات الظهور</option>
      </select>

      <h4>عدد الإعلانات لكل كلمة</h4>
      <select value={f.max_items} onChange={(e) => set('max_items', Number(e.target.value))}>
        {[10, 30, 50, 100].map((n) => <option key={n} value={n}>{n}</option>)}
      </select>

      <h4>عدد فيديوهات تيك توك لكل كلمة</h4>
      <select value={f.max_videos} onChange={(e) => set('max_videos', Number(e.target.value))}>
        {[6, 12, 24, 48].map((n) => <option key={n} value={n}>{n}</option>)}
      </select>

      <h4>تاريخ  بداية و نهاية الإعلان</h4>
      <div className="row2">
        <input type="date" value={f.min_date} onChange={(e) => set('min_date', e.target.value)} />
        <input type="date" value={f.max_date} onChange={(e) => set('max_date', e.target.value)} />
      </div>
      <div className="note">الدولة ثابتة: الجزائر 🇩🇿</div>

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
