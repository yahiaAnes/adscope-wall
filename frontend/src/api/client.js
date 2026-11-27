import axios from 'axios';

export const http = axios.create({
  baseURL: '/',
  withCredentials: true,
  withXSRFToken: true,
  headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
});

// Sanctum SPA: لازم كوكي XSRF-TOKEN قبل أي طلب يغيّر الحالة (POST...)
let pending = null;
const hasXsrf = () => document.cookie.includes('XSRF-TOKEN=');
async function ensureCsrf(force = false) {
  if (!force && hasXsrf()) return;
  pending ??= http.get('/sanctum/csrf-cookie').finally(() => { pending = null; });
  await pending;
}

http.interceptors.request.use(async (cfg) => {
  // لا نضع Origin يدويًا: المتصفح يعتبره header محميًا (unsafe header) ويرفضه،
  // ويضيفه هو نفسه تلقائيًا في كل طلب. وجود الـ SPA والـ API على نفس المنشأ
  // (بروكسي Vite/Nginx) يجعله يرسل Origin، فتعتبره Sanctum "stateful".
  if ((cfg.method || 'get').toLowerCase() !== 'get') await ensureCsrf();
  return cfg;
});

// 419 = انتهت صلاحية رمز CSRF/الجلسة: جدّد الكوكي وأعد المحاولة مرة واحدة
http.interceptors.response.use(undefined, async (error) => {
  const cfg = error.config;
  if (error.response?.status === 419 && cfg && !cfg._retried) {
    cfg._retried = true;
    await ensureCsrf(true);
    return http(cfg);
  }
  return Promise.reject(error);
});

/** أول رسالة مفهومة من خطأ Laravel (تحقق/403/500...). */
export function errMsg(e, fallback = 'حدث خطأ غير متوقع. حاول مرة أخرى.') {
  const d = e?.response?.data;
  if (d?.errors) {
    const first = Object.values(d.errors)[0];
    if (Array.isArray(first) && first[0]) return first[0];
  }
  if (typeof d?.message === 'string' && d.message && !/^(Server Error|Unauthenticated)/i.test(d.message)) {
    return d.message;
  }
  if (e?.code === 'ERR_NETWORK') return 'تعذّر الاتصال بالخادم.';
  if (e?.code === 'ECONNABORTED') return 'استغرق الطلب وقتًا طويلًا. أعد المحاولة.';
  return fallback;
}

export const fieldErrors = (e) => {
  const errs = e?.response?.data?.errors || {};
  return Object.fromEntries(Object.entries(errs).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
};
