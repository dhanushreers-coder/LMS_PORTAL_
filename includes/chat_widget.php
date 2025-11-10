<?php
// adjust this if your project sits in a different subfolder
// make sure this matches the actual location of gemini_chat.php
$API_URL = '/lmsportal/api/gemini_chat.php';
?>
<div id="chatbot-container">
  <div id="chatbot-toggle" title="Open chat">💬</div>

  <div id="chatbot-box" role="dialog" aria-hidden="true">
    <div id="chat-header">
      <span>LMS Assistant</span>
      <button id="close-btn" aria-label="Close chat">✖</button>
    </div>

    <div id="chat-body" aria-live="polite"></div>

    <div id="chat-input-area">
      <input id="chat-input" type="text" placeholder="Ask something..." autocomplete="off" />
      <button id="send-btn">Send</button>
    </div>
  </div>
</div>

<style>
#chatbot-container { position: fixed; bottom: 20px; right: 20px; font-family: Arial, sans-serif; z-index: 9999;}
#chatbot-toggle { width: 50px; height: 50px; background: #2563eb; color: #fff; border-radius: 50%; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:22px; box-shadow:0 6px 18px rgba(0,0,0,.12) }
#chatbot-box { width:320px; height:420px; display:none; flex-direction:column; border-radius:8px; box-shadow:0 12px 40px rgba(0,0,0,.18); overflow:hidden; background:#fff; }
#chat-header { display:flex; justify-content:space-between; align-items:center; padding:10px 12px; background:#2563eb; color:#fff; font-weight:600; }
#chat-body { flex:1; padding:10px; overflow:auto; background:#fff; display:flex; flex-direction:column; gap:8px; }
#chat-input-area { display:flex; border-top:1px solid #eee; }
#chat-input { flex:1; padding:10px; border:none; outline:none; }
#send-btn { padding:0 14px; background:#2563eb; color:#fff; border:none; cursor:pointer; }
.msg-row { display:flex; align-items:flex-end; gap:8px; }
.msg { display:inline-block; padding:8px 10px; border-radius:10px; max-width:78%; }
.user-row { justify-content:flex-end; }
.bot-row { justify-content:flex-start; }
.user { background:#dbeafe; border-bottom-right-radius:4px; }
.bot { background:#f1f5f9; border-bottom-left-radius:4px; }
.small-muted { font-size:11px; color:#666; margin-top:6px; text-align:center; }
</style>

<script>
(function(){
  const API_URL = "<?php echo addslashes($API_URL); ?>";
  const toggle = document.getElementById("chatbot-toggle");
  const box = document.getElementById("chatbot-box");
  const closeBtn = document.getElementById("close-btn");
  const input = document.getElementById("chat-input");
  const sendBtn = document.getElementById("send-btn");
  const body = document.getElementById("chat-body");

  // toggle UI
  toggle.onclick = () => {
    const shown = box.style.display === "flex";
    box.style.display = shown ? "none" : "flex";
    box.setAttribute('aria-hidden', String(shown));
    if (!shown) input.focus();
  };
  closeBtn.onclick = () => { box.style.display = "none"; box.setAttribute('aria-hidden','true'); };

  function appendMessage(text, cls, isBot){
    const row = document.createElement('div');
    row.className = 'msg-row ' + (isBot ? 'bot-row' : 'user-row');
    const d = document.createElement('div');
    d.className = 'msg ' + cls;
    d.textContent = text;
    row.appendChild(d);
    body.appendChild(row);
    body.scrollTop = body.scrollHeight;
    return d;
  }

  function removeThinking() {
    const nodes = body.querySelectorAll('.msg.bot');
    for (let i = nodes.length - 1; i >= 0; i--) {
      if (nodes[i].textContent.trim() === 'Thinking...') {
        nodes[i].closest('.msg-row').remove();
        return;
      }
    }
  }

  let sending = false;
  async function sendMessage() {
    if (sending) return;
    const text = input.value.trim();
    if (!text) return;

    const userRow = document.createElement('div');
    userRow.className = 'msg-row user-row';
    const userMsg = document.createElement('div');
    userMsg.className = 'msg user';
    userMsg.textContent = text;
    userRow.appendChild(userMsg);
    body.appendChild(userRow);

    input.value = '';

    const thinkingRow = document.createElement('div');
    thinkingRow.className = 'msg-row bot-row';
    const thinkingMsg = document.createElement('div');
    thinkingMsg.className = 'msg bot';
    thinkingMsg.textContent = 'Thinking...';
    thinkingRow.appendChild(thinkingMsg);
    body.appendChild(thinkingRow);

    body.scrollTop = body.scrollHeight;

    sending = true;
    sendBtn.disabled = true;

    try {
      const res = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ message: text })
      });

      console.log('[chat] request sent to', API_URL, 'status:', res.status);

      removeThinking();

      if (!res.ok) {
        let textErr = `Server error (${res.status})`;
        try {
          const j = await res.json();
          textErr = j.error ?? JSON.stringify(j);
        } catch (e) { }
        appendMessage(textErr, 'bot', true);
        console.error('[chat] server returned error', res.status);
      } else {
        const j = await res.json();
        const reply = j.reply ?? (j.error ? `Error: ${j.error}` : 'No reply');
        appendMessage(reply, 'bot', true);
      }
    } catch (err) {
      removeThinking();
      appendMessage('Network error — check console', 'bot', true);
      console.error('[chat] fetch failed', err);
    } finally {
      sending = false;
      setTimeout(()=> sendBtn.disabled = false, 600);
    }
  }

  sendBtn.onclick = sendMessage;
  input.addEventListener("keydown", e => { if (e.key === "Enter") sendMessage(); });
})();
</script>
