export const safeUrl = (u) => (/^https?:\/\//i.test(u || '') ? u : '');

export function fmtNum(n) {
  n = Number(n);
  if (!isFinite(n)) return '';
  if (n >= 1e6) return (n / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
  if (n >= 1e3) return (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
  return String(n);
}

export function fmtDate(iso) {
  if (!iso) return '—';
  const d = new Date(iso);
  return isNaN(d) ? '—' : d.toLocaleDateString('en-GB');
}

export function fmtTime(s) {
  const m = Math.floor(s / 60);
  return m ? `${m}د ${s % 60}ث` : `${s}ث`;
}

/** سعر بالدولار بدقّة كافية للمبالغ الصغيرة (0.00075 دولار مثلًا). */
export function fmtUsd(v) {
  const n = Number(v);
  if (!isFinite(n)) return '$0';
  if (n === 0) return '$0';
  if (n < 0.01) return '$' + n.toFixed(5).replace(/0+$/, '').replace(/\.$/, '');
  return '$' + n.toFixed(4).replace(/0+$/, '').replace(/\.$/, '');
}

/** يفصل النص إلى كلمات (سطر جديد / فاصلة / فاصلة منقوطة / فاصلة عربية). */
export function splitKeywords(text) {
  return String(text || '').split(/[\n,;،]+/).map((s) => s.trim()).filter(Boolean);
}

export const adKey = (a) => a.page_id || a.page_name;

export function downloadFile(content, name, type) {
  const url = URL.createObjectURL(new Blob([content], { type }));
  const a = document.createElement('a');
  a.href = url;
  a.download = name;
  a.click();
  setTimeout(() => URL.revokeObjectURL(url), 1500);
}

export function adsToCsv(ads) {
  const cols = ['ad_archive_id', 'page_id', 'page_name', 'keyword', 'is_active', 'start_date', 'end_date', 'days_running', 'platforms', 'text', 'title', 'cta', 'link_url', 'media_urls'];
  const rows = ads.map((a) => [
    a.external_id, a.page_id, a.page_name, a.keyword, a.is_active,
    fmtDate(a.started_at), a.ended_at ? fmtDate(a.ended_at) : '', a.days,
    (a.platforms || []).join('|'), a.text, a.title, a.cta_text, a.landing_url,
    (a.media || []).map((m) => m.src).join('|'),
  ]);
  const q = (v) => `"${String(v ?? '').replace(/"/g, '""').replace(/\n/g, ' ')}"`;
  return '' + [cols, ...rows].map((r) => r.map(q).join(',')).join('\n');
}
