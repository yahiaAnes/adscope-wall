import { Link } from 'react-router-dom';
import { ghostButton, goButton } from '../lib/ui';

const ctas = 'flex flex-wrap justify-center gap-2.5';

/** يظهر بعد استهلاك التجربة المجانية. لا أسعار: الاستعمال مجاني لكن يتطلب حسابًا. */
export function SignupWall({ title = 'انتهت تجربتك المجانية' }) {
  return (
    <div className="mt-1.5 rounded-[14px] border-[1.5px] border-dashed border-line bg-white px-5 py-[34px]">
      <div className="text-[34px]">🔒</div>
      <h3 className="mb-1.5 mt-2 text-xl font-bold">{title}</h3>
      <p className="mb-[18px] text-[15px] font-normal text-muted">الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.</p>
      <div className={ctas}>
        <Link className={goButton} to="/register">إنشاء حساب مجاني</Link>
        <Link className={ghostButton + ' inline-flex items-center no-underline'} to="/login">تسجيل الدخول</Link>
      </div>
    </div>
  );
}

/** شريط يظهر مع نتائج التجربة: يدعو للتسجيل لمواصلة التصفح. */
export function SignupBanner() {
  return (
    <div className="mb-4 flex flex-wrap items-center justify-between gap-3.5 rounded-[13px] border border-[#ffb39f] bg-[#fff6f2] px-[18px] py-3.5">
      <div>
        <b className="block text-[15px] font-bold">أعجبتك النتائج؟</b>
        <span className="text-[13.5px] font-normal text-muted">الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.</span>
      </div>
      <div className={ctas}>
        <Link className={goButton} to="/register">إنشاء حساب مجاني</Link>
        <Link className={ghostButton + ' inline-flex items-center no-underline'} to="/login">تسجيل الدخول</Link>
      </div>
    </div>
  );
}
