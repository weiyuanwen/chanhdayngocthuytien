<dialog id="consultation" aria-labelledby="consultation-title" class="mobile-dialog rounded-3xl bg-white text-green-950 shadow-xl">
    <header class="mobile-consultation-header">
        <img data-selected-photo hidden alt="" class="mobile-consultation-photo">
        <div class="min-w-0">
            <h2 id="consultation-title">Đăng ký tư vấn giống</h2>
            <p data-selected-name hidden class="mobile-consultation-name"></p>
            <p data-selected-price hidden class="font-extrabold text-green-800"></p>
        </div>
        <button type="button" data-close class="mobile-action mobile-consultation-close" aria-label="Đóng" autofocus>
            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
        </button>
    </header>
    <form id="consultation-form" class="mobile-consultation-form">
        <label data-product-picker class="mobile-field">
            <x-heroicon-o-squares-2x2 class="mobile-field-icon" aria-hidden="true" />
            <span>Giống quan tâm
                <select name="product">
                    <option value="">Chưa biết chọn giống</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </span>
        </label>
        <label class="mobile-field">
            <x-heroicon-o-user class="mobile-field-icon" aria-hidden="true" />
            <span>Họ và tên <span class="text-red-700" aria-hidden="true">*</span>
                <input name="customer_name" autocomplete="name" placeholder="Nhập họ tên của anh/chị" required maxlength="160">
            </span>
        </label>
        <label class="mobile-field">
            <x-heroicon-o-phone class="mobile-field-icon" aria-hidden="true" />
            <span>Số điện thoại <span class="text-red-700" aria-hidden="true">*</span>
                <input name="phone" type="tel" autocomplete="tel" placeholder="Nhập số để vườn ươm gọi lại" required maxlength="18">
            </span>
        </label>
        <label class="mobile-field">
            <x-heroicon-o-map-pin class="mobile-field-icon" aria-hidden="true" />
            <span>Khu vực trồng <span class="text-red-700" aria-hidden="true">*</span>
                <select name="province" required>
                    <option value="">Chọn khu vực trồng</option>
                    @foreach (\App\Models\ConsultationRequest::GROWING_REGIONS as $region)
                        <option value="{{ $region }}">{{ $region }}</option>
                    @endforeach
                </select>
            </span>
        </label>
        <label class="mobile-field">
            <x-heroicon-o-sparkles class="mobile-field-icon" aria-hidden="true" />
            <span>Số lượng cây dự kiến <span class="text-red-700" aria-hidden="true">*</span>
                <select name="quantity_choice" required>
                    <option value="">Chọn số lượng cây</option>
                    @foreach ([100, 200, 500, 1000] as $quantity)
                        <option value="{{ $quantity }}">{{ number_format($quantity, 0, ',', '.') }} cây</option>
                    @endforeach
                    <option value="custom">Nhập số lượng khác</option>
                </select>
            </span>
        </label>
        <label data-custom-quantity class="mobile-field" hidden>
            <x-heroicon-o-sparkles class="mobile-field-icon" aria-hidden="true" />
            <span>Số lượng khác
                <input name="quantity" type="number" inputmode="numeric" min="1" max="1000000" placeholder="Nhập số cây" disabled>
            </span>
        </label>
        <label class="mobile-field">
            <x-heroicon-o-chat-bubble-left-ellipsis class="mobile-field-icon" aria-hidden="true" />
            <span>Ghi chú thêm <span class="font-normal">(nếu có)</span>
                <textarea name="note" rows="1" placeholder="Ví dụ: diện tích vườn, thời gian trồng" maxlength="1200"></textarea>
            </span>
        </label>
        <button type="submit" class="mobile-action mobile-yellow mobile-consultation-submit">
            <x-heroicon-s-paper-airplane class="size-5" aria-hidden="true" /> Gửi đăng ký tư vấn
        </button>
    </form>
    <p data-consultation-status role="status" class="mobile-consultation-status"></p>
    <p class="mobile-consultation-note">
        <x-heroicon-s-phone class="size-5 shrink-0" aria-hidden="true" />
        <span>Sau khi gửi, vườn ươm sẽ gọi lại để tư vấn và xác nhận nhu cầu.</span>
    </p>
    <ul class="mobile-consultation-details">
        <li><x-heroicon-o-banknotes class="size-5 shrink-0" aria-hidden="true" /> Chưa cần thanh toán khi đăng ký</li>
        <li><x-heroicon-o-shield-check class="size-5 shrink-0" aria-hidden="true" /> Thông tin dùng để liên hệ tư vấn</li>
    </ul>
    <footer class="mobile-consultation-contact">
        <p>Hoặc liên hệ ngay</p>
        <div class="grid grid-cols-2 gap-2.5">
            <a class="mobile-action gap-1.5 border border-green-800 bg-green-50" href="tel:{{ $phone }}">
                <x-heroicon-s-phone class="size-4" aria-hidden="true" /> Gọi ngay
            </a>
            <a class="mobile-action gap-1.5 border border-blue-600 text-blue-700" href="https://zalo.me/{{ $phone }}">
                <img src="{{ asset('images/zalo-icon.png') }}" alt="" width="20" height="20" class="size-5 shrink-0"> Chat Zalo
            </a>
        </div>
    </footer>
</dialog>
