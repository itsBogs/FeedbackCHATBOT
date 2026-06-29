/**
 * Q'n Tea House AI Chatbot - AUTO-DISCOVERY VERSION
 * - Fixed: Error 404 (Now finds the correct model name automatically).
 * - Fixed: Text Color (Pitch Black).
 * - Fixed: High Emotional Intelligence.
 */

class QnTeaHouseChatbot {
    constructor() {
        this.isOpen = false;
        this.conversationHistory = [];
        this.activeModel = null; // Will be discovered automatically
        
        // API key must NOT be stored client-side. The client uses the server proxy.
        this.GEMINI_API_KEY = null;
        
        this.init();
    }

    init() {
        this.injectStyles();
        this.createChatbotUI();
        this.attachEventListeners();
        this.initializeKnowledgeBase();
        this.createDebugBanner(); // show visual confirmation the script loaded
        // Do NOT discover model on initial page load to avoid network errors
        // Discovery will run lazily when the user first opens the chat window.
    }

    // ============================================================
    // 1. AUTO-DISCOVERY (Fixes Error 404)
    // ============================================================
    async discoverModel() {
        // Client-side model discovery is disabled to avoid exposing API keys and
        // running into CORS restrictions. The server proxy controls which model
        // to use. Use a reasonable client-side default.
        if (!this.activeModel) this.activeModel = 'gemini-1.5';
    }

