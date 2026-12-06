import { useEffect, useState } from "react";
import { Link, useNavigate, useParams, useSearchParams } from "react-router-dom";
import {
  ArrowRight,
  CreditCard,
  Loader2,
  CheckCircle2,
  AlertCircle,
  ShieldCheck,
  ShoppingBag,
  Clock3,
  ChevronLeft,
  ReceiptText,
  Wallet,
  Copy,
} from "lucide-react";

import Layout from "../components/Layout";
import CheckoutProgress from "../components/CheckoutProgress";
import { usePrivatePageMeta } from "../hooks/usePageMeta";
import api from "../services/api";
import {
  claimManualPayment,
  paymentErrorMessage,
  paymentResultFromQuery,
  startOrderPayment,
} from "../services/payments";
import type { PaymentInstructions } from "../services/payments";
import { trackPurchase } from "../utils/analytics";

type OrderData = {
  id?: number;
  order_number: string;
  subtotal: string | number;
  shipping_cost: string | number;
  discount: string | number;
  tax_percent?: string | number;
  tax_amount?: string | number;

  /** کارمزد پرداخت در محل (تومان)؛ فقط برای سفارش‌های COD مقدار دارد. */
  cod_fee?: string | number;

  total: string | number;
  payment_status: string;
  payment_method?: string | null;
  status: string;

  /** اقلام سفارش؛ برای آیتم‌های رویداد `purchase` در GA4. */
  items?: Array<{
    product_id?: number | string;
    product_name?: string;
    quantity?: number | string;
    unit_price?: number | string;
  }>;
};

