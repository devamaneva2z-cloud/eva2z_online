@extends('parking-tag.layout')

@section('title', 'Chat with Vehicle Owner')

@section('content')

    @php
        $chatId = isset($notification) ? $notification->id : (isset($chat) ? $chat->id : null);
        $ownerId = isset($notification) ? $notification->owner_id : (isset($chat) ? $chat->owner_id : $owner->id);
    @endphp

    <!-- Link to Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <div class="chat-wrapper">
        <div class="chat-container">
            <!-- Chat Header (WhatsApp style) -->
            <div class="chat-header">
                <div class="header-left">
                    <div class="owner-avatar">
                        <img src="https://res.cloudinary.com/db7olb8p0/image/upload/v1775813082/image_azeytz.png"
                            alt="Owner">
                        <span class="active-indicator"></span>
                    </div>
                    <div class="owner-info">
                        <div class="owner-name">Vehicle Owner <span class="v-tag">({{ $vehicleNumber }})</span></div>
                        <div class="owner-status">Active now</div>
                    </div>
                </div>
                <div class="header-right" style="display:flex;align-items:center;gap:6px;">              
                    <button class="action-btn call-btn" onclick="showComingSoon()" title="Call Owner">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path
                                d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z">
                            </path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Message Area -->
            <div class="chat-messages" id="chatMessages">
                <div class="privacy-notice">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    Messages are encrypted. Your phone number is hidden.
                </div>

                <div class="date-divider"><span>Today</span></div>

                @if(isset($notification))
                    <!-- The original visitor message (notification reason) -->
                    <div class="message-row sent">
                        <div class="message-bubble">
                            <span class="bubble-tail"></span>
                            <div class="message-text">{{ $notification->reason }}</div>
                            <div class="message-meta">
                                <span class="time">{{ $notification->created_at->format('H:i') }}</span>
                                <span class="status-icon">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Owner Replies -->
                    @if(isset($replies))
                        @foreach($replies as $reply)
                            <div class="message-row received" data-reply-id="{{ $reply->id }}">
                                <div class="message-bubble">
                                    <span class="bubble-tail"></span>
                                    <div class="message-text">{{ $reply->message }}</div>
                                    <div class="message-meta">
                                        <span class="time">{{ \Carbon\Carbon::parse($reply->created_at)->format('H:i') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                @endif
            </div>

            <!-- Chat Input Area (WhatsApp style with detached send button) -->
            <div class="input-container">
                <!-- Quick Replies -->
                <div class="quick-replies-container">
                    <div class="reply-chip" onclick="sendQuickReply('Please move your vehicle')">🚗 Move Vehicle</div>
                    <div class="reply-chip" onclick="sendQuickReply('Vehicle window is open')">🪟 Window Open</div>
                    <div class="reply-chip" onclick="sendQuickReply('Your vehicle door is unlocked')">🔓 Door Unlocked</div>
                    <div class="reply-chip" onclick="sendQuickReply('Wrongly parked')">⚠️ Wrongly Parked</div>
                    <div class="reply-chip" onclick="sendQuickReply('Vehicle alarm is ringing')">🔔 Alarm Ringing</div>
                    <div class="reply-chip" onclick="sendQuickReply('Towing alert!')">🚜 Towing Alert</div>
                </div>

                <form class="chat-input-wrapper" id="notifyForm">
                    @csrf
                    <input type="hidden" id="user_id" value="{{ $ownerId }}">
                    <input type="hidden" id="chat_id" value="{{ $chatId }}">
                    <input type="hidden" id="reason_input" value="Chatbot Message">

                    <div class="input-pill">
                        <textarea id="custom_message" placeholder="Type a message..." rows="1"
                            oninput="autoResize(this)"></textarea>
                    </div>

                    <button type="submit" id="notifyBtn" class="send-btn-circle" disabled>
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Chat Closed Banner -->
    <div id="chatClosedBanner" style="display:none;
        position:absolute; bottom:0; left:0; right:0;
        background: linear-gradient(135deg,#0a2a1f,#075e54);
        color:white; text-align:center;
        padding: 20px 24px; z-index:200;
        border-top: 1px solid rgba(255,255,255,0.1);">
        <div style="font-size:28px;margin-bottom:8px;">🔒</div>
        <div style="font-weight:700;font-size:15px;margin-bottom:4px;">Chat Closed</div>
        <div style="font-size:13px;opacity:0.75;">This conversation has been closed by the owner.</div>
    </div>

    <!-- Coming Soon Toast -->
    <div id="comingSoonToast" class="coming-soon-toast">
        <span class="toast-icon">📞</span>
        <span class="toast-label">Coming Soon</span>
        <span>Call feature launching soon!</span>
    </div>

    <!-- Emergency Modal -->
    <div id="emergencyModal" class="modal-overlay" style="display:none;">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Contact Owner</h3>
                <button onclick="closeEmergencyModal()" class="close-icon">&times;</button>
            </div>
            <div class="modal-body">
                <p>Call the owner directly for urgent assistance.</p>
                <div class="contact-buttons">
                    <a href="tel:{{ $phoneNumber }}" class="contact-action">
                        <span class="action-info">Primary Number</span>
                        <span class="action-val">{{ $phoneNumber }}</span>
                        <span class="action-icon">📞</span>
                    </a>

                    @if ($alternatePhone)
                        <a href="tel:{{ $alternatePhone }}" class="contact-action">
                            <span class="action-info">Alternate Number</span>
                            <span class="action-val">{{ $alternatePhone }}</span>
                            <span class="action-icon">📞</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <style>
        :root {
            --wa-teal: #075e54;
            --wa-light-teal: #25d366;
            --wa-green: #25d366;
            --wa-send-bg: #00a884;
            --wa-bg: #dfe7dc;
            --wa-sent-bubble: #dcf8c6;
            --wa-received-bubble: #ffffff;
            --wa-text: #111b21;
            --wa-text-secondary: #667781;
            --font-main: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --shadow-sm: 0 1px 0.5px rgba(0, 0, 0, 0.13);
        }

        /* Reset layout container interference */
        .page {
            padding: 0 !important;
            min-height: 0 !important;
            display: block !important;
        }

        .container {
            max-width: 100% !important;
            padding: 0 !important;
        }

        body {
            font-family: var(--font-main);
            margin: 0;
            overflow: hidden;
        }

        .chat-wrapper {
            background: linear-gradient(160deg, #0a2a1f 0%, #075e54 50%, #0d3d32 100%);
            height: calc(100vh - 58px);
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: stretch;
            overflow: hidden;
        }

        .chat-container {
            width: 100%;
            max-width: 520px;
            background: var(--wa-bg);
            display: flex;
            flex-direction: column;
            position: relative;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.35);
            height: 100%;
            overflow: hidden;
        }

        .chat-header {
            background: #303030;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
            z-index: 100;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .owner-avatar {
            position: relative;
            width: 40px;
            height: 40px;
        }

        .owner-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .active-indicator {
            position: absolute;
            bottom: 1px;
            right: 1px;
            width: 10px;
            height: 10px;
            background: var(--wa-green);
            border: 2px solid var(--wa-teal);
            border-radius: 50%;
        }

        .owner-name {
            font-weight: 600;
            font-size: 15px;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .v-tag {
            font-weight: 400;
            color: rgba(255, 255, 255, 0.7);
            font-size: 12px;
        }

        .owner-status {
            font-size: 11px;
            color: #d1d7db;
            font-weight: 400;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: transparent;
            color: #ffffff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .action-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            background-color: #dfe7dc;
            background-image:
                radial-gradient(circle, rgba(7,94,84,0.10) 1px, transparent 1px),
                radial-gradient(circle, rgba(7,94,84,0.06) 1px, transparent 1px);
            background-size: 24px 24px, 48px 48px;
            background-position: 0 0, 12px 12px;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .chat-messages::-webkit-scrollbar {
            display: none;
        }

        .privacy-notice {
            align-self: center;
            background: #fff5c4;
            color: #54656f;
            font-size: 11px;
            padding: 8px 12px;
            border-radius: 8px;
            text-align: center;
            max-width: 90%;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: var(--shadow-sm);
        }

        .date-divider {
            align-self: center;
            width: auto;
            background: #ffffff;
            color: #54656f;
            font-size: 11px;
            padding: 4px 12px;
            border-radius: 7px;
            text-transform: uppercase;
            font-weight: 500;
            box-shadow: var(--shadow-sm);
            margin: 8px 0;
        }

        .message-row {
            display: flex;
            width: 100%;
            margin-bottom: 2px;
        }

        .message-row.sent {
            justify-content: flex-end;
        }

        .message-row.received {
            justify-content: flex-start;
        }

        .message-bubble {
            max-width: 82%;
            padding: 6px 9px 8px;
            position: relative;
            box-shadow: var(--shadow-sm);
            border-radius: 7.5px;
        }

        .sent .message-bubble {
            background-color: var(--wa-sent-bubble);
            color: var(--wa-text);
            border-top-right-radius: 0;
        }

        .received .message-bubble {
            background-color: var(--wa-received-bubble);
            color: var(--wa-text);
            border-top-left-radius: 0;
        }

        .message-text {
            font-size: 14.5px;
            line-height: 1.4;
            word-wrap: break-word;
        }

        .message-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            margin-top: -4px;
            gap: 3px;
            opacity: 0.6;
        }

        .time {
            font-size: 11px;
            color: #667781;
        }

        .input-container {
            background: var(--wa-bg);
            padding: 5px 10px 10px;
        }

        .chat-input-wrapper {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .input-pill {
            flex: 1;
            display: flex;
            align-items: flex-end;
            background: #ffffff;
            padding: 9px 12px 9px 16px;
            border-radius: 24px;
            box-shadow: var(--shadow-sm);
        }

        .input-pill textarea {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            padding: 0;
            font-family: var(--font-main);
            font-size: 16px;
            max-height: 120px;
            resize: none;
            color: var(--wa-text);
        }

        .send-btn-circle {
            background: var(--wa-send-bg);
            color: white;
            border: none;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.1s;
            flex-shrink: 0;
            box-shadow: var(--shadow-sm);
        }

        .send-btn-circle:disabled {
            background: #bcc0c4;
            cursor: default;
            opacity: 0.8;
        }

        .send-btn-circle:not(:disabled):active {
            transform: scale(0.9);
        }

        /* Coming Soon Toast */
        .coming-soon-toast {
            position: fixed;
            bottom: 100px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            background: rgba(15, 40, 30, 0.92);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            padding: 14px 22px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease, transform 0.25s ease;
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.08);
        }

        .coming-soon-toast.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        .coming-soon-toast .toast-icon {
            font-size: 18px;
        }

        .coming-soon-toast .toast-label {
            font-size: 11px;
            font-weight: 700;
            background: linear-gradient(90deg, #25d366, #00a884);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-right: 4px;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .modal-card {
            background: #ffffff;
            border-radius: 12px;
            width: 100%;
            max-width: 320px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .modal-header {
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f0f2f5;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--wa-teal);
        }

        .close-icon {
            background: none;
            border: none;
            font-size: 20px;
            color: #8696a0;
            cursor: pointer;
        }

        .modal-body {
            padding: 20px;
        }

        .contact-action {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f0f2f5;
            padding: 12px 16px;
            border-radius: 10px;
            text-decoration: none;
            margin-bottom: 10px;
            transition: background 0.2s;
        }

        .action-info {
            font-size: 10px;
            font-weight: 600;
            color: #667781;
            text-transform: uppercase;
        }

        .action-val {
            font-size: 15px;
            font-weight: 600;
            color: var(--wa-teal);
            margin-top: 1px;
        }

        @media (max-width: 600px) {
            .chat-container {
                max-width: 100%;
                box-shadow: none;
            }

            .chat-wrapper {
                height: calc(100dvh - 58px);
            }
        }

        .quick-replies-container {
            display: flex;
            overflow-x: auto;
            padding: 8px 4px;
            gap: 8px;
            scrollbar-width: none;
            -ms-overflow-style: none;
            margin-bottom: 5px;
        }

        .quick-replies-container::-webkit-scrollbar {
            display: none;
        }

        .reply-chip {
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.08);
            color: var(--wa-teal);
            padding: 7px 14px;
            border-radius: 18px;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .reply-chip:hover {
            background: #f0f2f5;
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .reply-chip:active {
            transform: scale(0.96);
            background: #e9ecef;
        }
    </style>
    
<script>
// 📞 COMING SOON TOAST
let _toastTimer = null;
function showComingSoon() {
    const toast = document.getElementById('comingSoonToast');
    toast.classList.add('show');
    clearTimeout(_toastTimer);
    _toastTimer = setTimeout(() => toast.classList.remove('show'), 2800);
}

// ✅ QUICK REPLY
function sendQuickReply(message) {
    const input = document.getElementById("custom_message");
    const form = document.getElementById("notifyForm");

    if (!input || !form) return;

    input.value = message;
    input.style.height = 'auto';
    input.style.height = input.scrollHeight + 'px';

    form.dispatchEvent(new Event('submit'));
}
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const msgList = document.getElementById("chatMessages");
    const msgInput = document.getElementById("custom_message");
    const sendBtn = document.getElementById("notifyBtn");
    const notifyForm = document.getElementById("notifyForm");

    if (!msgList || !msgInput || !sendBtn || !notifyForm) return;

    let currentChatId = document.getElementById("chat_id").value || null;
    let seenMessageIds = new Set();
    let isSending = false;
    let pollingStarted = false;

    // ✅ SESSION DATA (REQUIRED)
    const visitorName   = sessionStorage.getItem("visitor_name");
    const visitorPhone  = sessionStorage.getItem("visitor_phone");
    const vehicleNumber = sessionStorage.getItem("vehicle_number");

    if (!visitorName || !visitorPhone || !vehicleNumber) {
        alert("Session expired. Please verify again.");
        window.location.href = "/verify-identity";
        return;
    }

    // ✅ SCROLL
    const scrollToBottom = () => {
        msgList.scrollTop = msgList.scrollHeight;
    };

    // ✅ APPEND MESSAGE
    function appendMessage(text, type, messageId = null, time = null) {

        if (messageId) {
            if (seenMessageIds.has(messageId)) return;
            seenMessageIds.add(messageId);
        }

        const timeStr = time || new Date().toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit'
        });

        const div = document.createElement("div");
        div.className = `message-row ${type}`;

        if (messageId) div.dataset.id = messageId;

        div.innerHTML = `
            <div class="message-bubble">
                <div class="message-text">${text}</div>
                <div class="message-meta">
                    <span class="time">${timeStr}</span>
                </div>
            </div>
        `;

        msgList.appendChild(div);
        scrollToBottom();
    }

    // ✅ LOCK CHAT UI
  // ✅ LOCK CHAT UI
function lockChat() {
    const banner = document.getElementById('chatClosedBanner');
    const inputContainer = document.querySelector('.input-container');
    const chatContainer = document.querySelector('.chat-container');

    if (banner) {
        chatContainer.style.position = 'relative';
        banner.style.display = 'block';

        // ✅ 3 sec baad redirect
        banner.innerHTML = `
            <div style="font-size:28px;margin-bottom:8px;">🔒</div>
            <div style="font-weight:700;font-size:15px;margin-bottom:4px;">Chat Closed</div>
            <div style="font-size:13px;opacity:0.75;">This conversation has been closed by the owner.</div>
            <div id="redirectCountdown" style="font-size:13px;margin-top:10px;opacity:0.9;">
                Redirecting in <strong>3</strong> seconds...
            </div>
        `;

        // ✅ Countdown 3 → 2 → 1
        let count = 3;
        const timer = setInterval(() => {
            count--;
            const el = document.getElementById('redirectCountdown');
            if (el) {
                el.innerHTML = count > 0
                    ? `Redirecting in <strong>${count}</strong> seconds...`
                    : `Redirecting...`;
            }
            if (count <= 0) {
                clearInterval(timer);
                isChatActive = false; // ✅ beforeunload warning band karo
                window.location.href = "https://www.eva2z.com";
            }
        }, 1000);
    }

    if (inputContainer) inputContainer.style.display = 'none';
}

    // ✅ LOAD MESSAGES
    function loadMessages() {

        if (!currentChatId) return;

        fetch(`/get-messages/${currentChatId}`)
            .then(res => res.json())
            .then(res => {

                // ? Chat closed — lock UI
                if (res.closed === true) {
                    lockChat();
                    return;
                }

                if (!res.status || !res.data) return;

                res.data.forEach(msg => {

                    if (seenMessageIds.has(msg.id)) return;

                    const type = msg.sender_id ? "received" : "sent";

                    appendMessage(
                        msg.message,
                        type,
                        msg.id,
                        msg.time
                    );
                });
            })
            .catch(err => console.error("Load Error:", err));
    }

    // ✅ POLLING
    function startPolling() {
        if (!currentChatId || pollingStarted) return;

        pollingStarted = true;

        setInterval(loadMessages, 3000);
    }

    // INIT
    if (currentChatId) {
        loadMessages();
        startPolling();
    }

    // ✅ SEND MESSAGE
    notifyForm.addEventListener("submit", function (e) {
        e.preventDefault();

        if (isSending) return;

        const message = msgInput.value.trim();
        if (!message) return;

        isSending = true;
        sendBtn.disabled = true;

        msgInput.value = "";
        msgInput.style.height = 'auto';

        // ✅ TEMP MESSAGE WITH ID
        const tempId = "temp_" + Date.now();
        appendMessage(message, "sent", tempId);

        fetch("{{ route('send.message') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrf
            },
            body: JSON.stringify({
                user_id: document.getElementById("user_id").value,
                chat_id: currentChatId,
                custom_message: message,
                visitor_name: visitorName,
                visitor_phone: visitorPhone,
                vehicle_number: vehicleNumber
            })
        })
        .then(res => {
            if (!res.ok) throw new Error("HTTP " + res.status);
            return res.json();
        })
        .then(res => {

            // ? Chat closed
            if (res.closed === true) {
                lockChat();
                return;
            }

            if (!res.status) {
                alert(res.message || "Failed to send");
                return;
            }

            const data = res.data;

            // ✅ REMOVE TEMP MESSAGE
            const tempEl = document.querySelector(`[data-id="${tempId}"]`);
            if (tempEl) tempEl.remove();

            // ✅ ADD REAL MESSAGE
            appendMessage(
                data.message.text,
                "sent",
                data.message.id,
                data.message.time
            );

            // ✅ NEW CHAT
            if (!currentChatId && data.chat_id) {
                currentChatId = data.chat_id;
                document.getElementById("chat_id").value = currentChatId;

                window.history.replaceState(null, "", "/chat/" + currentChatId);

                startPolling();
            }

        })
        .catch(err => {
            console.error("Send Error:", err);
        })
        .finally(() => {
            isSending = false;
            sendBtn.disabled = false;
        });
    });

});
</script>

<script>
// ✅ EXIT ALERT SYSTEM
let isChatActive = true;

window.addEventListener("beforeunload", function (e) {
    if (!isChatActive) return;

    e.preventDefault();
    e.returnValue = '';
});

window.addEventListener("popstate", function () {
    if (isChatActive) {
        const confirmLeave = confirm("Do you want to close chat?");
        if (!confirmLeave) {
            history.pushState(null, null, location.href);
        } else {
            isChatActive = false;
            window.location.href = "/";
        }
    }
});

history.pushState(null, null, location.href);

function closeChat() {
    isChatActive = false;
}
</script>
@endsection