// Prevent double loading
if (window.__GROQ_WIDGET_LOADED__) {
    console.warn("AI widget already loaded");
} else {
    window.__GROQ_WIDGET_LOADED__ = true;
}

/* -------- Inject Styles -------- */
const style = document.createElement("style");
style.textContent = `
.chat-launcher {
  position: fixed; right: 20px; bottom: 20px;
  width: 64px; height: 64px;
  border-radius: 50%; cursor: pointer;
  background: #00E098;
  color: white; display: grid; place-items:center;
  font-size: 30px; z-index: 99999;
}
.chat-widget {
  position: fixed; right: 20px; bottom: 90px;
  width: 360px; height: 520px;
  background: #fff; border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0,0,0,.25);
  overflow: hidden; display: none; flex-direction: column;
  z-index: 99999;
}
.chat-header {
  background: #00E098;
  padding:10px; font-size:16px;
  display:flex; justify-content:space-between; align-items:center;
  font-weight: 600;
}
.chat-messages {
  flex:1; padding:10px; overflow-y:auto;
  display:flex; flex-direction:column; gap:10px;
  background:#CCF9E7;
}
.message { padding:8px 12px; border-radius:10px; max-width:80%; }
.user { background: #017a54ff;; align-self:flex-end; color: white;}
.bot { background: #333333; align-self:flex-start; }
.chat-input { display:flex; border-top:1px solid #003026; }
.chat-input input {
  flex:1; padding:10px; border:none; outline:none;
  color: #003026;
}
.chat-input button {
  padding:10px 14px; background:#00E098;
  border:none; color:white; font-weight:bold; cursor:pointer;
}
`;
document.head.appendChild(style);

/* -------- Inject HTML -------- */
const widgetHTML = `
<div class="chat-launcher" id="groq-launcher">💬</div>
<div class="chat-widget" id="groq-widget">
  <div class="chat-header">
    Groq AI Chat
    <button id="groq-close" style="background:none;border:none;color:white;font-size:18px">✕</button>
  </div>
  <div id="groq-messages" class="chat-messages"></div>
  <div class="chat-input">
    <input type="text" id="groq-input" placeholder="Type your message...">
    <button id="groq-send">Send</button>
  </div>
</div>
`;

document.body.insertAdjacentHTML("beforeend", widgetHTML);

/* -------- UI Elements -------- */
const launcher = document.getElementById("groq-launcher");
const widget = document.getElementById("groq-widget");
const closeBtn = document.getElementById("groq-close");
const chatMessages = document.getElementById("groq-messages");
const userInput = document.getElementById("groq-input");
const sendBtn = document.getElementById("groq-send");

/* -------- API Settings -------- */
const GROQ_API_KEY = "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";
const MODEL_NAME = "moonshotai/kimi-k2-instruct-0905";

/* -------- Widget Toggle -------- */
launcher.onclick = () => widget.style.display = "flex";
closeBtn.onclick = () => widget.style.display = "none";

/* -------- Helpers -------- */
function appendMessage(text, type) {
    const div = document.createElement("div");
    div.className = `message ${type}`;
    div.textContent = text;
    chatMessages.appendChild(div);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

/* -------- Groq Request -------- */
async function callGroq(text) {
    let promt = "You are a Python expert. For every Python question, give direct, technically correct answer with no unnecessary " +
        "explanation. Focus on the exact solution, best practice, and minimal words what is " + text;
    const res = await fetch("https://api.groq.com/openai/v1/chat/completions", {
        method: "POST",

        headers: {
            "Authorization": `Bearer ${GROQ_API_KEY}`,
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            model: MODEL_NAME,
            messages: [
                { role: "user", content: promt }
            ],
            temperature: 0.6,
            max_tokens: 4096
        })
    });

    const data = await res.json();
    return data.choices?.[0]?.message?.content || "Error: No reply received.";
}

/* -------- Send Message -------- */
async function sendMessage() {
    const text = userInput.value.trim();
    if (!text) return;

    appendMessage(text, "user");
    userInput.value = "";
    appendMessage("...", "bot");

    const reply = await callGroq(text);

    chatMessages.lastChild.remove();
    appendMessage(reply, "bot");
}

sendBtn.onclick = sendMessage;
userInput.addEventListener("keypress", e => e.key === "Enter" && sendMessage());
