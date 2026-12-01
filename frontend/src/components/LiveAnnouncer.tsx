import { useEffect, useState } from "react";

import {
  ANNOUNCEMENT_EVENT,
  type AnnouncementDetail,
} from "../utils/announce";

/**
 * ناحیهٔ زندهٔ سراسری صفحه (aria-live).
 *
 * یک‌بار در `Layout` رندر می‌شود و هر پیامی که با `announce()` فرستاده شود را
 * در یک `<div class="sr-only">` با `role="status"` (یا `role="alert"` برای
 * پیام‌های فوری) می‌گذارد؛ متن روی صفحه دیده نمی‌شود ولی صفحه‌خوان آن را
 * می‌خواند. `key` عوض نمی‌شود تا DOM پایدار بماند و مرورگر تغییر متن را
 * تشخیص دهد.
 */
export default function LiveAnnouncer() {
  const [politeMessage, setPoliteMessage] = useState("");
  const [assertiveMessage, setAssertiveMessage] = useState("");

  useEffect(() => {
    function handleAnnouncement(event: Event) {
      const detail = (event as CustomEvent<AnnouncementDetail>).detail;
      const text = detail?.message?.trim() ?? "";

      if (!text) {
        return;
      }

      if (detail.politeness === "assertive") {
        setAssertiveMessage(text);
        setPoliteMessage("");
        return;
      }

      setPoliteMessage(text);
      setAssertiveMessage("");
    }

    window.addEventListener(ANNOUNCEMENT_EVENT, handleAnnouncement);

    return () =>
      window.removeEventListener(ANNOUNCEMENT_EVENT, handleAnnouncement);
  }, []);

  return (
    <>
      <div
        className="sr-only"
        role="status"
        aria-live="polite"
        aria-atomic="true"
      >
        {politeMessage}
      </div>

      <div
        className="sr-only"
        role="alert"
        aria-live="assertive"
        aria-atomic="true"
      >
        {assertiveMessage}
      </div>
    </>
  );
}
