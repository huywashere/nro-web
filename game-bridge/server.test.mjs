import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import net from 'node:net';
import { once } from 'node:events';
import { test } from 'node:test';
import WebSocket from 'ws';

test('forwards binary bytes and rejects an unrelated origin', { timeout: 15000 }, async () => {
  const tcp = net.createServer(socket => socket.on('data', data => socket.write(data)));
  tcp.listen(0, '127.0.0.1');
  await once(tcp, 'listening');
  const gamePort = tcp.address().port;
  const probe = net.createServer();
  probe.listen(0, '127.0.0.1');
  await once(probe, 'listening');
  const bridgePort = probe.address().port;
  probe.close();
  await once(probe, 'close');
  const child = spawn(process.execPath, ['server.mjs'], {
    cwd: import.meta.dirname,
    env: { ...process.env, NRO_BRIDGE_PORT: String(bridgePort), NRO_GAME_PORT: String(gamePort) },
    stdio: ['ignore', 'pipe', 'pipe']
  });
  try {
    await once(child.stdout, 'data');
    const ws = new WebSocket(`ws://127.0.0.1:${bridgePort}/game-socket`, {
      origin: 'https://nro2.online'
    });
    const ready = once(ws, 'message');
    await once(ws, 'open');
    assert.equal((await ready)[0].toString(), 'OK');
    ws.send(Buffer.from([0, 255, 27, 42]));
    assert.deepEqual((await once(ws, 'message'))[0], Buffer.from([0, 255, 27, 42]));
    ws.close();
    const denied = new WebSocket(`ws://127.0.0.1:${bridgePort}/game-socket`, {
      origin: 'https://unrelated.example'
    });
    const [error] = await once(denied, 'error');
    assert.match(error.message, /403/);
  } finally {
    child.kill();
    tcp.close();
  }
});
