import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtemp, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { sendWithZaloAgent } from './zalo-agent-adapter.mjs';

test('requires a group and a confirmed Zalo message ID', async () => {
  const dir = await mkdtemp(join(tmpdir(), 'zalo-adapter-'));
  try {
    const bin = join(dir, 'zalo-agent');
    await writeFile(bin, '#!/bin/sh\nprintf \'{"message":{"msgId":"123"}}\'\n', { mode: 0o700 });
    await sendWithZaloAgent({ binary: bin, groupId: '12345', text: 'Tin thử' });
    await assert.rejects(sendWithZaloAgent({ binary: bin, groupId: '', text: 'Tin thử' }));
    await writeFile(bin, '#!/bin/sh\nprintf \'{}\'\n');
    await assert.rejects(sendWithZaloAgent({ binary: bin, groupId: '12345', text: 'Tin thử' }));
  } finally {
    await rm(dir, { recursive: true, force: true });
  }
});
