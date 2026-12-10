@props(['idAnak' => null])

{{-- WRAPPER FLOATING POJOK KANAN BAWAH --}}
<div id="chatbot-floating-wrapper" class="fixed bottom-5 right-5 z-50 flex flex-col items-end">

    {{-- JENDELA CHATBOT --}}
    <div
        id="chatbot-window"
        class="hidden mb-3 w-[min(600px,90vw)] h-[min(560px,75vh)] rounded-2xl overflow-hidden shadow-2xl
               bg-white text-slate-900 border border-slate-300 flex-col relative transition-all duration-300">

        <!-- HEADER ATAS -->
        <div class="bg-white border-b border-slate-300 px-4 py-3 flex items-center justify-between shrink-0 z-20">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    id="toggle-history-btn"
                    title="Riwayat Percakapan"
                    class="p-1 text-slate-800 hover:bg-slate-100 rounded-lg transition focus:outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div class="flex items-center gap-2.5">
                    <img
                        src="{{ asset('images/EDUZI NEW LOGO.png') }}"
                        alt="Logo Eduzi"
                        class="w-7 h-7 rounded-full object-cover border border-slate-200"
                    >
                    <span class="font-semibold text-sm text-slate-900 tracking-tight">Asisten AI Eduzi</span>
                </div>
            </div>

            <div class="flex items-center gap-2 text-slate-600">
                <button
                    type="button"
                    id="expand-chat-btn"
                    title="Perbesar"
                    class="p-1 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition focus:outline-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4" />
                    </svg>
                </button>
                <button
                    type="button"
                    id="close-chat-btn"
                    title="Tutup"
                    class="p-1 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition focus:outline-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- BODY UTAMA: DRAWER & AREA CHAT BERDAMPINGAN -->
        <div class="flex-1 min-h-0 w-full flex flex-row relative overflow-hidden">
            
            <!-- DRAWER RIWAYAT CHAT -->
            <div
                id="chat-history-drawer"
                class="hidden w-64 shrink-0 bg-slate-50 border-r border-slate-300 z-10 flex-col h-full">
                <div class="p-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <span class="text-xs font-semibold text-slate-700">Riwayat Percakapan</span>
                    <button
                        type="button"
                        id="new-chat-btn"
                        class="text-xs bg-[#49a35a] hover:bg-[#3d8b4c] text-white px-2.5 py-1 rounded-lg font-medium transition">
                        + Chat Baru
                    </button>
                </div>

                <div id="history-list" class="flex-1 overflow-y-auto p-2 space-y-1 text-xs text-slate-700">
                    <p class="text-slate-400 text-center py-6">Memuat riwayat...</p>
                </div>
            </div>

            <!-- KOMPONEN DEEP-CHAT -->
            <div class="flex-1 min-w-0 min-h-0 h-full">
                <deep-chat
                    id="deepchat"
                    class="block h-full w-full"
                    style="height:100%;width:100%;border:none;background-color:#ffffff;"
                    textInput='{
                        "placeholder": {
                            "text": "Tanya pada asisten cerdas Eduzi . . .",
                            "style": { "color": "#a1a1aa", "fontSize": "13.5px" }
                        },
                        "styles": {
                            "container": {
                                "width": "calc(100% - 24px)",
                                "margin": "8px 12px 12px 12px",
                                "border": "1.5px solid #cbd5e1",
                                "borderRadius": "9999px",
                                "backgroundColor": "#ffffff",
                                "boxShadow": "0 1px 2px rgba(0, 0, 0, 0.04)",
                                "padding": "2px 4px 2px 14px",
                                "display": "flex",
                                "alignItems": "center"
                            },
                            "text": {
                                "fontSize": "13.5px",
                                "color": "#1e293b",
                                "padding": "6px 8px 6px 0px"
                            }
                        }
                    }'
                    submitButtonStyles='{
                        "submit": {
                            "container": {
                                "default": {
                                    "backgroundColor": "#64748b",
                                    "borderRadius": "50%",
                                    "width": "30px",
                                    "height": "30px",
                                    "display": "flex",
                                    "alignItems": "center",
                                    "justifyContent": "center",
                                    "margin": "2px"
                                },
                                "hover": {
                                    "backgroundColor": "#49a35a"
                                },
                                "click": {
                                    "backgroundColor": "#3d8b4c"
                                }
                            },
                            "svg": {
                                "content": "<svg xmlns=\u0027http://www.w3.org/2000/svg\u0027 viewBox=\u00270 0 24 24\u0027 fill=\u0027none\u0027 stroke=\u0027#ffffff\u0027 stroke-width=\u00272.4\u0027 stroke-linecap=\u0027round\u0027 stroke-linejoin=\u0027round\u0027><path d=\u0027M12 19V5M5 12l7-7 7 7\u0027/></svg>",
                                "styles": {
                                    "default": {
                                        "width": "15px",
                                        "height": "15px"
                                    }
                                }
                            }
                        },
                        "loading": {
                            "container": {
                                "default": {
                                    "backgroundColor": "#94a3b8",
                                    "borderRadius": "50%",
                                    "width": "30px",
                                    "height": "30px",
                                    "display": "flex",
                                    "alignItems": "center",
                                    "justifyContent": "center",
                                    "margin": "2px"
                                }
                            },
                            "svg": {
                                "content": "<svg xmlns=\u0027http://www.w3.org/2000/svg\u0027 viewBox=\u00270 0 24 24\u0027 fill=\u0027none\u0027 stroke=\u0027#ffffff\u0027 stroke-width=\u00272.4\u0027 stroke-linecap=\u0027round\u0027 stroke-linejoin=\u0027round\u0027><path d=\u0027M12 19V5M5 12l7-7 7 7\u0027/></svg>",
                                "styles": {
                                    "default": {
                                        "width": "15px",
                                        "height": "15px"
                                    }
                                }
                            }
                        }
                    }'
                    introMessage='{ "text": "Cari tahu informasi pakai Asisten cerdas!" }'
                    messageStyles='{
                        "default": {
                            "ai": {
                                "bubble": {
                                    "backgroundColor": "#d1d5db",
                                    "color": "#1f2937",
                                    "border": "1px solid #9ca3af",
                                    "borderRadius": "14px",
                                    "fontSize": "12px",
                                    "padding": "8px 14px"
                                }
                            },
                            "user": {
                                "bubble": {
                                    "backgroundColor": "#49a35a",
                                    "color": "#ffffff",
                                    "borderRadius": "14px",
                                    "fontSize": "13px"
                                }
                            }
                        }
                    }'
                    avatars='{
                        "ai": { "src": "{{ asset('images/EDUZI NEW LOGO.png') }}", "shape": "circle", "size": "28px" },
                        "user": { "color": "#facc15", "shape": "circle", "size": "28px" }
                    }'
                    connect='{
                        "url": "/deep-chat",
                        "method": "POST",
                        "headers": {
                            "X-Requested-With": "XMLHttpRequest",
                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                        }
                    }'
                >
                </deep-chat>
            </div>
        </div>
    </div>

    {{-- TOMBOL LOGO (TOGGLE) --}}
    <button
        type="button"
        id="open-chat-btn"
        title="Buka Asisten AI Eduzi"
        class="list-none cursor-pointer bg-transparent border-0 p-0 focus:outline-none">
        <span class="inline-flex h-14 w-14 items-center justify-center rounded-full border border-slate-200 bg-white shadow-lg hover:scale-105 transition">
            <img src="{{ asset('images/EDUZI NEW LOGO.png') }}" alt="Chat" class="h-8 w-8 object-contain">
        </span>
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', async function () {
        const chatbotWindow = document.getElementById('chatbot-window');
        const openBtn = document.getElementById('open-chat-btn');
        const closeBtn = document.getElementById('close-chat-btn');
        const expandBtn = document.getElementById('expand-chat-btn');
        const toggleBtn = document.getElementById('toggle-history-btn');
        const historyDrawer = document.getElementById('chat-history-drawer');
        const newChatBtn = document.getElementById('new-chat-btn');
        const historyList = document.getElementById('history-list');
        const deepchatEl = document.getElementById('deepchat');
        const csrfToken = '{{ csrf_token() }}';
        const isAuthenticated = @json(auth()->check());
        const idAnak = @json($idAnak);

        const STORAGE_SESSION_KEY = 'eduzi_session_id';
        const STORAGE_GUEST_CACHE = 'eduzi_guest_messages';

        let isExpanded = false;
        let currentSessionId = localStorage.getItem(STORAGE_SESSION_KEY);
        if (!currentSessionId) {
            currentSessionId = 'session_' + Date.now();
            localStorage.setItem(STORAGE_SESSION_KEY, currentSessionId);
        }

        // Helper simpan & baca cache browser untuk user yang belum login
        function getGuestCache() {
            try {
                return JSON.parse(localStorage.getItem(STORAGE_GUEST_CACHE) || '[]');
            } catch (e) {
                return [];
            }
        }

        function saveGuestCache(msgs) {
            localStorage.setItem(STORAGE_GUEST_CACHE, JSON.stringify(msgs));
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        async function renderMessages(messages) {
            if (!deepchatEl || !Array.isArray(messages) || messages.length === 0) return;
            await customElements.whenDefined('deep-chat');
            if (typeof deepchatEl.addMessage === 'function') {
                messages.forEach(msg => {
                    deepchatEl.addMessage({ text: msg.text, role: msg.role });
                });
            }
        }

        async function loadActiveSessionFromServer() {
            try {
                const res = await fetch(`/deep-chat/history/${encodeURIComponent(currentSessionId)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return false;
                const data = await res.json();
                if (data.messages && data.messages.length > 0) {
                    if (deepchatEl && typeof deepchatEl.clearMessages === 'function') {
                        deepchatEl.clearMessages();
                    }
                    await renderMessages(data.messages);
                    return true;
                }
            } catch (err) {
                console.error('Gagal memuat sesi aktif:', err);
            }
            return false;
        }

        // SINKRONISASI & PEMULIHAN RIWAYAT: Guest -> DB saat login, atau pulihkan sesi aktif saat reload
        async function syncGuestCacheIfLoggedIn() {
            const cachedMessages = getGuestCache();
            if (isAuthenticated && cachedMessages.length > 0) {
                try {
                    const res = await fetch('/deep-chat/sync', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            session_id: currentSessionId,
                            messages: cachedMessages
                        })
                    });

                    if (res.ok) {
                        localStorage.removeItem(STORAGE_GUEST_CACHE);
                        const loaded = await loadActiveSessionFromServer();
                        if (!loaded) {
                            await renderMessages(cachedMessages);
                        }
                    }
                } catch (err) {
                    console.error('Gagal menyinkronkan riwayat tamu:', err);
                }
            } else if (isAuthenticated) {
                await loadActiveSessionFromServer();
            } else if (!isAuthenticated && cachedMessages.length > 0) {
                await renderMessages(cachedMessages);
            }
        }

        let pendingGuestUserText = null;

        if (deepchatEl) {
            deepchatEl.requestInterceptor = (requestDetails) => {
                requestDetails.body = {
                    ...requestDetails.body,
                    session_id: currentSessionId,
                    ...(idAnak ? { id_anak: idAnak } : {})
                };

                // Catat sementara pesan user agar hanya disimpan jika respons AI sukses
                if (!isAuthenticated && requestDetails.body?.messages) {
                    const msgs = requestDetails.body.messages;
                    const lastMsg = msgs[msgs.length - 1];
                    if (lastMsg && lastMsg.role === 'user') {
                        pendingGuestUserText = lastMsg.text;
                    }
                }

                return requestDetails;
            };

            // Simpan pasangan pesan user + balasan AI ke cache browser jika belum login
            deepchatEl.responseInterceptor = (response) => {
                if (!isAuthenticated && response && response.text) {
                    const cache = getGuestCache();
                    if (pendingGuestUserText) {
                        cache.push({ role: 'user', text: pendingGuestUserText });
                        pendingGuestUserText = null;
                    }
                    cache.push({ role: 'ai', text: response.text });
                    saveGuestCache(cache);
                } else if (!isAuthenticated && response && response.error) {
                    pendingGuestUserText = null;
                }
                return response;
            };

            deepchatEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (typeof deepchatEl.submitUserMessage === 'function') {
                        deepchatEl.submitUserMessage();
                    }
                }
            });
        }

        // Jalankan pengecekan sinkronisasi cache saat komponen dimuat
        await syncGuestCacheIfLoggedIn();

        function resetToNormalSize() {
            isExpanded = false;
            chatbotWindow.style.position = '';
            chatbotWindow.style.inset = '';
            chatbotWindow.style.width = '';
            chatbotWindow.style.height = '';
            chatbotWindow.style.margin = '';
            chatbotWindow.style.zIndex = '';

            chatbotWindow.classList.remove('fixed', 'inset-4', 'w-auto', 'h-auto', 'z-50', 'm-0');
            chatbotWindow.classList.add('relative', 'w-[min(420px,90vw)]', 'h-[min(560px,75vh)]', 'mb-3');

            if (expandBtn) {
                expandBtn.title = 'Perbesar';
                expandBtn.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4" /></svg>`;
            }
        }

        if (openBtn && chatbotWindow) {
            openBtn.addEventListener('click', function () {
                chatbotWindow.classList.remove('hidden');
                chatbotWindow.classList.add('flex');
                openBtn.classList.add('hidden');
            });
        }

        if (closeBtn && chatbotWindow) {
            closeBtn.addEventListener('click', function () {
                if (isExpanded) resetToNormalSize();
                chatbotWindow.classList.add('hidden');
                chatbotWindow.classList.remove('flex');
                openBtn.classList.remove('hidden');
            });
        }

        if (expandBtn && chatbotWindow) {
            expandBtn.addEventListener('click', function () {
                isExpanded = !isExpanded;
                if (isExpanded) {
                    chatbotWindow.classList.remove('relative', 'w-[min(420px,90vw)]', 'h-[min(560px,75vh)]', 'mb-3');
                    chatbotWindow.classList.add('fixed', 'inset-4', 'w-auto', 'h-auto', 'z-50', 'm-0');
                    chatbotWindow.style.position = 'fixed';
                    chatbotWindow.style.inset = '1rem';
                    chatbotWindow.style.width = 'auto';
                    chatbotWindow.style.height = 'auto';
                    chatbotWindow.style.margin = '0';
                    chatbotWindow.style.zIndex = '9999';

                    expandBtn.title = 'Perkecil';
                    expandBtn.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4v4H4M16 4v4h4M8 20v-4H4M16 20v-4h4" /></svg>`;
                } else {
                    resetToNormalSize();
                }
            });
        }

        if (toggleBtn && historyDrawer) {
            toggleBtn.addEventListener('click', function () {
                const isHidden = historyDrawer.classList.contains('hidden');
                if (isHidden) {
                    historyDrawer.classList.remove('hidden');
                    historyDrawer.classList.add('flex');
                    loadChatSessions();
                } else {
                    historyDrawer.classList.add('hidden');
                    historyDrawer.classList.remove('flex');
                }
            });
        }

        if (newChatBtn) {
            newChatBtn.addEventListener('click', function () {
                currentSessionId = 'session_' + Date.now();
                localStorage.setItem(STORAGE_SESSION_KEY, currentSessionId);
                localStorage.removeItem(STORAGE_GUEST_CACHE);
                if (deepchatEl && typeof deepchatEl.clearMessages === 'function') {
                    deepchatEl.clearMessages();
                }
                historyDrawer.classList.add('hidden');
                historyDrawer.classList.remove('flex');
            });
        }

        async function loadChatSessions() {
            try {
                const res = await fetch('/deep-chat/history', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (!data.authenticated) {
                    historyList.innerHTML = '<p class="text-slate-500 text-center py-6 px-2">Silakan <b>masuk (login)</b> terlebih dahulu untuk menyimpan dan melihat riwayat konsultasi.</p>';
                    return;
                }

                if (!data.sessions || data.sessions.length === 0) {
                    historyList.innerHTML = '<p class="text-slate-400 text-center py-6">Belum ada riwayat percakapan.</p>';
                    return;
                }

                historyList.innerHTML = data.sessions.map(item => {
                    const safeSessionId = escapeHtml(item.session_id);
                    const safeJudul = escapeHtml(item.judul || 'Percakapan Gizi');
                    return `
                    <div class="flex items-center justify-between gap-1 rounded-lg px-2 py-1.5 hover:bg-slate-200 transition ${item.session_id === currentSessionId ? 'bg-emerald-50 text-emerald-700 font-medium' : ''}">
                        <button type="button" onclick="selectChatSession('${safeSessionId}')" class="flex-1 text-left truncate">
                            ${safeJudul}
                        </button>
                        <button type="button" onclick="deleteChatSession('${safeSessionId}')" title="Hapus" class="text-slate-400 hover:text-red-500 px-1">
                            &times;
                        </button>
                    </div>
                `;
                }).join('');
            } catch (e) {
                historyList.innerHTML = '<p class="text-slate-400 text-center py-6">Gagal memuat riwayat.</p>';
            }
        }

        window.selectChatSession = async function (sessionId) {
            currentSessionId = sessionId;
            localStorage.setItem(STORAGE_SESSION_KEY, sessionId);
            historyDrawer.classList.add('hidden');
            historyDrawer.classList.remove('flex');

            try {
                const res = await fetch(`/deep-chat/history/${sessionId}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (deepchatEl && data.messages) {
                    deepchatEl.clearMessages();
                    data.messages.forEach(msg => {
                        deepchatEl.addMessage({ text: msg.text, role: msg.role });
                    });
                }
            } catch (e) {
                console.error('Gagal memuat sesi:', e);
            }
        };

        window.deleteChatSession = async function (sessionId) {
            try {
                await fetch(`/deep-chat/history/${sessionId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                if (sessionId === currentSessionId && deepchatEl && typeof deepchatEl.clearMessages === 'function') {
                    deepchatEl.clearMessages();
                    currentSessionId = 'session_' + Date.now();
                    localStorage.setItem(STORAGE_SESSION_KEY, currentSessionId);
                }
                loadChatSessions();
            } catch (e) {
                console.error('Gagal menghapus sesi:', e);
            }
        };
    });
</script>