import { test } from 'node:test';
import assert from 'node:assert/strict';
import { messageFor } from './message-format.mjs';

test('consultation shows customer content and hides internal topic', () => {
  const text = messageFor({ event: 'website.consultation.created', record: {
    id: 11, customer_name: 'Khách thử', phone: '0900000000',
    topic: 'seedling', message: 'Tư vấn giống chanh dây',
  } });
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
