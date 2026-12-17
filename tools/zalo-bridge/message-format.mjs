const orderStatuses = {
  pending_confirmation: 'Chờ xác nhận',
  confirmed: 'Đã xác nhận',
  preparing: 'Đang chuẩn bị',
  shipping: 'Đang giao',
  completed: 'Đã giao',
  cancelled: 'Huỷ hàng',
  returned: 'Hoàn hàng',
};

const number = value => Number(value || 0).toLocaleString('vi-VN', { maximumFractionDigits: 2 });
const money = value => number(value) + ' ₫';

export function messageFor({ event, record: r }) {
  if (event === 'website.order.created') {
    const items = (r.items || []).map(i =>
      `• ${i.product_name} × ${number(i.quantity)} — ${money(i.unit_price)}/thùng`
    ).join('\n');
    const status = r.status_label || orderStatuses[r.status] || 'Chưa xác định';
    const location = r.province ? `📍 Tỉnh: ${r.province}\n` : '';
    return `🛒 ĐƠN HÀNG MỚI #${r.id}\n👤 ${r.customer_name} • ${r.phone}\n${location}🌱 Giống:\n${items || 'Chưa có chi tiết'}\n💰 Tạm tính: ${money(r.subtotal)}\n📌 Trạng thái: ${status}`;
  }
  if (event === 'website.newsletter.created') {
    return `📩 ĐĂNG KÝ NHẬN TIN MỚI #${r.id}\n📞 SĐT: ${r.phone}\n🌐 Nguồn: Website`;
  }
  return `💬 YÊU CẦU TƯ VẤN MỚI #${r.id}\n👤 ${r.customer_name} • ${r.phone}\n📍 Khu vực: ${r.province || 'Chưa cung cấp'}\n📝 Nội dung: ${r.message?.trim() || 'Chưa cung cấp nội dung'}`;
}