    async callGeminiAI(userMessage) {
        // Use server-side proxy to keep API key secret and avoid CORS/blocked client calls.
        try {
            const resp = await fetch('/api/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: userMessage })
            });
            const contentType = resp.headers.get('content-type') || '';
            let data = null;
            if (contentType.includes('application/json')) {
                data = await resp.json();
            } else {
                const text = await resp.text();
                data = { text: text };
            }

            if (!resp.ok) {
                console.warn('Server proxy returned', resp.status, data);
                // If the server returned a JSON error message, show it to help debugging (but keep friendly)
                if (data && data.error) return `AI proxy error: ${data.error}`;
                return "Welcome to our website , please ask for help about our website😀.";
            }

            if (data && data.text) return data.text;
            if (data && data.error) return `AI proxy error: ${data.error}`;
            return "Welcome to our website , please ask for help about our website😀.";
        } catch (err) {
            console.error('Proxy network error:', err);
            return "Connection Failed. Please check your internet.";
        }
    }

    // ============================================================
    // 2. CORE LOGIC
    // ============================================================
    async sendMessage() {
        const input = document.getElementById('chatbotInput');
        const message = input.value.trim();
        if (!message) return;

        this.addUserMessage(message);
        input.value = '';
        this.showTypingIndicator();

        // 1. Check Local Rules
        const ruleResponse = this.generateResponse(message);
        
        // 2. Decide: Rule or AI?
        if (ruleResponse && ruleResponse.score >= 0.95) { 
            await this.delay(400); 
            this.hideTypingIndicator();
            this.addBotMessage(ruleResponse.message, ruleResponse.quickReplies);
        } else {
            // 3. AI Fallback
            const aiResponse = await this.callGeminiAI(message);
            this.hideTypingIndicator();
            this.addBotMessage(aiResponse); 
        }

        this.conversationHistory.push({ user: message, timestamp: new Date() });
    }

    // ============================================================
    // 3. STYLES (Enforced Black Text)
    // ============================================================
    injectStyles() {
        const style = document.createElement('style');
        style.textContent = `
            .chatbot-container { position: fixed; bottom: 20px; right: 20px; z-index: 100000; font-family: 'Inter', system-ui, sans-serif; }
            
            /* Toggle Button */
            .chatbot-toggle-btn { position: relative; width: 65px; height: 65px; border-radius: 50%; background: #007bff; border: none; cursor: pointer; box-shadow: 0 4px 15px rgba(0,123,255,0.4); display: flex; align-items: center; justify-content: center; transition: transform 0.2s; }
            .chatbot-toggle-btn:hover { transform: scale(1.1); }
            .chatbot-toggle-btn svg { width: 32px; height: 32px; fill: white; }
            
            /* Window */
            .chatbot-window { 
                position: fixed; bottom: 100px; right: 20px; 
                width: 460px; height: 680px; 
                background: white; border-radius: 20px; 
                box-shadow: 0 5px 40px rgba(0,0,0,0.15); 
                display: none; flex-direction: column; overflow: hidden; 
                animation: slideUp 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
                border: 1px solid #ddd;
            }
            .chatbot-window.open { display: flex; }
            
            @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
            
            /* Header */
            .chatbot-header { background: #007bff; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
            .chatbot-title { font-weight: 700; font-size: 18px; }
            .chatbot-close { background: none; border: none; color: white; font-size: 28px; cursor: pointer; line-height: 1; }

            .chatbot-header-info { display:flex; align-items:center; gap:10px; }
            .chatbot-header-avatar { width:36px; height:36px; border-radius:50%; background:white; display:flex; align-items:center; justify-content:center; overflow:hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
            .chatbot-header-avatar img { width:100%; height:100%; object-fit:contain; }
            
            /* Messages Area */
            .chatbot-messages { flex: 1; overflow-y: auto; padding: 24px; background: #f4f7f6; display: flex; flex-direction: column; gap: 18px; }
            
            /* Bubbles */
            .chatbot-message { display: flex; gap: 12px; max-width: 92%; }
            .chatbot-message.user { flex-direction: row-reverse; margin-left: auto; }
            
            .chatbot-message-content { 
                padding: 16px 20px; border-radius: 18px; font-size: 15px; line-height: 1.6; word-wrap: break-word; 
            }
            
            /* AI Bubble - FORCE BLACK TEXT */
            .chatbot-message.bot .chatbot-message-content { 
                background: #ffffff; 
                color: #000000 !important; /* PURE BLACK */
                border: 1px solid #e6eefb; 
                border-bottom-left-radius: 6px; 
                box-shadow: 0 6px 16px rgba(0, 123, 255, 0.10);
                position: relative;
            }
            .chatbot-message.bot .chatbot-message-content:after {
                content: '';
                position: absolute;
                left: -6px;
                bottom: 8px;
                width: 12px;
                height: 12px;
                background: #ffffff;
                border-left: 1px solid #e6eefb;
                border-bottom: 1px solid #e6eefb;
                border-bottom-left-radius: 3px;
                transform: rotate(45deg);
            }
            .chatbot-message.bot .chatbot-message-content * { color: #000000 !important; }
            
            /* User Bubble */
            .chatbot-message.user .chatbot-message-content { 
                background: #007bff; color: white !important; 
                border-bottom-right-radius: 6px; 
                box-shadow: 0 6px 16px rgba(0,123,255,0.25);
            }
            
            /* Input Area */
            .chatbot-input-area { padding: 20px; border-top: 1px solid #eee; display: flex; gap: 10px; background: white; }
            
            .chatbot-input { 
                flex: 1; padding: 12px 15px; 
                border: 2px solid #e0e0e0; border-radius: 25px; 
                outline: none; font-size: 16px; 
                color: #000000 !important; /* PURE BLACK INPUT */
                background-color: #fff;
            }
            .chatbot-input:focus { border-color: #007bff; }
            .chatbot-input::placeholder { color: #888; }
            
            .chatbot-send-btn { background: #007bff; color: white; border: none; width: 48px; height: 48px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; }
            
            /* Quick Replies */
            .chatbot-quick-replies { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
            .chatbot-quick-reply { background: #ffffff; border: 1px solid #007bff; color: #007bff; padding: 10px 16px; border-radius: 22px; font-size: 13px; cursor: pointer; transition: 0.2s; font-weight: 600; box-shadow: 0 2px 6px rgba(0,123,255,0.15); }
            .chatbot-quick-reply:hover { background: #007bff; color: white; box-shadow: 0 4px 10px rgba(0,123,255,0.25); }
            
            @media (max-width: 480px) { .chatbot-window { width: calc(100vw - 40px); height: calc(100vh - 120px); } }
            /* Badge on toggle button */
            .chatbot-toggle-badge { position: absolute; top: -6px; right: -6px; background: #ff4757; color: #fff; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }

            /* Debug banner */
            .chatbot-debug-banner { position: fixed; left: 12px; top: 12px; background: rgba(0,0,0,0.7); color: #fff; padding: 6px 10px; border-radius: 6px; font-size: 12px; z-index: 100001; box-shadow: 0 4px 16px rgba(0,0,0,0.3); }
        `;
        document.head.appendChild(style);
    }

    createChatbotUI() {
        const container = document.createElement('div');
        container.className = 'chatbot-container';
        // Using emoji for avatar
        container.innerHTML = `
            <button class="chatbot-toggle-btn" id="chatbotToggle">
                <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/></svg>
                <span class="chatbot-toggle-badge" id="chatbotBadge">!</span>
            </button>
            <div class="chatbot-window" id="chatbotWindow">
                <div class="chatbot-header">
                    <div class="chatbot-header-info">
                        <div class="chatbot-header-avatar"><img src="mainlogo.png" alt="Q'n Tea House"></div>
                        <div class="chatbot-title">Q'n Tea Assistant</div>
                    </div>
                    <button class="chatbot-close" id="chatbotClose">×</button>
                </div>
                <div class="chatbot-messages" id="chatbotMessages"></div>
                <div class="chatbot-input-area">
                    <input type="text" class="chatbot-input" id="chatbotInput" placeholder="Ask anything...">
                    <button class="chatbot-send-btn" id="chatbotSend"><svg viewBox="0 0 24 24" width="24" height="24" fill="white"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg></button>
                </div>
            </div>
        `;
        document.body.appendChild(container);
    }

    attachEventListeners() {
        try {
            const toggle = document.getElementById('chatbotToggle');
            const close = document.getElementById('chatbotClose');
            const send = document.getElementById('chatbotSend');
            const input = document.getElementById('chatbotInput');
            const messages = document.getElementById('chatbotMessages');

            if (toggle) toggle.addEventListener('click', () => this.toggleChat());
            if (close) close.addEventListener('click', () => this.toggleChat());
            if (send) send.addEventListener('click', () => this.sendMessage());
            if (input) input.addEventListener('keypress', (e) => { if (e.key === 'Enter') this.sendMessage(); });

            if (messages) {
                messages.addEventListener('click', (e) => {
                    if (e.target.classList.contains('chatbot-quick-reply')) {
                        const reply = e.target.innerText;
                        if (input) input.value = reply;
                        this.sendMessage();
                    }
                });
            }
        } catch (err) {
            console.error('Failed to attach chatbot event listeners', err);
        }
    }

    toggleChat() {
        this.isOpen = !this.isOpen;
        const win = document.getElementById('chatbotWindow');
        win.classList.toggle('open', this.isOpen);
        // On first open, start model discovery in background (lazy) so network failures won't prevent UI
        if (this.isOpen && !this.modelDiscovered) {
            this.modelDiscovered = true;
            // attempt discovery but don't block the UI
            this.discoverModel().catch(e => console.warn('Model discovery error (non-blocking):', e));
        }

        if (this.isOpen && this.conversationHistory.length === 0) {
            // clear badge when user opens the chat
            const badge = document.getElementById('chatbotBadge');
            if (badge) badge.style.display = 'none';
            // Removed 'Tell me a joke' quick reply to reduce unnecessary AI calls when proxy is misconfigured
            this.addBotMessage("👋 Hello! I'm the Q'n Tea House AI. Ask me about login, feedback, or any random question!", ['Login Help', 'Feedback Code?']);
        }
    }

    createDebugBanner() {
        try {
            const banner = document.createElement('div');
            banner.className = 'chatbot-debug-banner';
            banner.id = 'chatbotDebugBanner';
            banner.innerText = 'Chatbot script loaded';
            document.body.appendChild(banner);
            // auto-hide after 6 seconds
            setTimeout(() => { banner.style.transition = 'opacity 0.5s'; banner.style.opacity = '0'; setTimeout(()=>banner.remove(),500); }, 6000);
        } catch (e) {
            console.warn('Could not create debug banner', e);
        }
    }

    initializeKnowledgeBase() {
        this.knowledgeBase = {
            'login|sign in': { response: "To login, enter your **Full Name** and **Phone Number**. The phone number acts as your password!", replies: ['Register instead', 'Forgot Password'] },
            'register|signup|create account': { response: "Go to the homepage and click **Create Account**. You'll need your Name, Age, Gender, and an 11-digit Phone Number (09...).", replies: ['Login Info'] },
            'code|feedback code': { response: "You need a code to leave feedback. Try using: **qnteahouse** or **qnteafeedback**.", replies: ['Leave Feedback'] },
            'admin': { response: "The Admin page is restricted to staff only. Do you need to contact a manager?", replies: ['Contact Info'] },
            'best seller|best selling|today': { response: "Our best seller today is the Q'n Tea House Signature Blend!", replies: [] },
            'drinks|menu|available drinks': { response: "We have a wide range of drinks: teas, coffees, smoothies, and specialty beverages. Check our menu for the full list.", replies: ['View Menu'] },
            'food|snacks|eat': { response: "Enjoy our selection of snacks including pastries, sandwiches, and light meals.", replies: [] },
            'hours|opening|open': { response: "We're open from 8 AM to 8 PM every day.", replies: [] },
            'location|address|where': { response: "Visit us at our location in [City/Area].", replies: [] },
            'contact|phone|call': { response: "Reach us at [Phone Number] or through our website.", replies: [] },
            'feedback|leave review|review': { response: "To leave feedback, go to the feedback page and use a valid code like 'qnteahouse'.", replies: ['Feedback Page'] },
            'safe|security|ratings|cybersecurity': { response: "Yes, your ratings and feedback are safe. We have implemented cybersecurity measures to protect your data.", replies: [] }
        };
    }

    generateResponse(msg) {
        const lower = msg.toLowerCase();
        let bestMatch = { score: 0, message: null, quickReplies: [] };
        for (const [keys, data] of Object.entries(this.knowledgeBase)) {
            const keyArr = keys.split('|');
            for (const key of keyArr) {
                if (lower.includes(key)) return { score: 1.0, message: data.response, quickReplies: data.replies };
            }
        }
        return null;
    }

    addUserMessage(text) {
        this.appendMsg(text, 'user');
    }

    addBotMessage(text, replies = []) {
        this.appendMsg(text, 'bot', replies);
    }

    appendMsg(text, type, replies = []) {
        const div = document.createElement('div');
        div.className = `chatbot-message ${type}`;
        
        const formattedText = text.replace(/\*\*(.*?)\*\*/g, '<b>$1</b>').replace(/\n/g, '<br>');

        div.innerHTML = `
            <div class="chatbot-message-content">
                ${formattedText}
                ${replies.length > 0 ? `<div class="chatbot-quick-replies">${replies.map(r => `<button class="chatbot-quick-reply">${r}</button>`).join('')}</div>` : ''}
            </div>
        `;
        document.getElementById('chatbotMessages').appendChild(div);
        this.scrollToBottom();
    }

    showTypingIndicator() {
        const div = document.createElement('div');
        div.id = 'chatbotTyping';
        div.className = 'chatbot-message bot';
        div.innerHTML = `<div class="chatbot-message-content" style="color:#000;">Thinking...</div>`;
        document.getElementById('chatbotMessages').appendChild(div);
        this.scrollToBottom();
    }

    hideTypingIndicator() {
        const el = document.getElementById('chatbotTyping');
        if (el) el.remove();
    }

    scrollToBottom() {
        const container = document.getElementById('chatbotMessages');
        container.scrollTop = container.scrollHeight;
    }

    delay(ms) { return new Promise(res => setTimeout(res, ms)); }
}

