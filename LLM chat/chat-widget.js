// --- LLM Chat Widget (Compact + Fixed) ---
(function() {
    const API_KEY = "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";
    const API_URL = "https://openrouter.ai/api/v1/chat/completions";

    // --- Styles ---
    const style = document.createElement("style");
    style.textContent = `
    .chat-launcher {
      position: fixed; right: 20px; bottom: 20px;
      width: 60px; height: 60px; border-radius: 50%;
      background: linear-gradient(135deg,#2b5dff,#1f46c2);
      color: #fff; display: grid; place-items: center;
      box-shadow: 0 6px 18px rgba(30,40,80,0.35);
      cursor: pointer; z-index: 9999; font-size: 26px;
    }
    .chat-widget {
      position: fixed; right: 20px; bottom: 90px;
      width: 340px; height: 480px; background: #fff;
      border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.25);
      overflow: hidden; display: none; flex-direction: column; z-index: 9999;
    }
    .chat-header {
      background: #0078d7; color: #fff; padding: 10px;
      font-weight: bold; display:flex; justify-content:space-between;
      align-items:center;
    }
    .chat-header button {
      border:none; background:none; color:#fff; font-size:18px;
      cursor:pointer;
    }
    .chat-messages {
      flex:1; padding:10px; overflow-y:auto;
      display:flex; flex-direction:column; gap:8px;
      background:#fafafa;
    }
    .message { padding:8px 12px; border-radius:10px; max-width:80%; word-wrap:break-word; }
    .user { align-self:flex-end; background:#dcf8c6; }
    .bot { align-self:flex-start; background:#e6e6e6; }
    .chat-input { display:flex; border-top:1px solid #eee; }
    .chat-input input {
      flex:1; border:none; padding:10px; outline:none;
    }
    .chat-input button {
      background:#2b5dff; color:#fff; border:none;
      padding:10px 14px; cursor:pointer; font-weight:bold;
    }
    .chat-input button:hover { background:#1f46c2; }
  `;
    document.head.appendChild(style);

    // --- UI elements ---
    const launcher = document.createElement("div");
    launcher.className = "chat-launcher";
    launcher.innerHTML = "💬";
    document.body.appendChild(launcher);

    const widget = document.createElement("div");
    widget.className = "chat-widget";
    widget.innerHTML = `
    <div class="chat-header">
      LLM Chat
      <button id="closeChat">✕</button>
    </div>
    <div class="chat-messages" id="chatMessages"></div>
    <div class="chat-input">
      <input type="text" id="userInput" placeholder="Type a message..." />
      <button id="sendBtn">Send</button>
    </div>
  `;
    document.body.appendChild(widget);

    const chatMessages = widget.querySelector("#chatMessages");
    const userInput = widget.querySelector("#userInput");
    const sendBtn = widget.querySelector("#sendBtn");
    const closeBtn = widget.querySelector("#closeChat");

    // --- Widget toggle ---
    launcher.onclick = () => {
        widget.style.display = widget.style.display === "flex" ? "none" : "flex";
    };
    closeBtn.onclick = () => { widget.style.display = "none"; };

    // --- Helper: append chat messages ---
    function appendMessage(text, type) {
        const div = document.createElement("div");
        div.className = `message ${type}`;
        div.textContent = text;
        chatMessages.appendChild(div);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // --- Core: send message ---
    async function sendMessage() {
        const msg = userInput.value.trim();
        if (!msg) return;

        appendMessage(msg, "user");
        userInput.value = "";
        appendMessage("...", "bot");

        try {
            const res = await fetch(API_URL, {
                method: "POST",
                headers: {
                    "Authorization": `Bearer ${API_KEY}`,
                    "HTTP-Referer": window.location.origin,
                    "X-Title": "LLM Chat Widget",
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    model: "meta-llama/llama-3.2-3b-instruct:free",
                    messages: [{ role: "user", content: msg }]
                })
            });

            const data = await res.json();
            chatMessages.lastChild.remove();

            if (!res.ok) {
                appendMessage(`Error ${res.status}: ${data.error?.message || "Unknown error"}`, "bot");
                return;
            }

            const reply = data.choices?.[0]?.message?.content || "No reply.";
            appendMessage(reply, "bot");
        } catch (err) {
            chatMessages.lastChild.remove();
            appendMessage("Network error or CORS issue.", "bot");
        }
    }

    // --- Event listeners ---
    sendBtn.onclick = sendMessage;
    userInput.addEventListener("keypress", e => {
        if (e.key === "Enter") sendMessage();
    });
})();
