import http from 'node:http';
import net from 'node:net';
import { WebSocketServer } from 'ws';

const listenHost = process.env.NRO_BRIDGE_HOST || '127.0.0.1';
const listenPort = Number(process.env.NRO_BRIDGE_PORT || 18045);
const gameHost = process.env.NRO_GAME_HOST || '127.0.0.1';
const gamePort = Number(process.env.NRO_GAME_PORT || 14445);
const allowedOrigin = process.env.NRO_WEB_ORIGIN || 'https://nro2.online';
const maxConnections = Number(process.env.NRO_BRIDGE_MAX_CONNECTIONS || 100);
const maxPerIp = Number(process.env.NRO_BRIDGE_MAX_PER_IP || 5);

if (![listenPort, gamePort, maxConnections, maxPerIp].every(Number.isSafeInteger)) {
  throw new Error('Invalid bridge configuration');
}

const activeByIp = new Map();
let activeTotal = 0;
const server = http.createServer((_req, res) => {
  res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
  res.end('Not found');
});
const wss = new WebSocketServer({ noServer: true, maxPayload: 65536, perMessageDeflate: false });

server.on('upgrade', (req, socket, head) => {
  const ip = req.socket.remoteAddress || 'unknown';
  if (req.url !== '/game-socket' || req.headers.origin !== allowedOrigin ||
      activeTotal >= maxConnections || (activeByIp.get(ip) || 0) >= maxPerIp) {
    socket.write('HTTP/1.1 403 Forbidden\r\nConnection: close\r\n\r\n');
    socket.destroy();
    return;
  }
  wss.handleUpgrade(req, socket, head, (ws) => {
    activeTotal++;
    activeByIp.set(ip, (activeByIp.get(ip) || 0) + 1);
    const tcp = net.createConnection({ host: gameHost, port: gamePort });
    let closed = false;
    const finish = () => {
      if (closed) return;
      closed = true;
      activeTotal--;
      const next = (activeByIp.get(ip) || 1) - 1;
      if (next) activeByIp.set(ip, next); else activeByIp.delete(ip);
      tcp.destroy();
      if (ws.readyState === ws.OPEN || ws.readyState === ws.CONNECTING) ws.close();
    };
    tcp.setTimeout(120000, finish);
    tcp.on('connect', () => ws.send('OK'));
    tcp.on('data', data => {
      if (ws.readyState === ws.OPEN) ws.send(data, { binary: true });
    });
    tcp.on('close', finish);
    tcp.on('error', finish);
    ws.on('message', (data, isBinary) => {
      if (!isBinary || tcp.destroyed || !tcp.write(data)) {
        if (!isBinary || tcp.destroyed) finish();
      }
    });
    ws.on('close', finish);
    ws.on('error', finish);
  });
});

server.listen(listenPort, listenHost, () => {
  console.log(`NRO game bridge listening on ${listenHost}:${listenPort}`);
});
