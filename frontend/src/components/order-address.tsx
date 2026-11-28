"use client";

import { useCallback, useEffect, useState } from "react";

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
    async function loadPlaces() {
      const params = new URLSearchParams(query);
      const rows: Place[] = [];
      let lastPage = 1;
      for (let page = 1; page <= lastPage; page++) {
        params.set("page", String(page));
        const response = await fetch(`/api/address?${params}`, { signal: controller.signal });
        if (!response.ok) throw new Error();
        const result: { data: Place[]; last_page: number } = await response.json();
        rows.push(...result.data);
        lastPage = result.last_page;
      }
      if (!rows.length) throw new Error();
      if (!controller.signal.aborted) setPlaces(rows);
    }
    loadPlaces().catch(() => { if (!controller.signal.aborted) onError(); });
    return () => controller.abort();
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

const provinces: Place[] = [
  { code: "66", label: "Đắk Lắk" },
  { code: "67", label: "Đắk Nông" },
  { code: "64", label: "Gia Lai" },
  { code: "62", label: "Kon Tum" },
  { code: "68", label: "Lâm Đồng" },
];

export function OrderAddress() {
  const [province, setProvince] = useState("");
  const [district, setDistrict] = useState<Place>();
  const [ward, setWard] = useState<Place>();
  const [failed, setFailed] = useState(false);
  const showManualEntry = useCallback(() => setFailed(true), []);
  const manual = province === "other" || failed;

  return <fieldset className="order-address">
    <legend>Địa chỉ nhận hàng</legend>
    <div className="form-row order-address-row">
      <label>Tỉnh/thành phố
        <select required value={province} onChange={event => {
          setProvince(event.currentTarget.value);
          setDistrict(undefined);
          setWard(undefined);
          setFailed(false);
        }}>
          <option value="">Chọn tỉnh/thành phố</option>
          {provinces.map(place => <option key={place.code} value={place.code}>{place.label}</option>)}
          <option value="other">Khác</option>
        </select>
      </label>
      {!manual && (province ? <PlaceSelect key={province} label="Quận/huyện"
        query={`?province=${province}`} onError={showManualEntry} onSelect={place => {
          setDistrict(place);
          setWard(undefined);
        }}/> : <label>Quận/huyện<select disabled><option>Chọn tỉnh trước</option></select></label>)}
    </div>
    {failed && <p role="status">Chưa tải được danh sách. Vui lòng nhập địa chỉ đầy đủ.</p>}
    {!manual && district && <PlaceSelect key={district.code} label="Xã/phường"
      query={`?province=${province}&district=${district.code}`} onError={showManualEntry} onSelect={setWard}/>}
    {(manual || ward) && <label key={manual ? "manual" : ward?.code}>{manual ? "Địa chỉ đầy đủ" : "Số nhà, đường hoặc thôn/ấp"}
      <input name="address" required maxLength={800} autoComplete="street-address"
        placeholder={manual ? "Nhập số nhà, đường, xã/phường và tỉnh/thành phố" : undefined}/>
    </label>}
    <input type="hidden" name="address_only" value={manual ? "1" : "0"}/>
    <input type="hidden" name="province_code" value={manual ? "" : province}/>
    <input type="hidden" name="district_code" value={manual ? "" : district?.code ?? ""}/>
    <input type="hidden" name="ward_code" value={manual ? "" : ward?.code ?? ""}/>
  </fieldset>;
}
