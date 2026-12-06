import { useMemo, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { ArrowRight, Cake, CheckCircle2, Lock, Mail, Phone, User } from "lucide-react";

import Layout from "../components/Layout";
import JalaliDatePicker from "../components/JalaliDatePicker";
import StoreChannelsSection from "../components/StoreChannelsSection";
import { usePrivatePageMeta } from "../hooks/usePageMeta";
import api from "../services/api";
import { useAuth } from "../context/AuthContext";
import { STORAGE_KEYS } from "../utils/storageKeys";
import { toEnglishDigits, todayJalali } from "../utils/jalali";

function Register() {
  usePrivatePageMeta("ثبت‌نام", "/register");

  const navigate = useNavigate();
  const location = useLocation();
  const { setUser } = useAuth();

  const searchParams = useMemo(
    () => new URLSearchParams(location.search),
    [location.search],
  );

  /**
   * شماره/ایمیل از صفحهٔ رهگیری با query می‌آید تا فرم ثبت‌نام پیش‌پر شود
   * (نردبان ساخت حساب برای مهمان بعد از ثبت سفارش).
   */
  const prefilledPhone = (searchParams.get("phone") ?? "")
    .replace(/\D/g, "")
    .slice(0, 11);

  const [name, setName] = useState("");
  const [email, setEmail] = useState(
    () => searchParams.get("email")?.trim() ?? "",
  );
  const [mobile, setMobile] = useState(prefilledPhone);
  const [birthDate, setBirthDate] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");

  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  // سال‌های قابل انتخاب برای تاریخ تولد: ۱۰۰ سال قبل تا سال جاری شمسی
  const birthYearRange = useMemo(() => {
    const currentYear = todayJalali().jy;

    return { minYear: currentYear - 100, maxYear: currentYear };
  }, []);

  const requestedPath = (location.state as { from?: string } | null)?.from;

  const redirectPath =
    requestedPath?.startsWith("/") && !requestedPath.startsWith("//")
      ? requestedPath
      : "/";

  const handleSubmit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError("");

    if (password !== passwordConfirmation) {
      setError("رمز عبور و تکرار رمز عبور یکسان نیستند.");
      return;
    }

    const normalizedMobile = toEnglishDigits(mobile).replace(/\D/g, "");

    if (normalizedMobile && !/^09\d{9}$/.test(normalizedMobile)) {
      setError("شمارهٔ موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.");
      return;
    }

    setLoading(true);

    try {
      const response = await api.post("/auth/register", {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
        phone: normalizedMobile || null,
        birth_date: birthDate ? birthDate.slice(0, 10) : null,
      });

      const token = response.data.token;
      const user = response.data.user;

      if (!token || !user) {
        throw new Error("پاسخ ثبت‌نام معتبر نیست.");
      }

      localStorage.setItem(STORAGE_KEYS.token, token);
      localStorage.setItem(STORAGE_KEYS.user, JSON.stringify(user));

      setUser(user);

      navigate(redirectPath, { replace: true });
    } catch (error: any) {
      const responseErrors = error?.response?.data?.errors;

      if (responseErrors) {
        const firstError = Object.values(responseErrors)
          .flat()
          .find((message) => typeof message === "string");

        setError(
          typeof firstError === "string"
            ? firstError
            : "اطلاعات واردشده صحیح نیست.",
        );
      } else {
        setError(
          error?.response?.data?.message ||
            error?.message ||
            "ثبت‌نام انجام نشد.",
        );
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <Layout>
      <main dir="rtl" className="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
        {/* در موبایل ستون باید minmax(0,1fr) باشد؛ ستون خودکارِ grid با متن
            nowrap (truncate) کارت‌های هم‌راه ما باشید را از عرض صفحه بیرون می‌زد. */}
        <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
          <div className="mx-auto w-full max-w-2xl rounded-3xl border border-line bg-surface p-6 shadow-sm sm:p-8 lg:max-w-none">
            <div className="mb-6 flex items-center gap-3 border-b border-line pb-5">
              <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <User size={24} />
              </span>

              <div className="min-w-0">
                <h1 className="text-xl font-black text-ink sm:text-2xl">
                  ایجاد حساب کاربری
                </h1>

                <p className="mt-1 text-sm text-muted">
                  برای خرید سریع‌تر حساب خود را بسازید
                </p>
              </div>
            </div>

          {prefilledPhone && (
            <div
              role="status"
              className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm leading-7 text-brand-700"
            >
              این حساب با شمارهٔ{" "}
              <span className="font-black" dir="ltr">
                {prefilledPhone}
              </span>{" "}
              ساخته می‌شود. سفارش‌های قبلی همین شماره را می‌توانید با «شماره
              سفارش» در صفحهٔ رهگیری ببینید و فاکتور بگیرید.
            </div>
          )}

          {error && (
            <div
              role="alert"
              className="mb-5 rounded-xl bg-blush-50 border border-blush-100 text-discount px-4 py-3 text-sm"
            >
              {error}
            </div>
          )}

          <div className="mb-5 rounded-xl border border-line bg-cream px-4 py-3 text-sm leading-7 text-ink-soft">
            عجله دارید؟ بدون رمز عبور هم می‌توانید وارد شوید:{" "}
            <Link
              to="/login"
              className="font-black text-brand-600 transition hover:text-brand-700"
            >
              ورود با کد پیامکی
            </Link>
          </div>

          <form onSubmit={handleSubmit} className="space-y-5">
            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label
                htmlFor="register-name"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                نام و نام خانوادگی
              </label>

              <div className="relative">
                <input
                  id="register-name"
                  type="text"
                  value={name}
                  onChange={(event) => setName(event.target.value)}
                  placeholder="نام و نام خانوادگی"
                  autoComplete="name"
                  required
                  className="w-full rounded-xl border border-line py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <User
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>
            </div>

            <div>
              <label
                htmlFor="register-email"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                ایمیل
              </label>

              <div className="relative">
                <input
                  id="register-email"
                  type="email"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  placeholder="example@email.com"
                  autoComplete="email"
                  required
                  className="w-full rounded-xl border border-line py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <Mail
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>
            </div>

            <div>
              <label
                htmlFor="register-mobile"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                شمارهٔ موبایل{" "}
                <span className="text-xs font-normal text-muted-soft">
                  (اختیاری)
                </span>
              </label>

              <div className="relative">
                <input
                  id="register-mobile"
                  type="tel"
                  inputMode="numeric"
                  value={mobile}
                  onChange={(event) => setMobile(event.target.value)}
                  placeholder="09121234567"
                  autoComplete="tel"
                  dir="ltr"
                  className="w-full rounded-xl border border-line py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <Phone
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>

              <p className="mt-1.5 text-xs text-muted-soft">
                برای اطلاع‌رسانی سفارش‌ها و دریافت پیامک تبریک تولد.
              </p>
            </div>

            <div>
              <label
                htmlFor="register-birth-date"
                className="flex items-center gap-2 text-sm font-bold text-ink-soft mb-2"
              >
                <Cake size={16} className="text-brand-600" />
                تاریخ تولد{" "}
                <span className="text-xs font-normal text-muted-soft">
                  (اختیاری)
                </span>
              </label>

              <JalaliDatePicker
                id="register-birth-date"
                value={birthDate}
                onChange={setBirthDate}
                withTime={false}
                minYear={birthYearRange.minYear}
                maxYear={birthYearRange.maxYear}
                placeholder="انتخاب تاریخ تولد"
              />

              <p className="mt-1.5 text-xs text-muted-soft">
                برای دریافت تخفیفات و جشنواره‌های مخصوص روز تولد شما.
              </p>
            </div>
            </div>

            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label
                htmlFor="register-password"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                رمز عبور
              </label>

              <div className="relative">
                <input
                  id="register-password"
                  type="password"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  placeholder="حداقل ۸ کاراکتر"
                  autoComplete="new-password"
                  minLength={8}
                  required
                  className="w-full rounded-xl border border-line py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <Lock
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>
            </div>

            <div>
              <label
                htmlFor="register-password-confirmation"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                تکرار رمز عبور
              </label>

              <div className="relative">
                <input
                  id="register-password-confirmation"
                  type="password"
                  value={passwordConfirmation}
                  onChange={(event) =>
                    setPasswordConfirmation(event.target.value)
                  }
                  placeholder="تکرار رمز عبور"
                  autoComplete="new-password"
                  minLength={8}
                  required
                  className="w-full rounded-xl border border-line py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <Lock
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>
            </div>
            </div>

            <p className="text-xs text-muted-soft">
              رمز عبور را ترکیبی از حرف و رقم و حداقل ۸ کاراکتر انتخاب کنید.
            </p>

            <button
              type="submit"
              disabled={loading}
              className="w-full bg-brand-600 hover:bg-brand-700 disabled:opacity-60 text-white py-3.5 rounded-xl font-bold transition"
            >
              {loading ? "در حال ثبت‌نام..." : "ایجاد حساب"}
            </button>
          </form>

          <div className="mt-6 flex flex-col gap-3 border-t border-line pt-5 text-sm sm:flex-row sm:items-center sm:justify-between">
            <p className="text-muted">
              قبلاً حساب ساخته‌اید؟

              <Link
                to="/login"
                state={{ from: redirectPath }}
                className="font-bold text-brand-600 mr-2 hover:text-brand-700"
              >
                وارد شوید
              </Link>
            </p>

            <Link
              to="/"
              className="inline-flex items-center gap-1.5 text-muted-soft transition-colors hover:text-brand-600"
            >
              <ArrowRight size={16} />
              بازگشت به فروشگاه
            </Link>
          </div>
          </div>

          <aside className="space-y-4 lg:sticky lg:top-24">
            <StoreChannelsSection />

            <div className="rounded-3xl border border-line bg-surface p-5 shadow-sm">
              <h2 className="text-sm font-black text-ink">
                چرا حساب بسازم؟
              </h2>

              <ul className="mt-3 space-y-2.5 text-sm text-muted">
                {[
                  "خرید سریع‌تر با اطلاعات ذخیره‌شده",
                  "پیگیری و لغو آسان سفارش‌ها",
                  "ذخیرهٔ آدرس‌ها و لیست علاقه‌مندی‌ها",
                  "تخفیف و هدیهٔ روز تولد",
                ].map((benefit) => (
                  <li key={benefit} className="flex items-start gap-2">
                    <CheckCircle2
                      size={16}
                      className="mt-0.5 shrink-0 text-brand-500"
                      aria-hidden="true"
                    />

                    <span className="leading-6">{benefit}</span>
                  </li>
                ))}
              </ul>
            </div>
          </aside>
        </div>
      </main>
    </Layout>
  );
}

export default Register;
