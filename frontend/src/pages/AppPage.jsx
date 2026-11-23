import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { http } from '../api/client';
import { useConfig } from '../api/config';
import { useAuth } from '../auth/AuthContext';
import Logo from '../components/Logo';
import ProgressDock, { TopLine } from '../components/ProgressDock';
import Results from '../components/Results';
import SearchBox from '../components/SearchBox';
import Sidebar, { DEFAULT_FILTERS } from '../components/Sidebar';
import { useSearchSession } from '../hooks/useSearchSession';

export default function AppPage() {
  const { user, logout } = useAuth();
  const nav = useNavigate();
  const cfg = useConfig();
  const lim = cfg.limits.user;

  const session = useSearchSession('user');
  const { search, ads, videos, busy, error, setError, startedAt } = session;

  const [kws, setKws] = useState([]);
  const [imageId, setImageId] = useState(null);
  const [f, setF] = useState(DEFAULT_FILTERS);
  const [history, setHistory] = useState([]);
  const [dockHidden, setDockHidden] = useState(false);

  const loadHistory = useCallback(() => {
    http.get('/api/searches').then((r) => setHistory(r.data.data)).catch(() => {});
  }, []);

  useEffect(() => { loadHistory(); }, [loadHistory]);
  useEffect(() => { setDockHidden(false); }, [search?.id]);
  // حدّث السجل عند انتهاء البحث
  useEffect(() => {
    if (search && ['completed', 'failed', 'cancelled'].includes(search.status)) loadHistory();
  }, [search?.status, search?.id, loadHistory]);   // eslint-disable-line react-hooks/exhaustive-deps

  const submit = (merged) => {
    setError('');
    if (!merged.length) { setError('أضف كلمة مفتاحية واحدة على الأقل، أو ارفع صورة المنتج.'); return; }
    const sources = [f.ads && 'ads', f.tiktok && 'tiktok'].filter(Boolean);
    session.start({
      keywords: merged,
      sources,
      image_id: imageId,
      filters: {
        status: f.status,
        media_type: f.media_type,
        sort_by: f.sort_by,
        max_items: f.max_items,
        max_videos: f.max_videos,
        min_date: f.min_date || null,
        max_date: f.max_date || null,
      },
    });
  };

  const onLogout = async () => { await logout(); nav('/', { replace: true }); };

  return (
    <>
      <TopLine search={search} />
      <header className="top">
        <Logo to="/app" />
        <SearchBox mode="user" kws={kws} setKws={setKws} maxKeywords={lim.max_keywords} busy={busy} onSubmit={submit} onImageId={setImageId} />
        <div className="usermenu">
          <span title={user?.email}>👤 {user?.name}</span>
          <button className="ghost" onClick={onLogout}>خروج</button>
        </div>
      </header>

      {error && <div className="apperr">{error}</div>}

      <div className="layout">
        <Sidebar f={f} setF={setF} history={history} onLoad={session.load} activeId={search?.id} disabled={busy} />
        <main>
          <Results
            ads={ads}
            videos={videos}
            search={search}
            busy={busy}
            keywordCount={kws.length}
            onClearKeywords={() => { setKws([]); setImageId(null); }}
          />
        </main>
      </div>

      {search && !dockHidden && (
        <ProgressDock search={search} startedAt={startedAt} onStop={session.stop} onClose={() => setDockHidden(true)} />
      )}
    </>
  );
}
