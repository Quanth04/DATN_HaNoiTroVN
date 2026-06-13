<div class="hnt-chatbot is-collapsed" id="hntChatbot" aria-live="polite">
    <button type="button" class="hnt-chatbot-fab" id="hntChatbotFab" aria-label="Mở AI trợ lý">
        <i class="bi bi-robot"></i>
        <span>AI</span>
    </button>

    <section class="hnt-chatbot-panel" id="hntChatbotPanel">
        <header class="hnt-chatbot-header">
            <div class="hnt-chatbot-title">
                <span class="hnt-chatbot-avatar"><i class="bi bi-robot"></i></span>
                <div>
                    <strong>AI Trợ lý</strong>
                    <small><span></span> Luôn sẵn sàng hỗ trợ</small>
                </div>
            </div>
            <button type="button" class="hnt-chatbot-close" id="hntChatbotClose" aria-label="Thu gọn chatbot">
                <i class="bi bi-dash-lg"></i>
            </button>
        </header>

        <div class="hnt-chatbot-messages" id="hntChatbotMessages">
            <div class="hnt-chatbot-msg bot">
                <div class="hnt-chatbot-bubble">
                    Xin chào! Mình có thể giúp bạn tìm phòng theo khu vực, giá, diện tích, tiện ích hoặc số người ở.
                </div>
            </div>
        </div>

        <form class="hnt-chatbot-form" id="hntChatbotForm">
            <input type="text" id="hntChatbotInput" maxlength="1000" autocomplete="off"
                placeholder="Nhập câu hỏi của bạn..." aria-label="Nhập câu hỏi tìm phòng">
            <button type="submit" aria-label="Gửi câu hỏi">
                <i class="bi bi-send"></i>
            </button>
        </form>
    </section>
</div>

