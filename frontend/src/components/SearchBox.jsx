import { useEffect, useRef, useState } from 'react';
import { errMsg, http } from '../api/client';
import { splitKeywords } from '../lib/format';
import { goButton } from '../lib/ui';

/** يصغّر الصورة قبل الرفع (768px JPEG): رفع أصغر وتحليل أسرع. */
function shrink(file, maxSide = 768) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const img = new Image();
    img.onload = () => {
      const k = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
      const c = document.createElement('canvas');
      c.width = Math.max(1, Math.round(img.naturalWidth * k));
      c.height = Math.max(1, Math.round(img.naturalHeight * k));
      const g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(url);
      c.toBlob((b) => (b ? resolve(b) : reject(new Error('blob'))), 'image/jpeg', 0.8);
    };
    img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('decode')); };
    img.src = url;
  });
}

/**
 * صندوق الكلمات المفتاحية (chips) + البحث بالصورة 📷 + زر الاستخراج.
 * الصورة تُحلَّل على الخادم (المفتاح لا يصل المتصفح) وتعود كلمات يراجعها المستخدم قبل البحث.
 */
export default function SearchBox({
  mode, kws, setKws, maxKeywords, busy, locked, onSubmit, onImageId, goLabel = '🔍 استخرج',
}) {
  const [text, setText] = useState('');
  const [chip, setChip] = useState(null);       // { msg, err, thumb }
  const [analyzing, setAnalyzing] = useState(false);
  const [over, setOver] = useState(false);
  const ctl = useRef(null);
  const thumbUrl = useRef(null);
  const hideTimer = useRef(null);
  const fileRef = useRef(null);
  const inputRef = useRef(null);

  useEffect(() => () => {
    clearTimeout(hideTimer.current);
    ctl.current?.abort();
    if (thumbUrl.current) URL.revokeObjectURL(thumbUrl.current);
  }, []);

  const flash = (msg, err = false, thumb) => setChip((c) => ({ msg, err, thumb: thumb === undefined ? c?.thumb : thumb }));

  const addKw = (raw) => {
    const incoming = splitKeywords(raw);
    let notice = false;
    setKws((cur) => {
      const next = [...cur];
      for (const k of incoming) {
        if (next.some((x) => x.toLowerCase() === k.toLowerCase())) continue;
        if (next.length >= maxKeywords) { notice = true; break; }
        next.push(k);
      }
      return next;
    });
    if (notice) flash(`الحد الأقصى ${maxKeywords} كلمات${mode === 'trial' ? ' في التجربة المجانية' : ''}.`, true);
    return incoming.length;
  };

  const submit = () => {
    if (text.trim()) { addKw(text); setText(''); }
    // setState غير متزامن: نمرّر الكلمات النهائية يدويًا
    const merged = [...kws];
    for (const k of splitKeywords(text)) {
      if (!merged.some((x) => x.toLowerCase() === k.toLowerCase()) && merged.length < maxKeywords) merged.push(k);
    }
    onSubmit(merged);
  };

  const onKey = (e) => {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      if (text.trim()) { addKw(text); setText(''); }
      else if (e.key === 'Enter') submit();
    }
    if (e.key === 'Backspace' && !text && kws.length) setKws((c) => c.slice(0, -1));
  };

  const onPaste = (e) => {
    const file = [...(e.clipboardData?.files || [])].find((f) => f.type.startsWith('image/'));
    if (file) { e.preventDefault(); handleImage(file); return; }
    const t = e.clipboardData?.getData('text') || '';
    if (/[\n,;،]/.test(t)) { e.preventDefault(); addKw(t); }
  };

  async function handleImage(file) {
    if (!file || analyzing) return;
    clearTimeout(hideTimer.current);
    if (thumbUrl.current) URL.revokeObjectURL(thumbUrl.current);
    thumbUrl.current = URL.createObjectURL(file);

    if (busy) return flash('انتظر انتهاء الاستخراج الحالي ثم أعد المحاولة.', true, thumbUrl.current);
    if (locked) return flash('انتهت تجربتك المجانية. سجّل الدخول للمتابعة.', true, '');
    if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) return flash('نوع الملف غير مدعوم. اختر صورة JPG أو PNG أو WebP.', true, '');

    setAnalyzing(true);
    flash('جارٍ تحليل الصورة…', false, thumbUrl.current);
    const my = new AbortController();
    ctl.current = my;

    try {
      const blob = await shrink(file);
      const fd = new FormData();
      fd.append('image', blob, 'product.jpg');
      const url = mode === 'trial' ? '/api/trial/image-keywords' : '/api/image-keywords';
      const { data } = await http.post(url, fd, { signal: my.signal, timeout: 150000 });

      const before = kws.length;
      const room = Math.max(0, maxKeywords - before);
      const fresh = data.keywords.filter((k) => !kws.some((x) => x.toLowerCase() === k.toLowerCase())).slice(0, room);
      setKws((c) => [...c, ...fresh]);
      onImageId?.(data.image_id);

      flash(
        (fresh.length ? `أُضيفت ${fresh.length} كلمة من الصورة. راجعها ثم اضغط «استخرج».` : 'لا توجد كلمات جديدة لإضافتها.') ,
        false,
      );
      hideTimer.current = setTimeout(() => setChip(null), 9000);
      inputRef.current?.focus();
    } catch (e) {
      if (e?.code === 'ERR_CANCELED') setChip(null);
      else if (e?.response?.status === 403 && e.response.data?.code === 'TRIAL_USED') flash(e.response.data.message, true);
      else if (e?.message === 'decode' || e?.message === 'blob') flash('تعذّر تجهيز الصورة. جرّب صورة أخرى.', true);
      else flash(errMsg(e, 'تعذّر تحليل الصورة.'), true);
    } finally {
      ctl.current = null;
      setAnalyzing(false);
      if (fileRef.current) fileRef.current.value = '';
    }
  }

  const closeChip = () => {
    ctl.current?.abort();
    clearTimeout(hideTimer.current);
    setChip(null);
  };

  const onDrop = (e) => {
    setOver(false);
    const f = e.dataTransfer?.files?.[0];
    if (f && f.type.startsWith('image/')) { e.preventDefault(); handleImage(f); }
  };

  const mobileOrder = mode === 'user' ? ' max-[900px]:order-3 max-[900px]:basis-full' : '';

  return (
    <>
      <div
        className={'flex max-h-[120px] min-h-[44px] min-w-0 flex-1 flex-wrap items-center gap-1.5 overflow-auto rounded-[10px] border border-line bg-white px-2.5 py-1.5 transition focus-within:border-accent focus-within:shadow-[0_0_0_3px_rgba(255,89,56,0.1)]' + mobileOrder + (over ? ' border-accent bg-[#fff6f2]' : '')}
        onClick={(e) => { if (!e.target.closest('button')) inputRef.current?.focus(); }}
        onDragEnter={(e) => { if ([...(e.dataTransfer?.types || [])].includes('Files')) { e.preventDefault(); setOver(true); } }}
        onDragOver={(e) => { if ([...(e.dataTransfer?.types || [])].includes('Files')) { e.preventDefault(); setOver(true); } }}
        onDragLeave={() => setOver(false)}
        onDrop={onDrop}
      >
        {chip && (
          <span className={'inline-flex max-w-full items-center gap-2 rounded-xl py-[3px] pe-1.5 ps-2.5 text-[13px] font-bold ' + (chip.err ? 'bg-[#f6dcda] text-[#a02c25]' : 'bg-[#ffe3db] text-accentDark')}>
            {chip.thumb ? <img src={chip.thumb} alt="" className="h-[30px] w-[30px] flex-none rounded-lg object-cover" /> : null}
            <span className="[overflow-wrap:anywhere]">{chip.msg}</span>
            <button type="button" onClick={closeChip} title="إغلاق" className="flex-none h-[18px] w-[18px] rounded-full bg-accent p-0 text-[11px] text-white">✕</button>
          </span>
        )}
        {kws.map((k, i) => (
          <span className="inline-flex items-center gap-1.5 rounded-[7px] bg-ink py-[3px] pe-1.5 ps-3 text-[13px] text-white" key={k + i}>
            {k}
            <button type="button" onClick={() => setKws((c) => c.filter((_, j) => j !== i))} className="h-[18px] w-[18px] rounded-full bg-white/20 p-0 text-[12px] leading-[18px] text-white">✕</button>
          </span>
        ))}
        <input
          ref={inputRef}
          value={text}
          onChange={(e) => setText(e.target.value)}
          onKeyDown={onKey}
          onPaste={onPaste}
          className="min-w-[140px] flex-1 border-0 bg-transparent px-0.5 py-1.5 outline-none"
          placeholder="اكتب كلمة ثم Enter… أو الصق/اسحب صورة المنتج (مثال: montre، parfum، كفر ايفون)"
        />
        <button type="button" className="ms-auto flex-none h-9 w-9 rounded-[10px] bg-[#f3efe4] p-0 text-[17px] hover:bg-[#e8e2d1] disabled:cursor-not-allowed disabled:opacity-50" disabled={analyzing} onClick={() => fileRef.current?.click()} title="ابحث بصورة: ارفع صورة المنتج لاستخراج كلمات مفتاحية">📷</button>
        <input ref={fileRef} type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden onChange={(e) => handleImage(e.target.files?.[0])} />
      </div>
      <button className={goButton} disabled={busy || analyzing} onClick={submit}>{goLabel}</button>
    </>
  );
}
