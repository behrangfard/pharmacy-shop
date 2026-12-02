import { Link } from "react-router-dom";

import AdminProductCardSettings from "../components/admin/product-card/AdminProductCardSettings";

/**
 * صفحهٔ «کارت محصول» در بخش محصولات پنل (`/admin/product-cards`).
 *
 * تنظیمات کارت محصول قبلاً انتهای صفحهٔ «تنظیمات فروشگاه» بود؛ چون مستقیماً به
 * محصولات مربوط است، به گروه «محصولات» سایدبار منتقل شد. فرم و پیش‌نمایش زنده
 * همان کامپوننت مشترک `AdminProductCardSettings` است.
 */
function AdminProductCards() {
  return (
    <div dir="rtl" className="admin-page">
      <header className="admin-page-head">
        <div>
          <span className="admin-page-eyebrow">محصولات</span>
          <h1 className="admin-page-title">کارت محصول</h1>
          <p className="admin-page-subtitle">
            اینکه روی کارت هر محصول (صفحهٔ محصولات، صفحهٔ اول، ریل افقی و صفحهٔ
            اختصاصی محصول) چه اطلاعاتی دیده شود، از همین‌جا تعیین می‌شود. قیمت،
            مبلغ صرفه‌جویی و ارزش افزوده برای هر محل نمایش سوییچ جدا دارند و نتیجهٔ
            هر تغییر، پیش از ذخیره در «پیش‌نمایش زنده» دیده می‌شود.
          </p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Link to="/admin/products" className="admin-btn">
            بازگشت به فهرست محصولات
          </Link>
          <Link to="/admin/settings" className="admin-btn">
            تنظیمات مالیات و فروشگاه
          </Link>
        </div>
      </header>

      <AdminProductCardSettings />
    </div>
  );
}

export default AdminProductCards;