<style>
    .hnt-chatbot,
    .hnt-chatbot * {
        font-family: Arial, Helvetica, sans-serif !important;
        letter-spacing: 0 !important;
        box-sizing: border-box;
    }

    .hnt-chatbot {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 1060;
    }

    .hnt-chatbot-fab {
        width: 62px;
        height: 62px;
        border: 0;
        border-radius: 50%;
        background: linear-gradient(135deg, #10b981, #2563eb);
        color: #fff;
        box-shadow: 0 16px 36px rgba(15, 23, 42, .22);
        display: none;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 0;
        font-weight: 700;
    }

    .hnt-chatbot-fab i {
        font-size: 1.25rem;
        line-height: 1;
    }

    .hnt-chatbot-fab span {
        font-size: .75rem;
        line-height: 1;
    }

    .hnt-chatbot-panel {
        width: 390px;
        max-width: calc(100vw - 32px);
        height: min(680px, calc(100vh - 120px));
        min-height: 500px;
        background: #fff;
        border: 1px solid #dbe4f0;
        border-radius: 20px;
        box-shadow: 0 22px 55px rgba(15, 23, 42, .2);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .hnt-chatbot.is-collapsed .hnt-chatbot-panel {
        display: none;
    }

    .hnt-chatbot.is-collapsed .hnt-chatbot-fab {
        display: flex;
    }

    .hnt-chatbot-header {
        height: 72px;
        padding: 14px 16px;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-shrink: 0;
    }

    .hnt-chatbot-title {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .hnt-chatbot-avatar {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        background: #ecfdf5;
        color: #0f9f6e;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.25rem;
    }

    .hnt-chatbot-title strong {
        display: block;
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
        white-space: nowrap;
    }

    .hnt-chatbot-title small {
        margin-top: 3px;
        display: flex;
        align-items: center;
        gap: 6px;
        color: #16a34a;
        font-size: .78rem;
        font-weight: 600;
    }

    .hnt-chatbot-title small span {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #22c55e;
        display: inline-block;
    }

    .hnt-chatbot-close {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 12px;
        background: #f8fafc;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .hnt-chatbot-messages {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 16px;
        background: #f8fafc;
    }

    .hnt-chatbot-msg {
        display: flex;
        margin-bottom: 12px;
    }

    .hnt-chatbot-msg.user {
        justify-content: flex-end;
    }

    .hnt-chatbot-bubble {
        max-width: 88%;
        border-radius: 16px;
        padding: 12px 14px;
        font-size: .92rem;
        line-height: 1.45;
        box-shadow: 0 8px 20px rgba(15, 23, 42, .08);
        word-break: break-word;
    }

    .hnt-chatbot-msg.bot .hnt-chatbot-bubble {
        background: #fff;
        color: #334155;
        border: 1px solid #e5edf7;
        border-top-left-radius: 6px;
    }

    .hnt-chatbot-msg.user .hnt-chatbot-bubble {
        background: #d95f0e;
        color: #fff;
        border-top-right-radius: 6px;
    }

    .hnt-chatbot-result-list {
        display: grid;
        gap: 10px;
        margin-top: 12px;
    }

    .hnt-chatbot-card {
        display: grid;
        grid-template-columns: 84px minmax(0, 1fr);
        gap: 12px;
        padding: 10px;
        background: #fff;
        border: 1px solid #dbe4f0;
        border-radius: 16px;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .06);
    }

    .hnt-chatbot-card img {
        width: 84px;
        height: 84px;
        object-fit: cover;
        border-radius: 12px;
        background: #e2e8f0;
    }

    .hnt-chatbot-card-main {
        min-width: 0;
    }

    .hnt-chatbot-card-title {
        color: #0f172a;
        font-size: .9rem;
        font-weight: 700;
        line-height: 1.3;
        margin: 0 0 4px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .hnt-chatbot-card-address {
        color: #64748b;
        font-size: .78rem;
        line-height: 1.35;
        margin-bottom: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .hnt-chatbot-card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 10px;
    }

    .hnt-chatbot-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 8px;
        border-radius: 999px;
        background: #eef6ff;
        color: #1d4ed8;
        font-size: .75rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .hnt-chatbot-chip.available {
        background: #dcfce7;
        color: #15803d;
    }

    .hnt-chatbot-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 34px;
        padding: 8px 12px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #0f172a;
        text-decoration: none;
        font-size: .82rem;
        font-weight: 700;
    }

    .hnt-chatbot-detail:hover {
        background: #2563eb;
        color: #fff;
    }

    .hnt-chatbot-form {
        padding: 14px;
        background: #fff;
        border-top: 1px solid #edf2f7;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .hnt-chatbot-form input {
        flex: 1;
        height: 46px;
        border: 1px solid #d5deea;
        border-radius: 14px;
        padding: 0 14px;
        outline: none;
        color: #0f172a;
        font-size: .92rem;
    }

    .hnt-chatbot-form input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .14);
    }

    .hnt-chatbot-form button {
        width: 46px;
        height: 46px;
        border: 0;
        border-radius: 14px;
        background: #10b981;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.08rem;
        flex-shrink: 0;
    }

    .hnt-chatbot-form button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    @media (max-width: 576px) {
        .hnt-chatbot {
            right: 12px;
            bottom: 78px;
        }

        .hnt-chatbot-panel {
            width: calc(100vw - 24px);
            height: min(620px, calc(100vh - 112px));
            min-height: 420px;
            border-radius: 18px;
        }

        .hnt-chatbot-card {
            grid-template-columns: 76px minmax(0, 1fr);
        }

        .hnt-chatbot-card img {
            width: 76px;
            height: 76px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('hntChatbot');
        const fab = document.getElementById('hntChatbotFab');
        const closeBtn = document.getElementById('hntChatbotClose');
        const form = document.getElementById('hntChatbotForm');
        const input = document.getElementById('hntChatbotInput');
        const messages = document.getElementById('hntChatbotMessages');
        const endpoint = @json(route('chatbot.search'));
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (!root || !fab || !closeBtn || !form || !input || !messages) {
            return;
        }

        closeBtn.addEventListener('click', function () {
            root.classList.add('is-collapsed');
        });

        fab.addEventListener('click', function () {
            root.classList.remove('is-collapsed');
            input.focus();
            scrollToBottom();
        });

        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const question = input.value.trim();
            if (!question) {
                return;
            }

            addMessage(question, 'user');
            input.value = '';
            input.disabled = true;
            form.querySelector('button').disabled = true;

            const loading = addMessage('Mình đang tìm trong dữ liệu tin đăng...', 'bot');

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ message: question }),
                });

                if (!response.ok) {
                    throw new Error('Request failed');
                }

                const data = await response.json();
                loading.remove();
                addBotResult(data.message || 'Mình đã tìm xong.', data.results || []);
            } catch (error) {
                loading.remove();
                addMessage('Mình chưa xử lý được yêu cầu này. Bạn thử nhập lại ngắn hơn hoặc đổi điều kiện tìm kiếm nhé.', 'bot');
            } finally {
                input.disabled = false;
                form.querySelector('button').disabled = false;
                input.focus();
            }
        });

        function addMessage(text, type) {
            const item = document.createElement('div');
            item.className = `hnt-chatbot-msg ${type}`;

            const bubble = document.createElement('div');
            bubble.className = 'hnt-chatbot-bubble';
            bubble.textContent = text;

            item.appendChild(bubble);
            messages.appendChild(item);
            scrollToBottom();

            return item;
        }

        function addBotResult(text, results) {
            const item = document.createElement('div');
            item.className = 'hnt-chatbot-msg bot';

            const bubble = document.createElement('div');
            bubble.className = 'hnt-chatbot-bubble';

            const summary = document.createElement('div');
            summary.textContent = text;
            bubble.appendChild(summary);

            if (results.length) {
                const list = document.createElement('div');
                list.className = 'hnt-chatbot-result-list';
                results.forEach(result => list.appendChild(createResultCard(result)));
                bubble.appendChild(list);
            }

            item.appendChild(bubble);
            messages.appendChild(item);
            scrollToBottom();
        }

        function createResultCard(result) {
            const card = document.createElement('article');
            card.className = 'hnt-chatbot-card';

            const image = document.createElement('img');
            image.src = result.image || '';
            image.alt = result.title || 'Tin đăng phòng trọ';
            image.loading = 'lazy';
            card.appendChild(image);

            const main = document.createElement('div');
            main.className = 'hnt-chatbot-card-main';

            const title = document.createElement('h3');
            title.className = 'hnt-chatbot-card-title';
            title.textContent = result.title || 'Tin đăng phòng trọ';
            main.appendChild(title);

            const address = document.createElement('div');
            address.className = 'hnt-chatbot-card-address';
            address.textContent = result.address || '';
            main.appendChild(address);

            const meta = document.createElement('div');
            meta.className = 'hnt-chatbot-card-meta';
            meta.appendChild(createChip(result.price_text || 'Đang cập nhật'));
            meta.appendChild(createChip(result.area_text || 'Đang cập nhật'));
            meta.appendChild(createChip(result.status_label || 'Còn trống', 'available'));
            main.appendChild(meta);

            const link = document.createElement('a');
            link.className = 'hnt-chatbot-detail';
            link.href = result.url || '#';
            link.textContent = 'Xem chi tiết';
            main.appendChild(link);

            card.appendChild(main);
            return card;
        }

        function createChip(text, variant = '') {
            const chip = document.createElement('span');
            chip.className = `hnt-chatbot-chip ${variant}`;
            chip.textContent = text;
            return chip;
        }

        function scrollToBottom() {
            messages.scrollTop = messages.scrollHeight;
        }
    });
</script>
