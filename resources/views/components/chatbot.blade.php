<div id="chatbot-container">
    <button id="chatbot-toggle" aria-label="Open Chatbot">
        <i class="bi bi-chat-dots-fill"></i>
    </button>

    <div id="chatbot-window">
        <div class="chatbot-header">
            <div>
                <strong>AssuredRent Assistant</strong><br>
                <small><span class="online-indicator"></span> Online</small>
            </div>
            <button id="chatbot-close" aria-label="Close Chatbot">&times;</button>
        </div>

        <div id="chatbot-messages">
            <div class="bot-message">
                Hi! Welcome to AssuredRent <i class="bi bi-emoji-smile"></i>
                <br><br>
                I can help you with rental applications, tenant verification, landlord registration, required documents, pricing, and account support.
                <br><br>
                How can I help you today?
            </div>

            <div class="quick-buttons">
                <button class="quick-btn" data-question="I am a landlord"><i class="bi bi-house-door"></i> I'm a Landlord</button>
                <button class="quick-btn" data-question="I am a tenant"><i class="bi bi-person"></i> I'm a Tenant</button>
                <button class="quick-btn" data-question="How can I verify a tenant?"><i class="bi bi-search"></i> Tenant Verification</button>
                <button class="quick-btn" data-question="How much does AssuredRent cost?"><i class="bi bi-credit-card"></i> Pricing</button>
            </div>
        </div>

        <div class="chatbot-input">
            <input type="text" id="chatbot-input-field" placeholder="Type your question..." autocomplete="off">
            <button id="chatbot-send-btn" aria-label="Send Message">
                <i class="bi bi-send-fill"></i>
            </button>
        </div>
    </div>
</div>

