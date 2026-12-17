import { test } from 'node:test';
import assert from 'node:assert/strict';
import { messageFor } from './message-format.mjs';

test('order uses Vietnamese status and readable quantity and price', () => {
  const text = messageFor({ event: 'website.order.created', record: {
    id: 1668, customer_name: 'Khách thử', phone: '0900000000', province: 'Gia Lai',
    status: 'pending_confirmation', subtotal: 220000000,
    items: [{ product_name: 'Chanh dây SUMMIT', quantity: '100.00', unit_price: 2200000 }],
  } });
  assert.match(text, /🛒 ĐƠN HÀNG MỚI #1668/);
  assert.match(text, /Trạng thái: Chờ xác nhận/);
  assert.match(text, /SUMMIT × 100 — 2\.200\.000 ₫\/thùng/);
  assert.doesNotMatch(text, /pending_confirmation|100,00/);
});

test('consultation shows customer content and hides internal topic', () => {
  const text = messageFor({ event: 'website.consultation.created', record: {
    id: 11, customer_name: 'Khách thử', phone: '0900000000',
    topic: 'seedling', message: 'Tư vấn giống chanh dây',
  } });
  assert.match(text, /💬 YÊU CẦU TƯ VẤN MỚI #11/);
  assert.match(text, /Nội dung: Tư vấn giống chanh dây/);
  assert.doesNotMatch(text, /seedling/);
});

test('empty consultation content does not expose internal topic', () => {
  const text = messageFor({ event: 'website.consultation.created', record: {
    id: 12, customer_name: 'Khách thử', phone: '0900000000', topic: 'seedling', message: ' ',
  } });
  assert.match(text, /Nội dung: Chưa cung cấp nội dung/);
  assert.doesNotMatch(text, /seedling/);
});

test('newsletter has its own notification type', () => {
  const text = messageFor({ event: 'website.newsletter.created', record: { id: 13, phone: '0900000000' } });
  assert.match(text, /📩 ĐĂNG KÝ NHẬN TIN MỚI #13/);
  assert.match(text, /Nguồn: Website/);
});