// --- Compatibility shim ---
// Initialize a single chatbot instance and expose a simple async API used by other pages
if (!window.qnTeaChatbot) {
    try {
        window.qnTeaChatbot = new QnTeaHouseChatbot();

        // Provide a Promise-based send function expected by `index.php` UI
        // Returns a structured object: { text: string, quickReplies: string[] }
        window.chatbotSendMessage = async function(message) {
            try {
                const rule = window.qnTeaChatbot.generateResponse(message);
                if (rule && rule.score >= 0.95) return { text: rule.message, quickReplies: rule.quickReplies || [] };
                // Otherwise call the AI
                const ai = await window.qnTeaChatbot.callGeminiAI(message);
                return { text: ai || 'Welcome to our website , please ask for help about our website😀.', quickReplies: [] };
            } catch (e) {
                console.error('chatbotSendMessage error', e);
                return { text: 'Chat service unavailable.', quickReplies: [] };
            }
        };
    } catch (e) {
        console.warn('Could not initialize QnTeaHouseChatbot:', e);
    }
} else {
    // if an instance already exists, ensure the send API is available
    if (!window.chatbotSendMessage) {
        window.chatbotSendMessage = async function(message) {
            try {
                const rule = window.qnTeaChatbot.generateResponse(message);
                if (rule && rule.score >= 0.95) return { text: rule.message, quickReplies: rule.quickReplies || [] };
                const ai = await window.qnTeaChatbot.callGeminiAI(message);
                return { text: ai || 'Welcome to our website , please ask for help about our website😀.', quickReplies: [] };
            } catch (e) {
                console.error('chatbotSendMessage error', e);
                return { text: 'Chat service unavailable.', quickReplies: [] };
            }
        };
    }
}