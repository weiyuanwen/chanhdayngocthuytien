import {sanitizeSnapshotHtml} from "./sanitize-snapshot-html.mjs";
import assert from "node:assert/strict";
const tests=[
  ['<a href="java&#x73;cript:alert(1)">x</a>','Unsafe link protocol'],
  ['<a href="javascript:alert(1)">x</a>','Unsafe link protocol'],
  ['<a href="JaVaScRiPt:alert(1)">x</a>','Unsafe link protocol'],
  ['<img src="data:image/svg+xml;base64,YQ==">','Unsafe media URL'],
  ['<img src="//evil.example/img.png">','Unsafe media URL'],
  ['<img src="/images/../../secret.png">','Unsafe media URL'],
  ['<svg onload="alert(1)"></svg>','Disallowed HTML element'],
  ['<scriPt>alert(1)</scriPt>','Disallowed HTML element'],
  ['<iframe src="https://attacker.invalid"></iframe>','Disallowed HTML element'],
  ['<form action="/api/don-hang"></form>','Disallowed HTML element'],
];
for(const [html,error] of tests){
 assert.throws(()=>sanitizeSnapshotHtml(html),e=>String(e.message).includes(error),html);
}
const stripped=sanitizeSnapshotHtml('<p onclick="alert(1)" style="display:none">OK</p>');
assert.equal(stripped.html,'<p>OK</p>');
assert.equal(stripped.changed,true);
const safe=sanitizeSnapshotHtml('<p><a href="/cua-hang">Mua cây giống</a><img src="/images/migrated/001.webp" alt="Cây giống"></p>');
assert.match(safe.html,/href="\/cua-hang"/);
assert.match(safe.html,/src="\/images\/migrated\/001.webp"/);
console.log("PASS: 10 encoded/active-content attacks blocked; unsafe attributes stripped; safe legacy HTML preserved");
