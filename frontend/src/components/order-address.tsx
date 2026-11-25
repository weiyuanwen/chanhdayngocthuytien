"use client";

import { getPublicJson } from "@/lib/public-json";
import { useCallback, useEffect, useRef, useState } from "react";

type Place = { code: string; label: string };

function PlaceSelect({ label, query, onSelect, onError }: {
  label: string;
  query: string;
  onSelect: (place?: Place) => void;
  onError: () => void;
}) {
  const [places, setPlaces] = useState<Place[]>([]);

  useEffect(() => {
    const controller = new AbortController();
    const timer=setTimeout(()=>{controller.abort();onError();},8000);
    getPublicJson("/api/address" + query, 7000, controller.signal)
      .then(data => {
        const rows=data as Place[];
        if (!Array.isArray(rows) || !rows.length || !rows.every(p=>typeof p.code==="string"&&typeof p.label==="string")) throw new Error();
        setPlaces(rows);
      })
      .catch(() => { if (!controller.signal.aborted) onError(); }).finally(()=>clearTimeout(timer));
    return () => {clearTimeout(timer);controller.abort();};
  }, [query, onError]);

  return <label>{label}
    <select required defaultValue="" onChange={event => {
      const code = event.currentTarget.value;
      onSelect(places.find(place => place.code === code));
    }}>
      <option value="">{places.length ? `Chọn ${label.toLowerCase()}` : "Đang tải…"}</option>
      {places.map(place => <option key={place.code} value={place.code}>{place.label}</option>)}
    </select>
  </label>;
}

export function OrderAddress() {
  const [province, setProvince] = useState<Place>();
  const [district, setDistrict] = useState<Place>();
  const [ward, setWard] = useState<Place>();
  // The imported selector uses pre-2025 province/district/ward boundaries.
  // Prefer an address written in current administrative terms at checkout.
  const [manual, setManual] = useState(true);
  const [failed, setFailed] = useState(false);
  const [street, setStreet] = useState("");
  const streetInput = useRef<HTMLInputElement>(null);
  const showManualEntry = useCallback(() => setFailed(true), []);
  const suffix = manual || failed ? "" : [ward, district, province].map(place => place?.label).filter(Boolean).join(", ");

  return <fieldset className="order-address">
    <legend>Địa chỉ nhận hàng</legend>
    {failed && <p role="status">Chưa tải được danh sách. Bạn nhập địa chỉ bên dưới nhé.</p>}
    {manual && <p className="store-muted">Nhập địa chỉ theo đơn vị hành chính hiện tại. Nhân viên CSKH sẽ xác nhận địa chỉ trước khi giao hàng.</p>}
    {!manual && !failed && <>
      <small>Chọn theo địa chỉ cũ · <a href="https://tinhthanhpho.com/api-docs" target="_blank" rel="noreferrer">Nguồn dữ liệu</a></small>
      <PlaceSelect label="Tỉnh/thành phố" query="" onError={showManualEntry} onSelect={place => {
        setProvince(place); setDistrict(undefined); setWard(undefined);
      }}/>
      {province && <PlaceSelect key={province.code} label="Quận/huyện" query={`?province=${province.code}`} onError={showManualEntry} onSelect={place => {
        setDistrict(place); setWard(undefined);
      }}/>}
      {district && <PlaceSelect key={district.code} label="Xã/phường" query={`?district=${district.code}`} onError={showManualEntry} onSelect={setWard}/>}
    </>}
    <button type="button" className="premium-link" onClick={() => {
      // Keep user-entered text when switching to the optional legacy selectors.
      // Reading the DOM also preserves keystrokes entered before hydration.
      if (streetInput.current) setStreet(streetInput.current.value);
      setManual(!(manual||failed)); setFailed(false); setProvince(undefined); setDistrict(undefined); setWard(undefined);
    }}>{manual||failed ? "Chọn theo danh sách" : "Nhập địa chỉ đầy đủ"}</button>
    {(manual || failed || ward) && <label>{manual || failed ? "Địa chỉ đầy đủ" : "Số nhà, đường hoặc thôn/ấp"}
      <input ref={streetInput} name="address" required maxLength={800} autoComplete="street-address" defaultValue={street}/>
    </label>}
    <input type="hidden" name="address_area" value={suffix}/>
  </fieldset>;
}
