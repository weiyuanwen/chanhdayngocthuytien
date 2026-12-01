"use client";

import { getPublicJson } from "@/lib/public-json";
import { useCallback, useEffect, useRef, useState } from "react";

type Place = { code: string; label: string };

function PlaceSelect({
  label,
  query,
  onSelect,
  onError,
}: {
  label: string;
  query: string;
  onSelect: (place?: Place) => void;
  onError: () => void;
}) {
  const [places, setPlaces] = useState<Place[]>([]);
  useEffect(() => {
    const controller = new AbortController();
    const timer = setTimeout(() => {
      controller.abort();
      onError();
    }, 8000);
    getPublicJson("/api/address" + query, 7000, controller.signal)
      .then((data) => {
        const rows = data as Place[];
        if (
          !Array.isArray(rows) ||
          !rows.length ||
          !rows.every((p) => typeof p.code === "string" && typeof p.label === "string")
        )
          throw new Error("Invalid address data");
        setPlaces(rows);
      })
      .catch(() => {
        if (!controller.signal.aborted) onError();
      })
      .finally(() => clearTimeout(timer));
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [query, onError]);

  return (
    <label>
      {label}
      <select
        required
        defaultValue=""
        onChange={(event) => {
          onSelect(places.find((place) => place.code === event.currentTarget.value));
        }}
      >
        <option value="">{places.length ? `Chọn ${label.toLowerCase()}` : "Đang tải…"}</option>
        {places.map((place) => (
          <option key={place.code} value={place.code}>
            {place.label}
          </option>
        ))}
      </select>
    </label>
  );
}

export function OrderAddress({
  disabled = false,
  invalid = false,
}: {
  disabled?: boolean;
  invalid?: boolean;
}) {
  const [province, setProvince] = useState<Place>();
  const [ward, setWard] = useState<Place>();
  // Entering the full current address is always possible; the source is a
  // versioned, independently reviewed 2026 province/ward dataset.
  const [manual, setManual] = useState(true);
  const [failed, setFailed] = useState(false);
  const [street, setStreet] = useState("");
  const streetInput = useRef<HTMLInputElement>(null);
  const showManualEntry = useCallback(() => setFailed(true), []);
  const suffix =
    manual || failed
      ? ""
      : [province, ward]
          .map((p) => p?.label)
          .filter(Boolean)
          .join(", ");

  return (
    <fieldset className="order-address" disabled={disabled}>
      <legend>Địa chỉ nhận hàng</legend>
      {failed && <p role="status">Không tải được danh mục địa chỉ. Bạn có thể nhập địa chỉ đầy đủ.</p>}
      {manual && (
        <p className="store-muted">
          Nhập số nhà, thôn/xóm, xã/phường và tỉnh/thành phố hiện tại. CSKH xác nhận trước khi giao hàng.
        </p>
      )}
      {!manual && !failed && (
        <>
          <small>
            Địa chỉ 2 cấp sau 01/07/2025 ·{" "}
            <a href="https://diachiviet.com/du-lieu-mo/" target="_blank" rel="noopener noreferrer">
              Nguồn dữ liệu mở, CC BY 4.0
            </a>
          </small>
          <PlaceSelect
            label="Tỉnh/thành phố"
            query="?scheme=current"
            onError={showManualEntry}
            onSelect={(place) => {
              setProvince(place);
              setWard(undefined);
            }}
          />
          {province && (
            <PlaceSelect
              key={province.code}
              label="Xã/phường/đặc khu"
              query={`?scheme=current&province=${province.code}`}
              onError={showManualEntry}
              onSelect={setWard}
            />
          )}
        </>
      )}
      <button
        type="button"
        className="premium-link"
        onClick={() => {
          // Reading the live DOM also preserves input typed before hydration.
          if (streetInput.current) setStreet(streetInput.current.value);
          setManual(!(manual || failed));
          setFailed(false);
          setProvince(undefined);
          setWard(undefined);
        }}
      >
        {manual || failed ? "Chọn tỉnh/xã từ danh sách" : "Nhập địa chỉ đầy đủ"}
      </button>
      {(manual || failed || ward) && (
        <label>
          {manual || failed ? "Địa chỉ đầy đủ" : "Số nhà, đường hoặc thôn/ấp"}
          <input
            ref={streetInput}
            name="address"
            required
            maxLength={800}
            autoComplete="street-address"
            value={street}
            onChange={(event) => setStreet(event.target.value)}
            aria-invalid={invalid || undefined}
            aria-describedby={invalid ? "order-error" : undefined}
          />
        </label>
      )}
      <input type="hidden" name="address_area" value={suffix} />
    </fieldset>
  );
}
