import { useCallback, useEffect, useRef, useState } from 'react';
import { errMsg, http } from '../api/client';

const TERMINAL = ['completed', 'failed', 'cancelled'];
const POLL_MS = 1500;

/**
 * جلسة بحث واحدة: تنشئ البحث على الخادم ثم تستعلم عن النتائج الجديدة فقط
 * (ads_after / videos_after = آخر معرّف استلمته) فتظهر النتائج حيّة أثناء الجلب.
 *
 * mode = 'trial' (زائر: تجربة واحدة)  |  'user' (حساب مسجّل)
 */
export function useSearchSession(mode) {
  const trial = mode === 'trial';
  const base = trial ? '/api/trial' : '/api';

  const [search, setSearch] = useState(null);
  const [ads, setAds] = useState([]);
  const [videos, setVideos] = useState([]);
  const [error, setError] = useState('');
  const [starting, setStarting] = useState(false);
  const [trialUsed, setTrialUsed] = useState(false);
  const [startedAt, setStartedAt] = useState(0);

  const gen = useRef(0);          // رقم الجلسة الحالية: يُبطل أي polling قديم
  const timer = useRef(null);
  const cursors = useRef({ ads: 0, videos: 0 });
  const seen = useRef({ ads: new Set(), videos: new Set() });

  const stopPolling = useCallback(() => {
    gen.current += 1;
    clearTimeout(timer.current);
  }, []);

  useEffect(() => stopPolling, [stopPolling]);

  const resetResults = useCallback(() => {
    cursors.current = { ads: 0, videos: 0 };
    seen.current = { ads: new Set(), videos: new Set() };
    setAds([]);
    setVideos([]);
  }, []);

  const poll = useCallback((id, myGen) => {
    let failures = 0;

    const tick = async () => {
      if (gen.current !== myGen) return;
      let more = false;
      let done = false;

      try {
        const { data } = await http.get(`${base}/searches/${id}`, {
          params: { ads_after: cursors.current.ads, videos_after: cursors.current.videos },
        });
        if (gen.current !== myGen) return;
        failures = 0;

        cursors.current = { ads: data.ads.last_id, videos: data.videos.last_id };

        const newAds = data.ads.data.filter((a) => !seen.current.ads.has(a.pivot_id) && seen.current.ads.add(a.pivot_id));
        const newVideos = data.videos.data.filter((v) => !seen.current.videos.has(v.pivot_id) && seen.current.videos.add(v.pivot_id));
        if (newAds.length) setAds((p) => [...p, ...newAds]);
        if (newVideos.length) setVideos((p) => [...p, ...newVideos]);

        setSearch(data.search);
        more = data.ads.has_more || data.videos.has_more;
        done = TERMINAL.includes(data.search.status) && !more;
      } catch (e) {
        if (gen.current !== myGen) return;
        if (e?.response?.status === 404 || ++failures > 6) {
          setError(errMsg(e, 'انقطع الاتصال بالخادم أثناء متابعة البحث.'));
          return;
        }
      }

      if (!done) timer.current = setTimeout(tick, more ? 0 : POLL_MS);
    };

    tick();
  }, [base]);

  const begin = useCallback((meta) => {
    resetResults();
    setSearch(meta);
    setStartedAt(Date.now());
    const myGen = ++gen.current;
    poll(meta.id, myGen);
  }, [poll, resetResults]);

  /** بدء بحث جديد. payload = { keywords, sources, filters, image_id } */
  const start = useCallback(async (payload) => {
    stopPolling();
    setError('');
    setStarting(true);
    try {
      const url = trial ? '/api/trial/search' : '/api/searches';
      const { data } = await http.post(url, payload);
      begin(data.search);
      return true;
    } catch (e) {
      if (e?.response?.status === 403 && e.response.data?.code === 'TRIAL_USED') {
        setTrialUsed(true);
      } else {
        setError(errMsg(e));
      }
      return false;
    } finally {
      setStarting(false);
    }
  }, [begin, stopPolling, trial]);

  /** تحميل بحث موجود (سجل البحث / إعادة عرض التجربة بعد تحديث الصفحة). */
  const load = useCallback(async (id) => {
    stopPolling();
    setError('');
    resetResults();
    setSearch({ id, status: 'running', progress: 0, steps: [], keywords: [] });
    const myGen = ++gen.current;
    setStartedAt(Date.now());
    poll(id, myGen);
  }, [poll, resetResults, stopPolling]);

  const stop = useCallback(async () => {
    if (!search) return;
    try {
      const { data } = await http.post(`${base}/searches/${search.id}/cancel`);
      setSearch(data.search);
    } catch (e) {
      setError(errMsg(e));
    }
  }, [base, search]);

  const clear = useCallback(() => {
    stopPolling();
    resetResults();
    setSearch(null);
    setError('');
  }, [resetResults, stopPolling]);

  const busy = starting || (!!search && !TERMINAL.includes(search.status));

  return { search, ads, videos, busy, starting, error, setError, trialUsed, setTrialUsed, startedAt, start, load, stop, clear };
}
