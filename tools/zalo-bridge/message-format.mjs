export function messageFor({ event, record: r }) {
  if (event === 'website.order.created') {
    const items = (r.items || []).map(i => `- ${i.product_name}: ${i.quantity}`).join('\n');
    return `ĐƠN HÀNG MỚI TỪ WEBSITE\nKhách: ${r.customer_name}\nSĐT: ${r.phone}\nĐịa chỉ: ${r.address}\n${items}\nTổng: ${Number(r.subtotal).toLocaleString('vi-VN')} đ\nMã đơn: ${r.id}`;
  }
  if (event === 'website.newsletter.created') {
    return `ĐĂNG KÝ NHẬN TIN MỚI TỪ WEBSITE\nSĐT: ${r.phone}\nMã đăng ký: ${r.id}`;
  }
  return `YÊU CẦU TƯ VẤN MỚI TỪ WEBSITE\nKhách: ${r.customer_name}\nSĐT: ${r.phone}\nKhu vực: ${r.province || 'Chưa cung cấp'}\nNội dung: ${r.message?.trim() || 'Chưa cung cấp nội dung'}\nMã yêu cầu: ${r.id}`;
}
