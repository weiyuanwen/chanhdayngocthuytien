import { trackProductSelection } from './mobile-tracking';

function enableConsultation(dialog) {
    const form = dialog.querySelector('form');
    const fields = form.elements;
    const status = dialog.querySelector('[role="status"]');
    const photo = dialog.querySelector('[data-selected-photo]');
    const name = dialog.querySelector('[data-selected-name]');
    const productPicker = form.querySelector('[data-product-picker]');
    const customQuantity = form.querySelector('[data-custom-quantity]');
    const price = dialog.querySelector('[data-selected-price]');
    const buttons = [...document.querySelectorAll('[data-consult]')];
    const submit = form.querySelector('[type="submit"]');
    let opener;
    let attempt;
    let complete = false;

    function updateProduct() {
        const selected = fields.product.value;
        const button = buttons.find((item) => selected !== '' && item.dataset.consult === selected);
        name.textContent = button ? fields.product.selectedOptions[0].text : '';
        name.hidden = !button;
        price.textContent = button?.dataset.price || '';
        price.hidden = !price.textContent;
        const image = button ? button.closest('article').querySelector('img')?.src : '';
        photo.hidden = !image;
        if (image) photo.src = image;
    }

    function updateQuantity() {
        const isCustom = fields.quantity_choice.value === 'custom';
        customQuantity.hidden = !isCustom;
        fields.quantity.disabled = !isCustom;
        fields.quantity.required = isCustom;
    }

    fields.quantity_choice.addEventListener('change', updateQuantity);
    fields.product.addEventListener('change', updateProduct);
    buttons.forEach((button) => button.addEventListener('click', () => {
        opener = button;
        if (complete) {
            form.reset();
            complete = false;
            status.textContent = '';
            form.hidden = false;
            updateQuantity();
        }
        fields.product.value = button.dataset.consult;
        productPicker.hidden = Boolean(button.dataset.consult);
        updateProduct();
        dialog.showModal();
        if (button.dataset.consult) trackProductSelection(button, fields.product.selectedOptions[0].text);
    }));
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => opener?.focus());

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled || complete) return;
        const digits = fields.phone.value.replace(/\D/g, '');
        const phone = digits.replace(/^0(?=\d{9}$)/, '84');
        if (!/^84\d{9}$/.test(phone)) {
            status.textContent = 'Bác nhập số điện thoại Việt Nam hợp lệ.';
            fields.phone.focus();
            return;
        }
        const province = fields.province.value;
        const quantity = fields.quantity.disabled ? fields.quantity_choice.value : fields.quantity.value;
        const payload = {
            customer_name: fields.customer_name.value.trim(),
            phone,
            province,
            topic: 'seedling',
            message: [
                'Giống: ' + fields.product.selectedOptions[0].text,
                'Khu vực trồng: ' + province,
                'Số lượng dự kiến: ' + quantity + ' cây',
                fields.note.value.trim() && 'Ghi chú: ' + fields.note.value.trim(),
            ].filter(Boolean).join('\n'),
        };
        const fingerprint = JSON.stringify(payload);
        if (attempt?.fingerprint !== fingerprint) {
            // getRandomValues also works on Herd's plain HTTP .test origin.
            const bytes = crypto.getRandomValues(new Uint8Array(16));
            bytes[6] = (bytes[6] & 15) | 64;
            bytes[8] = (bytes[8] & 63) | 128;
            const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
            attempt = { fingerprint, id: hex.replace(/^(........)(....)(....)(....)/, '$1-$2-$3-$4-') };
        }
        submit.disabled = true;
        status.textContent = 'Đang gửi yêu cầu…';
        try {
            const response = await fetch('/api/yeu-cau-tu-van', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...payload, request_id: attempt.id }),
            });
            const result = await response.json();
            if (response.ok && result.request_number) {
                status.textContent = 'Đã nhận yêu cầu #' + result.request_number + '. Vườn ươm sẽ gọi lại cho bác.';
                complete = true;
                form.hidden = true;
                attempt = undefined;
            } else if (response.status === 429) {
                status.textContent = 'Bác vui lòng chờ một chút rồi gửi lại.';
            } else {
                status.textContent = Object.values(result.errors || {})[0]?.[0] || result.message || 'Chưa gửi được yêu cầu. Bác thử lại nhé.';
            }
        } catch {
            status.textContent = 'Kết nối bị gián đoạn. Bác có thể bấm gửi lại.';
        } finally {
            submit.disabled = false;
        }
    });
}

const consultation = document.querySelector('#consultation');
if (consultation) enableConsultation(consultation);
