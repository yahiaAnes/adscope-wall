import { useEffect, useState } from 'react';
import { http } from './client';

// قيم افتراضية مطابقة لـ config/adscope.php حتى لا تنتظر الواجهة الاستجابة
const FALLBACK = {
  limits: {
    user: { max_keywords: 10, ads_per_keyword: 30, videos_per_keyword: 12 },
    trial: { max_keywords: 3, ads_per_keyword: 10, videos_per_keyword: 6 },
  },
  image_max_kb: 5120,
};

let cache = null;
let inflight = null;

const valid = (c) => !!(c && c.limits && c.limits.user && c.limits.trial);

export function useConfig() {
  const [cfg, setCfg] = useState(cache || FALLBACK);
  useEffect(() => {
    if (cache) return;
    inflight ??= http.get('/api/config')
      .then((r) => (cache = valid(r.data) ? r.data : FALLBACK))
      .catch(() => FALLBACK);
    inflight.then((c) => setCfg(c));
  }, []);
  return cfg;
}
