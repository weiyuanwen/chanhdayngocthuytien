"use client";

import { getPublicJson } from "@/lib/public-json";
import { useCallback, useEffect, useRef, useState } from "react";

type Place = { code: string; label: string };

const centralHighlandProvinceCodes = new Set(["62", "64", "66", "67", "68"]);

function PlaceSelect({
  label,
  query,
  onSelect,
  onError,
  disabled = false,
  allowedCodes,
  onOther,
}: {
  label: string;
  query: string;
  onSelect: (place?: Place) => void;
  onError: () => void;
  disabled?: boolean;
  allowedCodes?: ReadonlySet<string>;
  onOther?: () => void;
}) {
  const [places, setPlaces] = useState<Place[]>([]);
  useEffect(() => {
    const controller = new AbortController();
    const timer = setTimeout(() => {
      controller.abort();
      onError();
    }, 8000);
    getPublicJson("/api/dia-chi" + query, 7000, controller.signal)
      .then((data) => {
        const rows = data as Place[];
        if (
          !Array.isArray(rows) ||
          !rows.length ||
          !rows.every((p) => typeof p.code === "string" && typeof p.label === "string")
        )
          throw new Error("Invalid address data");
        const options = allowedCodes ? rows.filter(({ code }) => allowedCodes.has(code)) : rows;
        if (!options.length) throw new Error("No matching address data");
        setPlaces(options);
      })
      .catch(() => {
        if (!controller.signal.aborted) onError();
      })
      .finally(() => clearTimeout(timer));
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [query, onError, allowedCodes]);

  return (
    <label>
      {label}
      <select
        required
        disabled={disabled}
        defaultValue=""
        onChange={(event) => {
          const value = event.currentTarget.value;
          if (value === "other" && onOther) onOther();
          else onSelect(places.find((place) => place.code === value));
        }}
      >
        <option value="">
          {places.length ? `Chọn ${label.toLowerCase()}` : disabled ? "Chưa có danh sách" : "Đang tải…"}
        </option>
        {places.map((place) => (
          <option key={place.code} value={place.code}>
            {place.label}
          </option>
        ))}
        {onOther && <option value="other">Tỉnh khác</option>}
      </select>
    </label>
  );
}

export function OrderAddress({
  disabled = false,
  invalid = false,
  provinceOnly = false,
}: {
  disabled?: boolean;
  invalid?: boolean;
  provinceOnly?: boolean;
}) {
  const [province, setProvince] = useState<Place>();
  const [district, setDistrict] = useState<Place>();
  const [ward, setWard] = useState<Place>();
  const [manual, setManual] = useState(false);
  const [failed, setFailed] = useState(false);
  const [street, setStreet] = useState("");
  const streetInput = useRef<HTMLInputElement>(null);
  const showManualEntry = useCallback(() => setFailed(true), []);
  const suffix =
    manual || failed
      ? ""
      : [ward, district, province]
          .map((p) => p?.label)
          .filter(Boolean)
          .join(", ");

  return (
    <fieldset
      className={`order-address${provinceOnly ? " order-address-province-only" : ""}`}
      disabled={disabled}
    >
      <legend>{provinceOnly ? "Khu vực nhận hàng" : "Địa chỉ nhận hàng"}</legend>
      {provinceOnly ? (
        <>
          <small>Chọn tỉnh/thành phố để đội ngũ tư vấn xác nhận khi liên hệ.</small>
          {!manual && !failed && (
            <PlaceSelect
              label="Tỉnh/thành phố"
              query="?scheme=legacy"
              allowedCodes={centralHighlandProvinceCodes}
              onOther={() => {
                setProvince(undefined);
                setManual(true);
              }}
              disabled={disabled}
              onError={showManualEntry}
              onSelect={setProvince}
            />
          )}
          {(manual || failed) && (
            <label>
              Tỉnh/thành phố
              <input
                ref={streetInput}
                name="address"
                required
                maxLength={120}
                autoComplete="address-level1"
                placeholder="Nhập tên tỉnh/thành phố"
                value={street}
                onChange={(event) => setStreet(event.target.value)}
                aria-invalid={invalid || undefined}
                aria-describedby={invalid ? "order-error" : undefined}
              />
            </label>
          )}
          {!manual && !failed && <input type="hidden" name="address" value={province?.label ?? ""} />}
        </>
      ) : (
        <>
          {failed && <p role="status">Không tải được danh mục địa chỉ. Bạn có thể nhập địa chỉ đầy đủ.</p>}
          {manual && (
            <p className="store-muted">
              Nhập số nhà, thôn/xóm, xã/phường và tỉnh/thành phố hiện tại. CSKH xác nhận trước khi giao hàng.
            </p>
          )}
          {!manual && (
            <>
              <small>Địa chỉ cũ trước sáp nhập</small>
              <div className="order-address-row">
                <PlaceSelect
                  label="Tỉnh/thành phố"
                  query="?scheme=legacy"
                  allowedCodes={centralHighlandProvinceCodes}
                  onOther={() => {
                    setProvince(undefined);
                    setDistrict(undefined);
                    setWard(undefined);
                    setManual(true);
                  }}
                  disabled={failed}
                  onError={showManualEntry}
                  onSelect={(place) => {
                    setProvince(place);
                    setDistrict(undefined);
                    setWard(undefined);
                  }}
                />
                {province ? (
                  <PlaceSelect
                    key={province.code}
                    label="Quận/huyện"
                    query={`?province=${province.code}`}
                    disabled={failed}
                    onError={showManualEntry}
                    onSelect={(place) => {
                      setDistrict(place);
                      setWard(undefined);
                    }}
                  />
                ) : (
                  <label>
                    Quận/huyện
                    <select disabled>
                      <option>Chọn tỉnh trước</option>
                    </select>
                  </label>
                )}
              </div>
              {district && (
                <PlaceSelect
                  key={district.code}
                  label="Xã/phường"
                  query={`?district=${district.code}`}
                  disabled={failed}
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
              setManual(!manual);
              setFailed(false);
              setProvince(undefined);
              setDistrict(undefined);
              setWard(undefined);
            }}
          >
            {manual ? "Chọn địa chỉ từ danh sách" : "Nhập địa chỉ đầy đủ"}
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
        </>
      )}
    </fieldset>
  );
}
