import { useEffect, useState } from "react";

import ConfirmDialog from "./ConfirmDialog";
import {
  CONFIRM_DIALOG_EVENT,
  markConfirmHostMounted,
  type ConfirmRequestDetail,
} from "../utils/confirmAction";

/**
 * میزبان دیالوگ تأیید سراسری.
 *
 * یک‌بار در `Layout` (فروشگاه) و یک‌بار در `AdminLayout` (پنل) رندر می‌شود.
 * درخواست‌های `confirmAction()` را می‌گیرد، با `ConfirmDialog` مشترک نشان
 * می‌دهد و پاسخ را روی همان Promise برمی‌گرداند.
 */
export default function ConfirmActionHost() {
  const [request, setRequest] = useState<ConfirmRequestDetail | null>(null);

  useEffect(() => {
    markConfirmHostMounted(true);

    function handleRequest(event: Event) {
      const detail = (event as CustomEvent<ConfirmRequestDetail>).detail;

      if (!detail?.options) {
        return;
      }

      setRequest(detail);
    }

    window.addEventListener(CONFIRM_DIALOG_EVENT, handleRequest);

    return () => {
      window.removeEventListener(CONFIRM_DIALOG_EVENT, handleRequest);
      markConfirmHostMounted(false);
    };
  }, []);

  const answer = (confirmed: boolean) => {
    request?.resolve(confirmed);
    setRequest(null);
  };

  return (
    <ConfirmDialog
      open={Boolean(request)}
      title={request?.options.title ?? ""}
      description={request?.options.description}
      confirmLabel={request?.options.confirmLabel}
      cancelLabel={request?.options.cancelLabel}
      tone={request?.options.tone}
      onConfirm={() => answer(true)}
      onCancel={() => answer(false)}
    />
  );
}
