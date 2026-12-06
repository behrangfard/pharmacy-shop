import { describe, expect, it } from "vitest";

import {
  formatCountdown,
  isValidMobile,
  normalizeMobileInput,
} from "./otpAuth";

describe("normalizeMobileInput", () => {
  it("keeps a valid mobile number unchanged", () => {
    expect(normalizeMobileInput("09121234567")).toBe("09121234567");
  });

  it("converts Persian digits to Latin", () => {
    expect(normalizeMobileInput("۰۹۱۲۱۲۳۴۵۶۷")).toBe("09121234567");
  });

  it("converts Arabic-Indic digits to Latin", () => {
    expect(normalizeMobileInput("٠٩١٢١٢٣٤٥٦٧")).toBe("09121234567");
  });

  it("strips +98, 0098 and 98 prefixes", () => {
    expect(normalizeMobileInput("+989121234567")).toBe("09121234567");
    expect(normalizeMobileInput("00989121234567")).toBe("09121234567");
    expect(normalizeMobileInput("989121234567")).toBe("09121234567");
  });

  it("adds the leading zero for a 10-digit number", () => {
    expect(normalizeMobileInput("9121234567")).toBe("09121234567");
  });

  it("removes spaces, dashes and parentheses", () => {
    expect(normalizeMobileInput("0912 123 4567")).toBe("09121234567");
    expect(normalizeMobileInput("(0912) 123-4567")).toBe("09121234567");
  });

  it("caps the input at 11 digits", () => {
    expect(normalizeMobileInput("0912123456789")).toBe("09121234567");
  });

  it("returns an empty string for non-digit input", () => {
    expect(normalizeMobileInput("")).toBe("");
    expect(normalizeMobileInput("موبایل")).toBe("");
  });
});

describe("isValidMobile", () => {
  it("accepts Iranian mobile numbers in any supported format", () => {
    expect(isValidMobile("09121234567")).toBe(true);
    expect(isValidMobile("۰۹۱۲۱۲۳۴۵۶۷")).toBe(true);
    expect(isValidMobile("+989121234567")).toBe(true);
  });

  it("rejects landline, short and over-long numbers", () => {
    expect(isValidMobile("02112345678")).toBe(false);
    expect(isValidMobile("0912123456")).toBe(false);
    expect(isValidMobile("091212345678")).toBe(false);
    expect(isValidMobile("")).toBe(false);
  });
});

describe("formatCountdown", () => {
  it("formats seconds as Persian mm:ss", () => {
    expect(formatCountdown(60)).toBe("۰۱:۰۰");
    expect(formatCountdown(125)).toBe("۰۲:۰۵");
    expect(formatCountdown(9)).toBe("۰۰:۰۹");
  });

  it("never returns a negative countdown", () => {
    expect(formatCountdown(0)).toBe("۰۰:۰۰");
    expect(formatCountdown(-5)).toBe("۰۰:۰۰");
  });
});