function Payment() {
  usePrivatePageMeta("پرداخت سفارش", "/payment");

  const { orderNumber } = useParams();
  const navigate = useNavigate();

  const [order, setOrder] = useState<OrderData | null>(null);
  const [loading, setLoading] = useState(true);
  const [paying, setPaying] = useState(false);
  const [error, setError] = useState("");

  /** پیام موفقیت (اعلام پرداخت / بازگشت موفق از درگاه). */
  const [notice, setNotice] = useState("");

  /** دستور پرداخت «کارت به کارت» که سرور برمی‌گرداند. */
  const [instructions, setInstructions] = useState<PaymentInstructions | null>(
    null,
  );

  /** پرداخت اعلام شده و در انتظار تایید فروشگاه است. */
  const [awaitingReview, setAwaitingReview] = useState(false);
  const [payerReference, setPayerReference] = useState("");
  const [claiming, setClaiming] = useState(false);
  const [copied, setCopied] = useState(false);

  const [searchParams] = useSearchParams();

  /** نتیجهٔ بازگشت از درگاه (`?result=success|failed`). */
  const gatewayResult = paymentResultFromQuery(searchParams.get("result"));

  useEffect(() => {
    if (!orderNumber) {
      setError("شماره سفارش مشخص نیست.");
      setLoading(false);
      return;
    }

    let active = true;

    const loadOrder = async () => {
      setLoading(true);
      setError("");

      try {
        const response = await api.get(`/orders/${orderNumber}`);
        const data =
          response.data?.data ?? response.data?.order ?? response.data;

        if (active) {
          setOrder(data);

          /*
           * بازگشت از درگاه: تایید پرداخت سمت سرور انجام شده است؛ فقط نتیجه
           * به کاربر نشان داده می‌شود (وضعیت سفارش هم دوباره از سرور خوانده شد).
           */
          if (gatewayResult === "success") {
            setNotice("پرداخت شما با موفقیت انجام و تایید شد.");

            /*
             * GA4: خرید فقط پس از بازگشت موفق از درگاه ثبت می‌شود؛
             * `transaction_id` = شمارهٔ سفارش جلوی شمارش دوباره را می‌گیرد.
             */
            const paidOrder = data as OrderData;

            trackPurchase({
              orderNumber,
              totalToman: Number(paidOrder.total ?? 0),
              shippingToman: Number(paidOrder.shipping_cost ?? 0),
              items: (paidOrder.items ?? []).map((item) => ({
                id: item.product_id ?? orderNumber,
                name: item.product_name ?? "محصول",
                price: Number(item.unit_price ?? 0),
                quantity: Number(item.quantity ?? 1),
              })),
            });
          } else if (gatewayResult === "failed") {
            setError("پرداخت انجام نشد یا لغو شد. می‌توانید دوباره تلاش کنید.");
          }
        }
      } catch (error: any) {
        console.error("Payment order error:", error);

        if (active) {
          setError(
            error?.response?.data?.message ??
              "دریافت اطلاعات سفارش با خطا مواجه شد.",
          );
        }
      } finally {
        if (active) {
          setLoading(false);
        }
      }
    };

    void loadOrder();

    return () => {
      active = false;
    };
  }, [orderNumber, gatewayResult]);

  const formatPrice = (value: string | number) => {
    const numericValue = Number(value);

    if (!Number.isFinite(numericValue)) {
      return "۰";
    }

    return numericValue.toLocaleString("fa-IR");
  };

  const getPaymentStatus = (status: string) => {
    switch (status) {
      case "paid":
        return "پرداخت شده";
      case "pending":
      case "unpaid":
        return "پرداخت نشده";
      case "failed":
        return "پرداخت ناموفق";
      case "refunded":
        return "مسترد شده";
      default:
        return status;
    }
  };

  const handlePayment = async () => {
    if (!orderNumber || paying || !order) {
      return;
    }

    // سفارش پرداخت در محل از این صفحه پرداخت نمی‌شود.
    if (order.payment_method === "cod") {
      return;
    }

    setPaying(true);
    setError("");

    try {
      const result = await startOrderPayment(orderNumber);

      if (result.alreadyPaid) {
        navigate(`/account/orders/${orderNumber}`);
        return;
      }

      /*
       * انتقال به درگاه واقعی: مرورگر سایت را ترک می‌کند و پس از پرداخت با
       * `?result=success|failed` به همین صفحه برمی‌گردد (تایید سمت سرور).
       */
      if (result.mode === "redirect" && result.paymentUrl) {
        window.location.href = result.paymentUrl;
        return;
      }

      /*
       * کارت به کارت: شمارهٔ کارت و مهلت نمایش داده می‌شود؛ تراکنش تا تایید
       * مدیر «در انتظار بررسی» می‌ماند و سفارش پرداخت‌شده نیست.
       */
      if (result.mode === "manual") {
        setInstructions(result.instructions);
        setAwaitingReview(result.awaitingReview);
        setNotice(result.message);
        return;
      }

      /*
       * GA4: سفارش آنلاین فقط پس از موفقیت پرداخت «خرید» است؛ شمارهٔ سفارش
       * به‌عنوان `transaction_id` جلوی شمارش دوباره را می‌گیرد.
       */
      trackPurchase({
        orderNumber,
        totalToman: Number(order.total ?? 0),
        shippingToman: Number(order.shipping_cost ?? 0),
        items: (order.items ?? []).map((item) => ({
          id: item.product_id ?? orderNumber,
          name: item.product_name ?? "محصول",
          price: Number(item.unit_price ?? 0),
          quantity: Number(item.quantity ?? 1),
        })),
      });

      /*
       * سبد خرید فقط در مرحلهٔ ثبت سفارش (Checkout) خالی می‌شود. اگر کاربر
       * بعداً پرداخت یک سفارش قدیمی را از «سفارش‌های من» ادامه دهد، نباید
       * سبد خرید فعلی‌اش پاک شود.
       */
      navigate(`/account/orders/${orderNumber}`);
    } catch (error: any) {
      console.error("Payment error:", error);

      setError(
        error?.response?.data?.message ??
          "پرداخت سفارش با خطا مواجه شد. لطفاً دوباره تلاش کنید.",
      );
    } finally {
      setPaying(false);
    }
  };

  /** اعلام «پرداخت کردم» پس از واریز کارت به کارت. */
  const handleClaim = async () => {
    if (!orderNumber || claiming) {
      return;
    }

    if (payerReference.trim().length < 2) {
      setError("شمارهٔ پیگیری یا ۴ رقم آخر کارت را وارد کنید.");
      return;
    }

    setClaiming(true);
    setError("");

    try {
      const result = await claimManualPayment(orderNumber, payerReference);

      setAwaitingReview(result.awaitingReview);
      setNotice(result.message);
    } catch (error: unknown) {
      console.error("Payment claim error:", error);

      setError(
        paymentErrorMessage(
          error,
          "ثبت اعلام پرداخت با خطا مواجه شد. لطفاً دوباره تلاش کنید.",
        ),
      );
    } finally {
      setClaiming(false);
    }
  };

  /** کپی شمارهٔ کارت برای واریز. */
  const handleCopyCard = async () => {
    const cardNumber = instructions?.card_number?.replace(/\s+/g, "") ?? "";

    if (cardNumber === "") {
      return;
    }

    try {
      await navigator.clipboard.writeText(cardNumber);

      setCopied(true);
      window.setTimeout(() => setCopied(false), 2000);
    } catch {
      setError("کپی شمارهٔ کارت ممکن نشد؛ لطفاً دستی یادداشت کنید.");
    }
  };

  if (loading) {
    return (
      <Layout>
        <main className="max-w-4xl mx-auto px-4 sm:px-6 py-16">
          <div className="bg-surface rounded-3xl border border-line shadow-sm p-10 text-center">
            <div className="w-14 h-14 mx-auto rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center">
              <Loader2 size={28} className="animate-spin" />
            </div>

            <h1 className="text-xl font-black text-ink mt-5">
              در حال دریافت اطلاعات سفارش
            </h1>

            <p className="text-muted mt-2">لطفاً چند لحظه صبر کنید...</p>
          </div>
        </main>
      </Layout>
    );
  }

  if (error && !order) {
    return (
      <Layout>
        <main className="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
          <Link
            to="/account"
            className="inline-flex items-center gap-2 text-sm text-muted hover:text-brand-600 transition-colors"
          >
            <ArrowRight size={17} />
            بازگشت به حساب کاربری
          </Link>

          <div className="mt-6 bg-surface rounded-3xl border border-blush-100 shadow-sm p-8 sm:p-10 text-center">
            <div className="w-16 h-16 mx-auto rounded-2xl bg-blush-50 text-discount flex items-center justify-center">
              <AlertCircle size={30} />
            </div>

            <h1 className="text-2xl font-black text-ink mt-5">
              خطا در دریافت سفارش
            </h1>

            <p className="text-discount mt-3 font-bold">{error}</p>

            <Link
              to="/account/orders"
              className="inline-flex items-center justify-center gap-2 mt-6 rounded-xl bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 font-bold transition"
            >
              مشاهده سفارش‌ها
              <ChevronLeft size={18} />
            </Link>
          </div>
        </main>
      </Layout>
    );
  }

  if (!order) {
    return null;
  }

  const subtotal = Number(order.subtotal ?? 0);
  const shippingCost = Number(order.shipping_cost ?? 0);
  const discount = Number(order.discount ?? 0);
  const taxPercent = Number(order.tax_percent ?? 0);
  const taxAmount = Number(order.tax_amount ?? 0);
  const codFee = Number(order.cod_fee ?? 0);
  const total = Number(order.total ?? 0);

  const alreadyPaid = order.payment_status === "paid";

  // سفارش پرداخت در محل از این صفحه پرداخت نمی‌شود.
  const isCod = order.payment_method === "cod";

  return (
    <Layout>
      <main className="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
        <div className="mb-8">
          <Link
            to="/account"
            className="inline-flex items-center gap-2 text-sm text-muted hover:text-brand-600 transition-colors"
          >
            <ArrowRight size={17} />
            بازگشت به حساب کاربری
          </Link>

          <h1 className="text-2xl sm:text-3xl font-black text-ink mt-5">
            پرداخت سفارش
          </h1>

          <p className="text-muted mt-2">تکمیل پرداخت و ثبت نهایی سفارش</p>
        </div>

        <CheckoutProgress
          current={alreadyPaid || isCod ? "done" : "payment"}
          className="mb-7"
        />

        <div className="grid lg:grid-cols-3 gap-6">
          <div className="lg:col-span-2 space-y-6">
            <section className="bg-surface rounded-3xl border border-line shadow-sm p-5 sm:p-7">
              <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 pb-6 border-b border-line">
                <div className="flex items-center gap-4">
                  <div className="w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center">
                    <ReceiptText size={27} />
                  </div>

                  <div>
                    <p className="text-xs text-muted-soft">شماره سفارش</p>

                    <p className="font-black text-brand-600 mt-1" dir="ltr">
                      {order.order_number}
                    </p>
                  </div>
                </div>

                <div
                  className={`inline-flex items-center gap-2 px-3 py-2 rounded-full border text-xs font-bold ${
                    alreadyPaid
                      ? "bg-brand-50 text-stock-700 border-brand-100"
                      : "bg-gold-50 text-gold border-gold-100"
                  }`}
                >
                  {alreadyPaid ? (
                    <CheckCircle2 size={15} />
                  ) : (
                    <Clock3 size={15} />
                  )}

                  {getPaymentStatus(order.payment_status)}
                </div>
              </div>

              {error && (
                <div className="mt-5 flex items-start gap-3 rounded-xl bg-blush-50 border border-blush-100 text-discount p-4 text-sm font-bold">
                  <AlertCircle size={19} className="flex-shrink-0 mt-0.5" />
                  <span>{error}</span>
                </div>
              )}

              {notice !== "" && (
                <div className="mt-5 flex items-start gap-3 rounded-xl bg-brand-50 border border-brand-100 text-stock-700 p-4 text-sm font-bold">
                  <CheckCircle2 size={19} className="flex-shrink-0 mt-0.5" />
                  <span>{notice}</span>
                </div>
              )}

              {alreadyPaid ? (
                <div className="mt-7 rounded-2xl bg-brand-50 border border-brand-100 p-6 text-center">
                  <div className="w-14 h-14 mx-auto rounded-2xl bg-brand-100 text-stock flex items-center justify-center">
                    <CheckCircle2 size={30} />
                  </div>

                  <h2 className="text-xl font-black text-stock-700 mt-4">
                    این سفارش قبلاً پرداخت شده است
                  </h2>

                  <p className="text-sm text-stock-700 mt-2">
                    پرداخت این سفارش با موفقیت انجام شده است.
                  </p>

                  <button
                    type="button"
                    onClick={() =>
                      navigate(`/account/orders/${order.order_number}`)
                    }
                    className="mt-5 inline-flex items-center justify-center gap-2 rounded-xl bg-stock hover:bg-stock-700 text-white px-6 py-3 font-bold transition"
                  >
                    مشاهده جزئیات سفارش
                    <ChevronLeft size={18} />
                  </button>
                </div>
              ) : isCod ? (
                <div className="mt-7 rounded-2xl bg-gold-50 border border-gold-100 p-6 text-center">
                  <div className="w-14 h-14 mx-auto rounded-2xl bg-surface text-gold flex items-center justify-center">
                    <Wallet size={30} />
                  </div>

                  <h2 className="text-xl font-black text-ink mt-4">
                    این سفارش پرداخت در محل است
                  </h2>

                  <p className="text-sm text-muted mt-2 leading-6">
                    مبلغ سفارش را هنگام تحویل به مأمور ارسال بپردازید؛ نیازی به
                    پرداخت آنلاین نیست.
                  </p>

                  <button
                    type="button"
                    onClick={() =>
                      navigate(`/account/orders/${order.order_number}`)
                    }
                    className="mt-5 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 font-bold transition"
                  >
                    مشاهده جزئیات سفارش
                    <ChevronLeft size={18} />
                  </button>
                </div>
              ) : (
                <div className="mt-7">
                  <div className="rounded-2xl bg-brand-50 border border-brand-100 p-5">
                    <div className="flex items-start gap-4">
                      <div className="w-11 h-11 rounded-xl bg-surface text-brand-600 flex items-center justify-center flex-shrink-0">
                        <CreditCard size={22} />
                      </div>

                      <div>
                        <h2 className="font-black text-brand-800">
                          پرداخت آنلاین
                        </h2>

                        <p className="text-sm text-brand-700 mt-1 leading-6">
                          برای تکمیل سفارش، مبلغ نهایی را پرداخت کنید.
                        </p>
                      </div>
                    </div>
                  </div>

                  <div className="mt-6 grid sm:grid-cols-3 gap-3">
                    <div className="rounded-xl bg-cream border border-line p-4">
                      <p className="text-xs text-muted-soft">مبلغ کالاها</p>
                      <p className="font-bold text-ink mt-1">
                        {formatPrice(subtotal)}
                      </p>
                      <p className="text-xs text-muted-soft mt-1">تومان</p>
                    </div>

                    <div className="rounded-xl bg-blush-50 border border-blush-100 p-4">
                      <p className="text-xs text-discount">تخفیف</p>
                      <p className="font-bold text-discount mt-1">
                        {discount > 0
                          ? `- ${formatPrice(discount)}`
                          : "بدون تخفیف"}
                      </p>
                      <p className="text-xs text-blush-600 mt-1">تومان</p>
                    </div>

                    <div className="rounded-xl bg-brand-50 border border-brand-100 p-4">
                      <p className="text-xs text-stock">هزینه ارسال</p>
                      <p className="font-bold text-stock-700 mt-1">
                        {shippingCost === 0
                          ? "رایگان"
                          : formatPrice(shippingCost)}
                      </p>
                      {shippingCost > 0 && (
                        <p className="text-xs text-stock mt-1">تومان</p>
                      )}
                    </div>
                  </div>
                </div>
              )}
            </section>

            {!alreadyPaid && instructions !== null && (
              <section className="bg-surface rounded-3xl border border-brand-100 shadow-sm p-5 sm:p-7">
                <div className="flex items-center gap-3 mb-5">
                  <div className="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                    <Wallet size={22} />
                  </div>

                  <div>
                    <h2 className="text-lg font-black">پرداخت کارت به کارت</h2>
                    <p className="text-sm text-muted mt-1">
                      مبلغ سفارش را به کارت زیر واریز کنید.
                    </p>
                  </div>
                </div>

                <div className="rounded-2xl bg-brand-50 border border-brand-100 p-4 space-y-3">
                  <div className="flex items-center justify-between gap-3">
                    <span className="text-xs text-brand-500">شمارهٔ کارت</span>

                    <button
                      type="button"
                      onClick={handleCopyCard}
                      className="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:text-brand-800 transition-colors"
                    >
                      <Copy size={14} />
                      {copied ? "کپی شد" : "کپی شماره"}
                    </button>
                  </div>

                  <p
                    className="text-xl font-black text-brand-700 tracking-[0.18em]"
                    dir="ltr"
                  >
                    {instructions.card_number}
                  </p>

                  {instructions.card_holder !== "" && (
                    <p className="text-sm text-muted">
                      به نام:{" "}
                      <span className="font-bold text-ink">
                        {instructions.card_holder}
                      </span>
                    </p>
                  )}

                  <div className="flex items-center justify-between gap-3 pt-3 border-t border-brand-100 text-sm">
                    <span className="text-muted">مبلغ واریز</span>
                    <span className="font-black text-ink">
                      {formatPrice(instructions.amount)} تومان
                    </span>
                  </div>

                  <div className="flex items-center justify-between gap-3 text-sm">
                    <span className="text-muted">مهلت اعلام پرداخت</span>
                    <span className="font-bold text-ink">
                      {formatPrice(instructions.deadline_minutes)} دقیقه
                    </span>
                  </div>
                </div>

                {awaitingReview ? (
                  <div className="mt-5 flex items-start gap-2 rounded-2xl bg-gold-50 border border-gold-100 text-gold p-4 text-sm font-bold">
                    <Clock3 size={18} className="flex-shrink-0 mt-0.5" />
                    <span>
                      پرداخت شما اعلام شد و در انتظار تایید فروشگاه است. پس از
                      تایید، وضعیت سفارش در حساب کاربری به‌روزرسانی می‌شود.
                    </span>
                  </div>
                ) : (
                  <div className="mt-5 space-y-3">
                    <label
                      htmlFor="payer-reference"
                      className="block text-sm font-bold text-ink-soft"
                    >
                      شمارهٔ پیگیری یا ۴ رقم آخر کارت شما
                    </label>

                    <input
                      id="payer-reference"
                      value={payerReference}
                      onChange={(event) => setPayerReference(event.target.value)}
                      inputMode="numeric"
                      placeholder="مثلاً ۱۲۳۴"
                      className="w-full rounded-xl border border-line bg-cream px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200"
                    />

                    <button
                      type="button"
                      onClick={handleClaim}
                      disabled={claiming}
                      className="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-stock hover:bg-stock-700 text-white py-3 font-black transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                      {claiming ? (
                        <Loader2 size={18} className="animate-spin" />
                      ) : (
                        <CheckCircle2 size={18} />
                      )}
                      پرداخت کردم
                    </button>
                  </div>
                )}
              </section>
            )}

            <section className="bg-surface rounded-3xl border border-line shadow-sm p-5 sm:p-7">
              <div className="flex items-center gap-3 mb-5">
                <div className="w-11 h-11 rounded-xl bg-cream text-muted flex items-center justify-center">
                  <ShoppingBag size={22} />
                </div>

                <div>
                  <h2 className="text-lg font-black">اطلاعات پرداخت</h2>
                  <p className="text-sm text-muted mt-1">
                    {isCod
                      ? "پرداخت هنگام تحویل سفارش"
                      : "پرداخت امن سفارش از طریق درگاه"}
                  </p>
                </div>
              </div>

              <div className="space-y-3 text-sm text-muted leading-7">
                {isCod ? (
                  <p>
                    مبلغ سفارش هنگام تحویل توسط مأمور ارسال دریافت می‌شود و
                    پس از آن در سیستم ثبت می‌گردد.
                  </p>
                ) : (
                  <p>
                    پس از انتخاب گزینه پرداخت، سفارش شما به‌عنوان پرداخت‌شده ثبت
                    خواهد شد.
                  </p>
                )}
                <p>اطلاعات سفارش شما در حساب کاربری قابل مشاهده خواهد بود.</p>
              </div>

              <div className="mt-5 flex items-center gap-2 text-xs text-muted-soft">
                <ShieldCheck size={16} />
                {isCod
                  ? "ثبت اطلاعات سفارش با روش پرداخت در محل"
                  : "پرداخت امن و ثبت اطلاعات سفارش"}
              </div>
            </section>
          </div>

          <div>
            <section className="bg-surface rounded-3xl border border-line shadow-sm p-5 sm:p-6 lg:sticky lg:top-6">
              <div className="flex items-center gap-3 pb-5 border-b border-line">
                <div className="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                  <CreditCard size={22} />
                </div>

                <div>
                  <h2 className="font-black text-lg">خلاصه پرداخت</h2>
                  <p className="text-xs text-muted mt-1">
                    مبلغ قابل پرداخت
                  </p>
                </div>
              </div>

              <div className="mt-5 space-y-4">
                <div className="flex items-center justify-between gap-4 text-sm">
                  <span className="text-muted">مبلغ کالاها</span>
                  <span className="font-bold text-ink">
                    {formatPrice(subtotal)}
                  </span>
                </div>

                {discount > 0 && (
                  <div className="flex items-center justify-between gap-4 text-sm">
                    <span className="text-discount">تخفیف</span>
                    <span className="font-bold text-discount">
                      - {formatPrice(discount)}
                    </span>
                  </div>
                )}

                <div className="flex items-center justify-between gap-4 text-sm">
                  <span className="text-muted">ارسال</span>
                  <span className="font-bold text-stock">
                    {shippingCost === 0
                      ? "رایگان"
                      : `${formatPrice(shippingCost)} تومان`}
                  </span>
                </div>

                {taxPercent > 0 && (
                  <div className="flex items-center justify-between gap-4 text-sm">
                    <span className="text-muted">
                      ارزش افزوده ({formatPrice(taxPercent)}٪)
                    </span>
                    <span className="font-bold text-ink">
                      {formatPrice(taxAmount)} تومان
                    </span>
                  </div>
                )}

                {codFee > 0 && (
                  <div className="flex items-center justify-between gap-4 text-sm">
                    <span className="text-muted">کارمزد پرداخت در محل</span>
                    <span className="font-bold text-ink">
                      {formatPrice(codFee)} تومان
                    </span>
                  </div>
                )}
              </div>

              <div className="mt-5 pt-5 border-t border-line">
                <div
                  className="rounded-xl bg-brand-50 border border-brand-100 p-4"
                  style={{
                    direction: "ltr",
                    textAlign: "left",
                  }}
                >
                  <p className="text-xs text-brand-500">مبلغ نهایی</p>
                  <p className="text-2xl font-black text-brand-700 mt-1 whitespace-nowrap">
                    {formatPrice(total)}
                  </p>
                  <p className="text-xs text-brand-500 mt-1">تومان</p>
                </div>
              </div>

              {!alreadyPaid && !isCod && !awaitingReview && (
                <button
                  type="button"
                  onClick={handlePayment}
                  disabled={paying}
                  className="mt-5 w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white py-3.5 font-black transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                >
                  {paying ? (
                    <>
                      <Loader2 size={19} className="animate-spin" />
                      در حال پرداخت...
                    </>
                  ) : (
                    <>
                      <CreditCard size={19} />
                      پرداخت {formatPrice(total)} تومان
                    </>
                  )}
                </button>
              )}

              <Link
                to="/account"
                className="mt-3 w-full inline-flex items-center justify-center gap-2 rounded-xl bg-line hover:bg-line-strong text-ink-soft py-3 font-bold transition"
              >
                بازگشت به حساب کاربری
                <ArrowRight size={17} />
              </Link>
            </section>
          </div>
        </div>
      </main>
    </Layout>
  );
}

export default Payment;
