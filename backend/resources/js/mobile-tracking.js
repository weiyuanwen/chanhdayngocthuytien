export function trackProductSelection(button, name) {
    const item = {
        item_id: button.dataset.consult,
        item_name: name,
        item_category: 'seedlings',
    };
    if (button.dataset.itemPrice !== '') {
        item.price = Number(button.dataset.itemPrice);
    }

    const ecommerce = {
        currency: 'VND',
        item_list_id: 'mobile_featured_seedlings',
        item_list_name: 'Giống chanh dây nổi bật',
        items: [item],
    };

    if (typeof window.gtag === 'function') {
        window.gtag('event', 'select_item', ecommerce);
        return;
    }

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push({ event: 'select_item', ecommerce });
}
