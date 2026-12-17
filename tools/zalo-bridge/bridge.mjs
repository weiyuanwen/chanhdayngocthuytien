import Pusher from 'pusher-js';
import { spawn } from 'node:child_process';
import { readFile, writeFile, rename, mkdir } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';

const { BACKEND_URL, PUSHER_KEY, PUSHER_CLUSTER, MAC_TOKEN, ZALO_SEND_COMMAND } = process.env;
if (![BACKEND_URL, PUSHER_KEY, PUSHER_CLUSTER, MAC_TOKEN, ZALO_SEND_COMMAND].every(Boolean)) {
  console.error('Thiếu cấu hình môi trường cho cầu nối Zalo.');
  process.exit(1);
}
const base = BACKEND_URL.replace(/\/$/, '') + '/api/thong-bao-zalo';
const ledger = resolve(process.env.BRIDGE_LEDGER || './state/sent.json');
await mkdir(dirname(ledger), { recursive: true, mode: 0o700 });
let sent = new Set();
try {
  sent = new Set(JSON.parse(await readFile(ledger, 'utf8')));
} catch (error) {
  if (error.code !== 'ENOENT') throw error;
}

async function api(path, method = 'GET', body) {
  const response = await fetch(base + path, {
    method,
    headers: { Authorization: 'Bearer ' + MAC_TOKEN, Accept: 'application/json', 'Content-Type': 'application/json' },
    body: body ? JSON.stringify(body) : undefined,
    signal: AbortSignal.timeout(15000),
  });
  if (!response.ok) throw new Error('HTTP ' + response.status);
  return response.json();
}

function messageFor({ event, record: r }) {
  if (event === 'website.order.created') {
    const items = (r.items || []).map(i => `- ${i.product_name}: ${i.quantity}`).join('\n');
    return `ĐƠN HÀNG MỚI TỪ WEBSITE\nKhách: ${r.customer_name}\nSĐT: ${r.phone}\nĐịa chỉ: ${r.address}\n${items}\nTổng: ${Number(r.subtotal).toLocaleString('vi-VN')} đ\nMã đơn: ${r.id}`;
  }
  return `YÊU CẦU TƯ VẤN MỚI TỪ WEBSITE\nKhách: ${r.customer_name}\nSĐT: ${r.phone}\nKhu vực: ${r.province || 'Chưa cung cấp'}\nNội dung: ${r.message || r.topic}\nMã yêu cầu: ${r.id}`;
}

// The adapter reads one JSON object from stdin and exits 0 only after Zalo confirms sending.
function sendToZalo(notification) {
  return new Promise((resolve, reject) => {
    const child = spawn(ZALO_SEND_COMMAND, [], { stdio: ['pipe', 'ignore', 'ignore'], shell: false });
    const timer = setTimeout(() => child.kill('SIGTERM'), 60000);
    child.on('error', error => { clearTimeout(timer); reject(error); });
    child.on('close', code => {
      clearTimeout(timer);
      code === 0 ? resolve() : reject(new Error('Zalo adapter failed'));
    });
    child.stdin.on('error', () => {});
    child.stdin.end(JSON.stringify({ notification_id: notification.id, text: messageFor(notification) }) + '\n');
  });
}

let running = false;
async function drain() {
  if (running) return;
  running = true;
  try {
    const { notifications } = await api('/cho-gui');
    for (const { id } of notifications) {
      try {
        if (!sent.has(id)) {
          const notification = await api('/' + id);
          await sendToZalo(notification);
          const updated = new Set([...sent, id]);
          await writeFile(ledger + '.tmp', JSON.stringify([...updated]), { mode: 0o600 });
          await rename(ledger + '.tmp', ledger);
          sent = updated;
        }
        await api('/' + id + '/da-gui', 'POST');
        console.log('Đã xác nhận thông báo', id);
      } catch {
        console.error('Chưa xử lý được thông báo', id, 'sẽ thử lại.');
      }
    }
  } catch {
    console.error('Không lấy được danh sách thông báo.');
  } finally {
    running = false;
  }
}

const pusher = new Pusher(PUSHER_KEY, {
  cluster: PUSHER_CLUSTER,
  forceTLS: true,
  channelAuthorization: {
    customHandler: (params, callback) => {
      api('/xac-thuc-kenh', 'POST', { socket_id: params.socketId, channel_name: params.channelName }).then(
        data => callback(null, data),
        error => callback(error, null),
      );
    },
  },
});
const channel = pusher.subscribe('private-website-notifications');
channel.bind('pusher:subscription_succeeded', () => { console.log('Đã kết nối Pusher.'); void drain(); });
channel.bind('bridge-test', () => console.log('Đã nhận sự kiện thử từ backend.'));
channel.bind('website.order.created', () => void drain());
channel.bind('website.consultation.created', () => void drain());
channel.bind('pusher:subscription_error', () => console.error('Không đăng ký được kênh Pusher.'));
setInterval(() => void drain(), 60000);
void drain();
