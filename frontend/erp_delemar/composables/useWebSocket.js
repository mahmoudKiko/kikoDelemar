let socket = null;
let isConnected = false;

export function useWebSocket(onMessageCallback = null, section = '') {
  function connect() {
    if (isConnected) return;
    isConnected = true;

    // ✅ تمرير القسم في رابط WebSocket
    const wsUrl = `ws://192.168.100.150:8080?section=${encodeURIComponent(section)}`;
    socket = new WebSocket(wsUrl);

    socket.onopen = () => {
      console.log(`✅ WebSocket connected [Section: ${section}]`);
    };

    socket.onmessage = async (event) => {
      try {
        let data = event.data;
        if (data instanceof Blob) {
          data = await data.text(); // دعم الرسائل على شكل Blob
        }

        const parsed = JSON.parse(data);

        // ✅ أنواع الرسائل المسموح بها
        const allowedTypes = ["update", "add", "delete", "edit"];
        const eventName = allowedTypes.includes(parsed.type)
          ? "ws-update"
          : parsed.type === "notification"
          ? "notification-update"
          : null;

        // ✅ تنفيذ الكول باك إن وُجد
        if (typeof onMessageCallback === "function") {
          onMessageCallback(parsed);
        }

        // ✅ إطلاق حدث عام للاستماع في أي مكان
        if (eventName) {
          window.dispatchEvent(new CustomEvent(eventName, { detail: parsed }));
        } else {
          console.warn("⚠️ Unknown WebSocket type:", parsed.type);
        }
      } catch (error) {
        console.warn("⚠️ Failed to parse WebSocket message:", error);
      }
    };

    socket.onclose = (e) => {
      console.log("🔌 WebSocket closed", e.code, e.reason);
      isConnected = false;
      setTimeout(connect, 3000); // إعادة الاتصال بعد 3 ثوانٍ
    };

    socket.onerror = (e) => {
      console.error("❌ WebSocket error:", e);
    };
  }

  // ✅ لإرسال رسائل من العميل للسيرفر
  function send(message) {
    if (socket && socket.readyState === WebSocket.OPEN) {
      socket.send(JSON.stringify(message));
    } else {
      console.warn("📡 WebSocket not open. Message queued.");
      setTimeout(() => send(message), 2000); // إعادة المحاولة بعد ثانيتين
    }
  }

  connect(); // يبدأ الاتصال مباشرة

  return { connect, send };
}
