// ws-server.js
const WebSocket = require('ws');
const wss = new WebSocket.Server({ port: 8080 });

console.log('✅ WebSocket Server running on ws://localhost:8080');

// عند اتصال عميل جديد
wss.on('connection', function connection(ws) {
  console.log("🔌 Client connected");

  // عند استقبال رسالة من عميل
  ws.on('message', function incoming(message) {
    try {
      let data = message;

      // 🧠 إن كانت Buffer (مثل Blob)، حوّلها
      if (Buffer.isBuffer(message)) {
        data = message.toString();
      }

      const parsed = JSON.parse(data);

      console.log("📩 Received:", parsed);

      // 🔁 إرسال الرسالة إلى باقي العملاء
      wss.clients.forEach(function each(client) {
        if (client.readyState === WebSocket.OPEN) {
          // ⚠️ يمكن تخصيص الإرسال للكل أو استثناء المرسل
          client.send(JSON.stringify(parsed));
        }
      });
    } catch (err) {
      console.error("❌ Failed to parse message:", err.message);
    }
  });

  // عند قطع الاتصال
  ws.on('close', () => {
    console.log("❎ Client disconnected");
  });
});
