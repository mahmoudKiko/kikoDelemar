const WebSocket = require('ws');
const express = require('express');
const bodyParser = require('body-parser');

const app = express();
app.use(bodyParser.json());

// ✅ WebSocket Server
const wss = new WebSocket.Server({ port: 8080 });
console.log('✅ WebSocket Server running on ws://localhost:8080');

wss.on('connection', function connection(ws) {
  console.log("🔌 Client connected");

  ws.on('message', function incoming(message) {
    try {
      let data = message;
      if (Buffer.isBuffer(message)) {
        data = message.toString();
      }
      const parsed = JSON.parse(data);

      // ✅ ضمان وجود الحقول
      if (parsed.type && parsed.record) {
        if (!parsed.origin_section && parsed.record.origin_section) {
          parsed.origin_section = parsed.record.origin_section;
        }
        if (!parsed.target_section && parsed.record.target_section) {
          parsed.target_section = parsed.record.target_section;
        }
      }

      console.log("📩 Received from client:", parsed);

      // ✅ بث الرسالة لكل العملاء
      broadcast(parsed);
    } catch (err) {
      console.error("❌ Failed to parse message:", err.message);
    }
  });

  ws.on('close', () => {
    console.log("❎ Client disconnected");
  });
});

// ✅ API Endpoint للبث من PHP
app.post('/broadcast', (req, res) => {
  const parsed = req.body;

  // ✅ ضمان الحقول لو جاي من PHP
  if (parsed.type && parsed.record) {
    if (!parsed.origin_section && parsed.record.origin_section) {
      parsed.origin_section = parsed.record.origin_section;
    }
    if (!parsed.target_section && parsed.record.target_section) {
      parsed.target_section = parsed.record.target_section;
    }
  }

  console.log("📢 Broadcast from PHP:", parsed);

  broadcast(parsed);

  res.json({ status: 'ok' });
});

function broadcast(data) {
  const message = JSON.stringify(data);
  wss.clients.forEach((client) => {
    if (client.readyState === WebSocket.OPEN) {
      client.send(message);
    }
  });
}

app.listen(3000, () => {
  console.log('✅ HTTP API running on http://localhost:3000');
});
