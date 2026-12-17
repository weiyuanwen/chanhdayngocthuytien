#!/usr/bin/env node
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { pathToFileURL } from 'node:url';

const execute = promisify(execFile);

export async function sendWithZaloAgent({ binary, groupId, text }) {
  if (!binary || !/^\/[\s\S]+$/.test(binary) || !/^\d+$/.test(groupId || '') ||
      typeof text !== 'string' || !text.trim()) {
    throw new Error('Invalid adapter configuration or message');
  }
  const { stdout } = await execute(binary, ['--json', 'msg', 'send', groupId, text, '-t', '1'], {
    timeout: 45000,
    maxBuffer: 1024 * 1024,
    encoding: 'utf8',
    env: { ...process.env, NO_COLOR: '1' },
  });
  const result = JSON.parse(stdout);
  if (!(result?.message?.msgId || result?.msgId)) {
    throw new Error('Zalo did not confirm a message ID');
  }
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    let input = '';
    for await (const chunk of process.stdin) {
      input += chunk;
      if (input.length > 65536) throw new Error('Input too large');
    }
    const payload = JSON.parse(input);
    await sendWithZaloAgent({ binary: process.env.ZALO_AGENT_BIN, groupId: process.env.ZALO_GROUP_ID, text: payload.text });
  } catch {
    // Do not print CLI output, which may contain customer data or session details.
    process.exitCode = 1;
  }
}
