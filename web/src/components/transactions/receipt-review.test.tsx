import { render, screen } from "@testing-library/react";
import { describe, expect, it, vi } from "vitest";

import { I18nProvider } from "@/lib/i18n/provider";
import type { Receipt } from "@/lib/types";

import { ExtractedFields, receiptDraft } from "./receipt-scan-dialog";

vi.mock("next/navigation", () => ({ useRouter: () => ({ refresh: vi.fn() }) }));

// What the API returned for the synthetic Arabic-Indic receipt measured with real
// Tesseract (backend/tests/Fixtures/receipts/clean-arabic-digits.png): the merchant
// and currency were read, the date and the 87.50 total were not.
const arabicDigits: Receipt = {
  id: "r-ara",
  status: "processed",
  error: null,
  transaction_id: null,
  provider: "tesseract",
  created_at: "2026-11-14T09:00:00Z",
  extracted: {
    merchant: "بقالة الريحان",
    total: null,
    total_minor: null,
    currency: "ILS",
    date: null,
    suggested_category_id: null,
    confidence: 0.33,
    display_total: null,
  },
};

const cleanWestern: Receipt = {
  ...arabicDigits,
  id: "r-lat",
  extracted: { ...arabicDigits.extracted!, total: "87.50", total_minor: 8750, date: "2026-11-14", confidence: 1, display_total: "87.50 ₪" },
};

const renderAr = (receipt: Receipt) =>
  render(
    <I18nProvider locale="ar">
      <ExtractedFields extracted={receipt.extracted} />
    </I18nProvider>,
  );

describe("receipt review", () => {
  it("asks the user to check a receipt whose total and date OCR could not read", () => {
    renderAr(arabicDigits);
    expect(screen.getByText("بقالة الريحان")).toBeInTheDocument();
    expect(screen.getAllByText("غير موجود")).toHaveLength(2);
    expect(screen.getByRole("status")).toHaveTextContent("لم نعثر على بعض التفاصيل. راجعها في الخطوة التالية.");
  });

  it("leaves the amount and date for the user to enter instead of guessing", () => {
    const draft = receiptDraft(arabicDigits, "acc1");
    expect(draft).toMatchObject({ amount: "", merchant: "بقالة الريحان" });
    expect(draft).not.toHaveProperty("date");
  });

  it("shows no review notice when every field was read", () => {
    renderAr(cleanWestern);
    expect(screen.getByText("87.50 ₪")).toBeInTheDocument();
    expect(screen.queryByRole("status")).not.toBeInTheDocument();
  });
});
