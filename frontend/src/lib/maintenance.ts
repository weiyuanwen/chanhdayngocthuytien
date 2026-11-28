const headers = {
  "Cache-Control": "no-store",
  "Retry-After": "600",
  "X-Robots-Tag": "noindex",
};

export function maintenanceResponse(api = false, customMessage?: string) {
  const message = typeof customMessage === "string" && customMessage.trim()
    ? customMessage.trim()
    : "Trang đang bảo trì. Bạn vui lòng quay lại sau.";
  if (api) return Response.json({ message }, { status: 503, headers });

  const safeMessage = message.replaceAll("&", "&amp;").replaceAll("<", "&lt;").replaceAll(">", "&gt;");

  return new Response(`<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Trang đang bảo trì | Ngọc Thủy Tiên</title>
<style>
body{margin:0;background:#f5f3e9;color:#24583e;font:17px/1.6 system-ui,sans-serif}
body{min-height:100svh;display:flex;flex-direction:column}
main{flex:1;display:grid;place-items:center;padding:24px;box-sizing:border-box}
section{width:min(100%,34rem);border-top:4px solid #7d9c54;padding-top:24px}
h1{font-size:clamp(28px,5vw,42px);line-height:1.2}
a{display:inline-flex;align-items:center;min-height:44px;padding:4px 16px;background:#24583e;color:#fff}
a:focus-visible{outline:3px solid #24583e;outline-offset:3px}
footer{padding:20px 24px;background:#172a20;color:#fff;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:12px 24px}
footer a{background:transparent;padding:0}
</style>
</head>
<body><main><section>
<p>Nhà vườn Ngọc Thủy Tiên</p>
<h1>Trang đang bảo trì</h1>
<p>${safeMessage}</p>
<a href="tel:0987358181">Gọi 0987 35 81 81</a>
</section></main>
<footer><strong>Ngọc Thủy Tiên</strong><span>Chư Sê, Gia Lai</span><a href="tel:0987358181">Liên hệ nhà vườn</a></footer>
</body>
</html>`, { status: 503, headers: { ...headers, "Content-Type": "text/html; charset=utf-8" } });
}
