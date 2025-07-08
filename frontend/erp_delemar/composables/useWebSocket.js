let socket = null;
let isConnected = false;

export function useWebSocket() {
  function connect() {
    if (isConnected) return;
    isConnected = true;

    socket = new WebSocket("ws://172.16.7.33:8080"); // استخدم IP السيرفر هنا
/*     socket = new WebSocket("ws://192.168.100.150:8080"); // استخدم IP السيرفر هنا
 */
    socket.onopen = () => {
      console.log("✅ WebSocket connected", socket.readyState);
    };

    socket.onmessage = async (message) => {
      try {
        let data = message.data;
        if (data instanceof Blob) data = await data.text();
        const parsed = JSON.parse(data);

        const eventName =
          parsed.type === "notification" ? "notification-update" : "ws-update";

        window.dispatchEvent(new CustomEvent(eventName, { detail: parsed }));
      } catch (error) {
        console.warn("⚠️ Failed to parse message:", error);
      }
    };

    socket.onclose = (e) => {
      console.log("🔌 WebSocket closed", e.code, e.reason);
      isConnected = false;
      setTimeout(connect, 3000);
    };

    socket.onerror = (e) => {
      console.error("❌ WebSocket error:", e);
    };
  }

  function send(message) {
    if (socket && socket.readyState === WebSocket.OPEN) {
      socket.send(JSON.stringify(message));
    } else {
      console.warn("📡 WebSocket not open. Message not sent.");
    }
  }

  connect();

  return { connect, send };
}
