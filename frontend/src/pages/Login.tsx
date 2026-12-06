import { useEffect, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import {
  ArrowRight,
  KeyRound,
  Loader2,
  Lock,
  LogIn,
  Mail,
  Smartphone,
} from "lucide-react";

import Layout from "../components/Layout";
import { usePrivatePageMeta } from "../hooks/usePageMeta";
import { useAuth } from "../context/AuthContext";
import api, { consumeSessionExpiredNotice } from "../services/api";
import {
  formatCountdown,
  isValidMobile,
  normalizeMobileInput,
  requestOtp,
  verifyOtp,
} from "../services/otpAuth";
import { STORAGE_KEYS } from "../utils/storageKeys";

/** روش ورود: پیش‌فرض پیامکی (OTP)، مسیر جایگزین رمز عبور. */
type LoginMode = "otp" | "password";

function Login() {
  usePrivatePageMeta("ورود به حساب", "/login");

  const navigate = useNavigate();
  const location = useLocation();
  const { setUser } = useAuth();

  const [mode, setMode] = useState<LoginMode>("otp");

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");

  /* ورود پیامکی دو مرحله دارد: گرفتن شماره ← وارد کردن کد ۶ رقمی. */
  const [otpStage, setOtpStage] = useState<"phone" | "code">("phone");
  const [phone, setPhone] = useState("");
  const [otpCode, setOtpCode] = useState("");
  const [resendIn, setResendIn] = useState(0);
  const [notice, setNotice] = useState("");

  const [loading, setLoading] = useState(false);
  /*
   * اگر لایهٔ API با ۴۰۱ نشست را بسته باشد، پیام «نشست منقضی شده» یک‌بار از
   * sessionStorage خوانده و همین‌جا به کاربر نشان داده می‌شود.
   */
  const [error, setError] = useState(() => consumeSessionExpiredNotice());

  const requestedPath = (location.state as { from?: string } | null)?.from;

  const redirectPath =
    requestedPath?.startsWith("/") && !requestedPath.startsWith("//")
      ? requestedPath
      : "/";

  /* شمارش معکوس «ارسال مجدد کد»؛ هر ثانیه یک‌بار زمان‌بند تازه می‌شود. */
  useEffect(() => {
    if (resendIn <= 0) return;

    const timer = window.setTimeout(() => setResendIn(resendIn - 1), 1000);

    return () => window.clearTimeout(timer);
  }, [resendIn]);

  /** ذخیرهٔ توکن/کاربر و رفتن به مقصد بعد از ورود (رمز یا پیامک). */
  const finalizeAuth = (payload: { token?: string; user?: unknown }) => {
    const token = payload?.token;
    const user = payload?.user;

    if (!token || !user) {
      throw new Error("پاسخ ورود معتبر نیست.");
    }

    localStorage.setItem(STORAGE_KEYS.token, token);
    localStorage.setItem(STORAGE_KEYS.user, JSON.stringify(user));

    setUser(user as never);

    navigate(redirectPath, { replace: true });
  };

  const handleSubmit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    if (loading) return;

    setLoading(true);
    setError("");

    try {
      const response = await api.post("/auth/login", {
        email: email.trim(),
        password,
      });

      finalizeAuth(response.data ?? {});
    } catch (error: any) {
      setError(
        error?.response?.data?.message ||
          error?.message ||
          "ایمیل یا رمز عبور صحیح نیست.",
      );
    } finally {
      setLoading(false);
    }
  };

  /** درخواست کد پیامکی (نوبت اول و ارسال مجدد). */
  const handleSendCode = async (
    event?: React.FormEvent<HTMLFormElement>,
  ) => {
    event?.preventDefault();

    if (loading) return;

    if (!isValidMobile(phone)) {
      setError("شمارهٔ موبایل را درست وارد کنید (مثلاً ۰۹۱۲۱۲۳۴۵۶۷).");
      return;
    }

    setLoading(true);
    setError("");
    setNotice("");

    try {
      const { data } = await requestOtp(phone);

      setOtpStage("code");
      setOtpCode("");
      setResendIn(Number(data?.resend_in ?? 60));
      setNotice(data?.message ?? "کد تایید پیامک شد.");
    } catch (error: any) {
      setError(
        error?.response?.data?.message ||
          "ارسال کد تایید انجام نشد. دوباره تلاش کنید.",
      );
    } finally {
      setLoading(false);
    }
  };

  /** تایید کد؛ اگر حسابی با این شماره نبود، سرور یکی می‌سازد. */
  const handleVerifyCode = async (
    event: React.FormEvent<HTMLFormElement>,
  ) => {
    event.preventDefault();

    if (loading) return;

    setLoading(true);
    setError("");

    try {
      const { data } = await verifyOtp(phone, otpCode);

      finalizeAuth(data ?? {});
    } catch (error: any) {
      setError(error?.response?.data?.message || "کد تایید صحیح نیست.");
      setOtpCode("");
    } finally {
      setLoading(false);
    }
  };

  const handleChangePhone = () => {
    setOtpStage("phone");
    setOtpCode("");
    setResendIn(0);
    setNotice("");
    setError("");
  };

  const switchMode = (next: LoginMode) => {
    if (next === mode) return;

    setMode(next);
    setError("");
    setNotice("");
  };

  const tabClass = (active: boolean) =>
    [
      "rounded-lg px-4 py-2.5 text-sm font-bold transition",
      active
        ? "bg-surface text-brand-700 shadow-sm"
        : "text-muted hover:text-brand-600",
    ].join(" ");

  return (
    <Layout>
      <main
        dir="rtl"
        className="min-h-[70vh] bg-cream flex items-center justify-center p-6"
      >
        <div className="w-full max-w-md bg-surface rounded-3xl shadow-sm border border-line p-8">
          <div className="text-center mb-8">
            <div className="w-16 h-16 mx-auto rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center">
              <LogIn size={30} />
            </div>

            <h1 className="text-2xl font-black text-ink mt-5">
              ورود به حساب کاربری
            </h1>

            <p className="text-muted mt-2 min-h-6">
              {mode === "otp"
                ? "با شمارهٔ موبایل و کد پیامکی وارد شوید"
                : "با ایمیل و رمز عبور خود وارد شوید"}
            </p>
          </div>

          {/* تب‌های ورود: پیامکی (پیش‌فرض) یا رمز عبور */}
          <div
            role="tablist"
            aria-label="روش ورود"
            className="mb-6 grid grid-cols-2 gap-1 rounded-xl bg-cream p-1"
          >
            <button
              type="button"
              role="tab"
              aria-selected={mode === "otp"}
              onClick={() => switchMode("otp")}
              className={tabClass(mode === "otp")}
            >
              ورود با پیامک
            </button>

            <button
              type="button"
              role="tab"
              aria-selected={mode === "password"}
              onClick={() => switchMode("password")}
              className={tabClass(mode === "password")}
            >
              ورود با رمز
            </button>
          </div>

          {error && (
            <div
              role="alert"
              className="mb-5 p-3 rounded-xl bg-blush-50 border border-blush-100 text-discount text-sm"
            >
              {error}
            </div>
          )}

          {notice && !error && (
            <div
              role="status"
              className="mb-5 p-3 rounded-xl bg-brand-50 border border-brand-100 text-brand-700 text-sm font-bold"
            >
              {notice}
            </div>
          )}

          {/* هر دو پنل در یک سلول گرید روی هم می‌نشینند تا با عوض‌کردن تب، ارتفاع کارت و جای صفحه نپرد */}
          <div className="grid">
            <div
              aria-hidden={mode !== "otp"}
              inert={mode !== "otp"}
              className={
                mode === "otp"
                  ? "col-start-1 row-start-1"
                  : "col-start-1 row-start-1 invisible pointer-events-none"
              }
            >
              <form
                onSubmit={
                  otpStage === "phone" ? handleSendCode : handleVerifyCode
                }
                className="space-y-5"
              >
              <div>
                <label
                  htmlFor="login-phone"
                  className="block text-sm font-bold text-ink-soft mb-2"
                >
                  شمارهٔ موبایل
                </label>

                <div className="relative">
                  <input
                    id="login-phone"
                    type="tel"
                    inputMode="numeric"
                    dir="ltr"
                    autoComplete="tel"
                    value={phone}
                    onChange={(event) => {
                      setPhone(normalizeMobileInput(event.target.value));
                      setError("");
                    }}
                    placeholder="09xxxxxxxxx"
                    maxLength={11}
                    readOnly={otpStage === "code"}
                    required
                    className="w-full border border-line rounded-xl py-3 pr-11 pl-4 text-left tracking-wide outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 read-only:bg-cream read-only:text-muted"
                  />

                  <Smartphone
                    size={19}
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                  />
                </div>
              </div>

              <div className="grid">
                <div
                  aria-hidden={otpStage !== "code"}
                  inert={otpStage !== "code"}
                  className={
                    otpStage === "code"
                      ? "col-start-1 row-start-1"
                      : "col-start-1 row-start-1 invisible pointer-events-none"
                  }
                >
                  <div className="mb-2 flex items-center justify-between gap-2">
                    <label
                      htmlFor="login-otp-code"
                      className="block text-sm font-bold text-ink-soft"
                    >
                      کد ۶ رقمی پیامک‌شده
                    </label>

                    <button
                      type="button"
                      onClick={handleChangePhone}
                      className="text-xs font-bold text-brand-600 transition hover:text-brand-700"
                    >
                      تغییر شماره
                    </button>
                  </div>

                  <div className="relative">
                    <input
                      id="login-otp-code"
                      inputMode="numeric"
                      dir="ltr"
                      autoComplete="one-time-code"
                      value={otpCode}
                      onChange={(event) =>
                        setOtpCode(
                          event.target.value.replace(/\D/g, "").slice(0, 6),
                        )
                      }
                      placeholder="------"
                      maxLength={6}
                      required
                      className="w-full border border-line rounded-xl py-3 pr-11 pl-4 text-center text-lg font-black tracking-[0.5em] outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    />

                    <KeyRound
                      size={19}
                      className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                    />
                  </div>

                  <div className="mt-2 text-left">
                    {resendIn > 0 ? (
                      <span className="text-xs text-muted-soft">
                        ارسال دوباره تا {formatCountdown(resendIn)}
                      </span>
                    ) : (
                      <button
                        type="button"
                        onClick={() => handleSendCode()}
                        disabled={loading}
                        className="text-xs font-bold text-brand-600 transition hover:text-brand-700 disabled:opacity-50"
                      >
                        ارسال مجدد کد
                      </button>
                    )}
                  </div>
                </div>
              </div>

              <button
                type="submit"
                disabled={
                  loading ||
                  (otpStage === "phone"
                    ? !isValidMobile(phone)
                    : otpCode.length !== 6)
                }
                className="w-full bg-brand-600 hover:bg-brand-700 text-white rounded-xl p-3.5 font-bold transition disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2"
              >
                {loading && <Loader2 size={18} className="animate-spin" />}

                {otpStage === "phone" ? "ارسال کد تایید" : "ورود با کد"}
              </button>

              <p className="text-center text-xs leading-6 text-muted min-h-12">
                {otpStage === "phone"
                  ? "اگر حساب کاربری ندارید، با تایید همین کد برای شما ساخته می‌شود."
                  : "کد را از پیامک خوانده و وارد کنید؛ اعتبار آن ۲ دقیقه است."}
              </p>
              </form>
            </div>

            <div
              aria-hidden={mode !== "password"}
              inert={mode !== "password"}
              className={
                mode === "password"
                  ? "col-start-1 row-start-1"
                  : "col-start-1 row-start-1 invisible pointer-events-none"
              }
            >
              <form onSubmit={handleSubmit} className="space-y-5">
              <div>
                <label
                  htmlFor="login-email"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                ایمیل
              </label>

              <div className="relative">
                <input
                  id="login-email"
                  type="email"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  placeholder="example@email.com"
                  autoComplete="email"
                  required
                  className="w-full border border-line rounded-xl py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <Mail
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>
            </div>

            <div>
              <label
                htmlFor="login-password"
                className="block text-sm font-bold text-ink-soft mb-2"
              >
                رمز عبور
              </label>

              <div className="relative">
                <input
                  id="login-password"
                  type="password"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  placeholder="رمز عبور"
                  autoComplete="current-password"
                  required
                  className="w-full border border-line rounded-xl py-3 pr-11 pl-4 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                />

                <Lock
                  size={19}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-soft"
                />
              </div>

              <div className="mt-2 text-left">
                <Link
                  to="/forgot-password"
                  className="text-xs font-bold text-brand-600 transition hover:text-brand-700"
                >
                  رمز عبور را فراموش کرده‌اید؟
                </Link>
              </div>
            </div>

              <button
                type="submit"
                disabled={loading}
                className="w-full bg-brand-600 hover:bg-brand-700 text-white rounded-xl p-3.5 font-bold transition disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {loading ? "در حال ورود..." : "ورود به حساب"}
              </button>
              </form>
            </div>
          </div>

          <div className="text-center mt-6">
            <span className="text-sm text-muted">
              هنوز حساب کاربری ندارید؟
            </span>

            <Link
              to="/register"
              state={{ from: redirectPath }}
              className="text-sm text-brand-600 font-bold mr-2 hover:text-brand-700"
            >
              ایجاد حساب
            </Link>
          </div>

          <Link
            to="/"
            className="flex items-center justify-center gap-2 text-sm text-muted-soft hover:text-brand-600 mt-6"
          >
            <ArrowRight size={16} />
            بازگشت به فروشگاه
          </Link>
        </div>
      </main>
    </Layout>
  );
}

export default Login;
