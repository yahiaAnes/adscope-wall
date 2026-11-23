import { Link } from 'react-router-dom';

/** يظهر بعد استهلاك التجربة المجانية. لا أسعار: الاستعمال مجاني لكن يتطلب حسابًا. */
export function SignupWall({ title = 'انتهت تجربتك المجانية' }) {
  return (
    <div className="wallcta">
      <div className="emo">🔒</div>
      <h3>{title}</h3>
      <p>الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.</p>
      <div className="ctas">
        <Link className="go" to="/register">إنشاء حساب مجاني</Link>
        <Link className="ghost btnlink" to="/login">تسجيل الدخول</Link>
      </div>
    </div>
  );
}

/** شريط يظهر مع نتائج التجربة: يدعو للتسجيل لمواصلة التصفح. */
export function SignupBanner() {
  return (
    <div className="banner">
      <div>
        <b>أعجبتك النتائج؟</b>
        <span>الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.</span>
      </div>
      <div className="ctas">
        <Link className="go" to="/register">إنشاء حساب مجاني</Link>
        <Link className="ghost btnlink" to="/login">تسجيل الدخول</Link>
      </div>
    </div>
  );
}