<style>
    /* Chatbot Styles */
    #chatbot-window {
        position: fixed;
        right: 25px;
        bottom: 90px;
        width: 380px;
        height: 550px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 9999;
        font-family: 'Inter', sans-serif;
        border: 1px solid rgba(0,0,0,0.1);
    }
    #chatbot-window.active {
        display: flex;
        animation: slideUp 0.3s ease-out;
    }
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    #chatbot-toggle {
        position: fixed;
        right: 25px;
        bottom: 25px;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background-color: var(--primary-color, #0d3b66);
        color: white;
        border: none;
        cursor: pointer;
        font-size: 24px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        transition: transform 0.3s, background-color 0.3s;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #chatbot-toggle:hover {
        transform: scale(1.1);
        background-color: var(--accent-color, #10b981);
    }

    .chatbot-header {
        background-color: var(--primary-color, #0d3b66);
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .chatbot-header strong { font-size: 1.1rem; }
    .chatbot-header small { color: rgba(255,255,255,0.8); display: flex; align-items: center; gap: 5px; }
    .online-indicator {
        display: inline-block; width: 8px; height: 8px; background-color: #10b981; border-radius: 50%;
    }
    #chatbot-close {
        background: none; border: none; color: white; font-size: 28px; cursor: pointer; line-height: 1;
    }

    #chatbot-messages {
        flex: 1;
        padding: 15px;
        overflow-y: auto;
        background-color: #f8f9fa;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .bot-message, .user-message {
        padding: 12px 16px;
        border-radius: 12px;
        max-width: 85%;
        font-size: 0.95rem;
        line-height: 1.4;
        word-wrap: break-word;
    }
    .bot-message {
        background: #fff;
        color: #333;
        border: 1px solid #e9ecef;
        align-self: flex-start;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.02);
    }
    .user-message {
        background: var(--primary-color, #0d3b66);
        color: white;
        align-self: flex-end;
        border-bottom-right-radius: 4px;
        box-shadow: 0 2px 5px rgba(13,59,102,0.2);
    }

    .quick-buttons { display: flex; flex-direction: column; gap: 8px; margin-top: 5px; }
    .quick-btn {
        background: #fff; border: 1px solid var(--accent-color, #10b981); color: var(--accent-color, #10b981);
        padding: 8px 12px; border-radius: 20px; cursor: pointer; font-size: 0.9rem; transition: all 0.2s;
        text-align: left; width: fit-content; max-width: 100%;
    }
    .quick-btn:hover { background: var(--accent-color, #10b981); color: white; }
    .quick-btn i { margin-right: 6px; }
    .bot-message > i.bi { margin-left: 4px; }

    .chatbot-input {
        display: flex;
        padding: 15px;
        background: #fff;
        border-top: 1px solid #eee;
    }
    #chatbot-input-field {
        flex: 1;
        border: 1px solid #ddd;
        border-radius: 20px;
        padding: 10px 15px;
        outline: none;
        transition: border-color 0.2s;
    }
    #chatbot-input-field:focus { border-color: var(--primary-color, #0d3b66); }
    #chatbot-send-btn {
        margin-left: 10px;
        background: var(--primary-color, #0d3b66);
        color: white;
        border: none;
        border-radius: 50%;
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.2s;
    }
    #chatbot-send-btn:hover { transform: scale(1.05); }

    .typing-indicator { font-style: italic; color: #888; font-size: 0.85rem; padding-left: 5px; }

    @media (max-width: 600px) {
        #chatbot-window {
            right: 10px; bottom: 80px; width: calc(100% - 20px); height: 70vh;
        }
        #chatbot-toggle { right: 15px; bottom: 15px; width: 50px; height: 50px; font-size: 20px; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('chatbot-toggle');
    const closeBtn = document.getElementById('chatbot-close');
    const windowEl = document.getElementById('chatbot-window');
    const messagesEl = document.getElementById('chatbot-messages');
    const inputEl = document.getElementById('chatbot-input-field');
    const sendBtn = document.getElementById('chatbot-send-btn');

    toggleBtn.addEventListener('click', () => windowEl.classList.toggle('active'));
    closeBtn.addEventListener('click', () => windowEl.classList.remove('active'));

    function scrollChat() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function addUserMessage(text) {
        const div = document.createElement('div');
        div.className = 'user-message';
        div.innerText = text;
        messagesEl.appendChild(div);
        scrollChat();
    }

    function addBotMessage(text, isHtml = false) {
        const div = document.createElement('div');
        div.className = 'bot-message';
        if (isHtml) {
            div.innerHTML = text;
        } else {
            div.innerText = text;
        }
        messagesEl.appendChild(div);
        bindQuickButtons(div);
        scrollChat();
    }

    function showTyping() {
        const div = document.createElement('div');
        div.className = 'typing-indicator';
        div.id = 'chatbot-typing';
        div.innerText = 'typing...';
        messagesEl.appendChild(div);
        scrollChat();
    }

    function removeTyping() {
        const el = document.getElementById('chatbot-typing');
        if (el) el.remove();
    }

    async function sendMessage(text = null) {
        const message = text || inputEl.value.trim();
        if (!message) return;

        addUserMessage(message);
        inputEl.value = '';
        showTyping();

        try {
            const response = await fetch("{{ url('api/chatbot/message') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ message: message })
            });

            const data = await response.json();
            removeTyping();
            
            // The answer might contain HTML (like quick buttons)
            addBotMessage(data.answer, true);

        } catch (error) {
            removeTyping();
            addBotMessage('Sorry, something went wrong. Please try again or contact support.');
        }
    }

    sendBtn.addEventListener('click', () => sendMessage());
    inputEl.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });

    function bindQuickButtons(container) {
        const btns = container.querySelectorAll('.quick-btn');
        btns.forEach(btn => {
            // Remove previous listeners by cloning (if needed) to prevent double firing, but querySelectorAll on new elements is fine.
            btn.addEventListener('click', function() {
                const question = this.getAttribute('data-question');
                sendMessage(question);
            });
        });
    }

    // Bind initial quick buttons
    bindQuickButtons(document);
});
</script>
