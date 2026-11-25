import { ghostButton } from '../lib/ui';

/**
 * زر "المتابعة باستخدام Google".
 * يوجّه المتصفح مباشرة إلى نقطة redirect في الباك إند ثم إلى Google.
 */
export default function GoogleButton({ redirect = '/app', label = 'المتابعة باستخدام Google' }) {
  const href = `/api/auth/google/redirect?redirect=${encodeURIComponent(redirect)}`;

  return (
    <>
      <a href={href} className={ghostButton + ' flex w-full items-center justify-center gap-2.5 no-underline'}>
        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
          <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.9 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.1 6.5 29.3 4.5 24 4.5 13.2 4.5 4.5 13.2 4.5 24S13.2 43.5 24 43.5 43.5 34.8 43.5 24c0-1.2-.1-2.4-.4-3.5z" />
          <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 16 19 12.5 24 12.5c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.1 6.5 29.3 4.5 24 4.5 16.3 4.5 9.7 8.9 6.3 14.7z" />
          <path fill="#4CAF50" d="M24 43.5c5.2 0 10-2 13.5-5.2l-6.2-5.3C29.2 34.6 26.7 35.5 24 35.5c-5.3 0-9.7-3.1-11.3-8l-6.5 5C9.5 39 16.2 43.5 24 43.5z" />
          <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.3-2.3 4.2-4.1 5.5l6.2 5.3C36.9 35.5 43.5 30 43.5 24c0-1.2-.1-2.4-.4-3.5z" />
        </svg>
        {label}
      </a>
      <div className="my-3.5 flex items-center gap-3 text-[13px] text-muted">
        <span className="h-px flex-1 bg-line" /> أو <span className="h-px flex-1 bg-line" />
      </div>
    </>
  );
}
