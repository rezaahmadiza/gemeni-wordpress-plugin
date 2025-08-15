// آدرس‌های URL برای آواتارها
const aiAvatar = "https://placehold.co/100x100/3B82F6/ffffff?text=AI";
const userAvatar = "https://placehold.co/100x100/374151/ffffff?text=You";

// المان‌های DOM
const chatWindow = document.getElementById('chat-window');
const messageInput = document.getElementById('message-input');
const sendButton = document.getElementById('send-button');
const clearChatBtn = document.getElementById('clear-chat-btn');
const welcomeMessageEl = document.getElementById('welcome-message');
const quickPromptsEl = document.getElementById('quick-prompts');
const modelSelect = document.getElementById('model-select');
const userFormContainer = document.getElementById('user-form-container');
const userInfoForm = document.getElementById('user-info-form');
const chatInputArea = document.getElementById('chat-input-area');

let chatHistory = [];
let isGenerating = false;
let isFirstMessage = true;
let isUserInfoSubmitted = false;
let pendingMessage = '';

// تابع برای نمایش پیام خوش‌آمدگویی پویا بر اساس ساعت
function showDynamicGreeting() {
    const now = new Date();
    const hour = now.getHours();
    let greeting = 'سلام!';
    if (hour >= 5 && hour < 12) {
        greeting = 'صبح بخیر!';
    } else if (hour >= 12 && hour < 18) {
        greeting = 'عصر بخیر!';
    } else if (hour >= 18 && hour < 22) {
        greeting = 'شب بخیر!';
    } else {
        greeting = 'وقت خوبی داشته باشی!';
    }
    welcomeMessageEl.textContent = greeting;
}

// تابع برای اضافه کردن یک حباب چت جدید
function addMessage(text, sender) {
    const messageWrapper = document.createElement('div');
    messageWrapper.classList.add('chat-bubble');
    
    if (sender === 'user') {
        messageWrapper.classList.add('user-bubble');
        messageWrapper.textContent = text;
        chatWindow.appendChild(messageWrapper);
    } else {
        messageWrapper.classList.add('ai-bubble');
        const avatarImg = document.createElement('img');
        avatarImg.classList.add('ai-avatar');
        avatarImg.src = aiAvatar;
        avatarImg.alt = 'AI Avatar';
        
        const messageText = document.createElement('div');
        messageText.classList.add('flex-1');
        messageText.innerHTML = text;
        
        const copyBtn = document.createElement('button');
        copyBtn.classList.add('copy-button');
        copyBtn.innerHTML = '📋';
        copyBtn.title = 'کپی متن';
        copyBtn.onclick = () => {
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            copyBtn.textContent = '✅';
            setTimeout(() => { copyBtn.innerHTML = '📋'; }, 2000);
        };
        
        messageWrapper.appendChild(avatarImg);
        messageWrapper.appendChild(messageText);
        messageWrapper.appendChild(copyBtn);
        chatWindow.appendChild(messageWrapper);
    }

    chatHistory.push({ text, sender });
    saveChat();
    chatWindow.scrollTop = chatWindow.scrollHeight;
}

// تابع برای اضافه کردن پیام استریم شونده
function addStreamingMessage(text, sender) {
    const messageWrapper = document.createElement('div');
    messageWrapper.classList.add('chat-bubble', 'ai-bubble');
    
    const avatarImg = document.createElement('img');
    avatarImg.classList.add('ai-avatar');
    avatarImg.src = aiAvatar;
    avatarImg.alt = 'AI Avatar';
    
    const messageText = document.createElement('div');
    messageText.classList.add('flex-1');
    messageText.innerHTML = text;
    
    const copyBtn = document.createElement('button');
    copyBtn.classList.add('copy-button');
    copyBtn.innerHTML = '📋';
    copyBtn.title = 'کپی متن';
    
    messageWrapper.appendChild(avatarImg);
    messageWrapper.appendChild(messageText);
    messageWrapper.appendChild(copyBtn);
    chatWindow.appendChild(messageWrapper);
    
    chatWindow.scrollTop = chatWindow.scrollHeight;
    return { messageText, copyBtn };
}

// تابع اصلی ارسال پیام
async function sendMessage(message) {
    if (isGenerating) return;

    const userMessage = message || messageInput.value.trim();
    if (userMessage === '') return;

    if (!isUserInfoSubmitted && !isFirstMessage) {
        pendingMessage = userMessage;
        addMessage(userMessage, 'user');
        chatInputArea.classList.add('hidden');
        userFormContainer.classList.remove('hidden');
        return;
    }
    
    isGenerating = true;
    addMessage(userMessage, 'user');
    messageInput.value = '';
    
    const selectedModel = modelSelect.value;
    const isImageModel = (selectedModel === 'imagen-3.0-generate-002');
    
    const loadingDots = addLoadingDots();

    try {
        if (!geminiChatSettings || !geminiChatSettings.ajax_url) {
            throw new Error('AJAX URL is not defined. Please check plugin settings.');
        }

        const response = await fetch(geminiChatSettings.ajax_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'gemini_chat_request',
                security: geminiChatSettings.nonce,
                message: userMessage,
                model: selectedModel,
            }).toString()
        });
        
        const result = await response.json();
        
        if (result.success) {
            const data = result.data;
            if (isImageModel) {
                const base64Data = data?.predictions?.[0]?.bytesBase64Encoded;
                if (base64Data) {
                    const imageUrl = `data:image/png;base64,${base64Data}`;
                    removeLoadingDots(loadingDots);
                    const { messageText, copyBtn } = addStreamingMessage('', 'ai');
                    messageText.innerHTML = `<img src="${imageUrl}" alt="AI generated image" class="w-full h-auto rounded-lg">`;
                    copyBtn.style.display = 'none';
                } else {
                    throw new Error('Image data not found in response');
                }
            } else {
                const fullText = data.candidates[0].content.parts[0].text;
                removeLoadingDots(loadingDots);
                const { messageText, copyBtn } = addStreamingMessage('', 'ai');
                
                let i = 0;
                const interval = setInterval(() => {
                    if (i < fullText.length) {
                        messageText.textContent += fullText[i];
                        chatWindow.scrollTop = chatWindow.scrollHeight;
                        i++;
                    } else {
                        clearInterval(interval);
                        copyBtn.onclick = () => {
                            const el = document.createElement('textarea');
                            el.value = fullText;
                            document.body.appendChild(el);
                            el.select();
                            document.execCommand('copy');
                            document.body.removeChild(el);
                            copyBtn.textContent = '✅';
                            setTimeout(() => { copyBtn.innerHTML = '📋'; }, 2000);
                        };
                    }
                }, 50);
            }
        } else {
            console.error('AJAX Error:', result.data);
            removeLoadingDots(loadingDots);
            addMessage('متاسفانه در حال حاضر قادر به پاسخگویی نیستم. لطفاً بعداً امتحان کنید.', 'ai');
        }

    } catch (error) {
        console.error('Request Error:', error);
        removeLoadingDots(loadingDots);
        addMessage('متاسفانه در حال حاضر قادر به پاسخگویی نیستم. لطفاً بعداً امتحان کنید.', 'ai');
    } finally {
        isGenerating = false;
        isFirstMessage = false;
    }
}

// تابع برای اضافه کردن نقاط لودینگ
function addLoadingDots() {
    const loadingContainer = document.createElement('div');
    loadingContainer.classList.add('loading-dots');
    loadingContainer.innerHTML = '<span></span><span></span><span></span>';
    chatWindow.appendChild(loadingContainer);
    chatWindow.scrollTop = chatWindow.scrollHeight;
    return loadingContainer;
}

// تابع برای حذف نقاط لودینگ
function removeLoadingDots(dotsElement) {
    if (dotsElement && dotsElement.parentNode) {
        dotsElement.parentNode.removeChild(dotsElement);
    }
}

// تابع برای ذخیره مکالمه در حافظه محلی
function saveChat() {
    localStorage.setItem('geminiChatHistory', JSON.stringify(chatHistory));
}

// تابع برای بارگذاری مکالمه از حافظه محلی
function loadChat() {
    const savedChat = localStorage.getItem('geminiChatHistory');
    if (savedChat) {
        chatHistory = JSON.parse(savedChat);
        chatHistory.forEach(msg => addMessage(msg.text, msg.sender));
        // Check if a first message exists to determine if the form should be shown.
        if (chatHistory.length > 0) {
            isFirstMessage = false;
            isUserInfoSubmitted = localStorage.getItem('isUserInfoSubmitted') === 'true';
        }
    }
}

// تابع برای پاک کردن مکالمه
function clearChat() {
    localStorage.removeItem('geminiChatHistory');
    localStorage.removeItem('isUserInfoSubmitted');
    chatHistory = [];
    isFirstMessage = true;
    isUserInfoSubmitted = false;
    chatWindow.innerHTML = '';
    showDynamicGreeting();
    chatInputArea.classList.remove('hidden');
    userFormContainer.classList.add('hidden');
}

// تابع برای بزرگ کردن خودکار textarea
function autoResizeTextarea() {
    messageInput.style.height = 'auto';
    messageInput.style.height = messageInput.scrollHeight + 'px';
}

// تابع برای ایجاد دکمه‌های پرامپت آماده
function createQuickPrompts() {
    const prompts = [
        'یک شعر بنویس.',
        'چه کارهایی میتونی انجام بدی؟',
        'یک دستور پخت غذا بهم بده.',
        'آینده هوش مصنوعی رو پیش‌بینی کن.'
    ];

    prompts.forEach(prompt => {
        const btn = document.createElement('button');
        btn.classList.add('quick-prompt-btn');
        btn.textContent = prompt;
        btn.onclick = () => {
            messageInput.value = prompt;
            autoResizeTextarea();
            messageInput.focus();
        };
        quickPromptsEl.appendChild(btn);
    });
}

// تابع برای ارسال اطلاعات کاربر
async function submitUserInfo(e) {
    e.preventDefault();

    const name = document.getElementById('user-name').value;
    const familyName = document.getElementById('user-family').value;
    const phone = document.getElementById('user-phone').value;

    const formData = new FormData();
    formData.append('action', 'gemini_chat_save_user_data');
    formData.append('security', geminiChatSettings.nonce);
    formData.append('name', name);
    formData.append('family_name', familyName);
    formData.append('phone', phone);
    
    const submitBtn = document.getElementById('form-submit-btn');
    submitBtn.textContent = 'در حال ارسال...';
    submitBtn.disabled = true;

    try {
        const response = await fetch(geminiChatSettings.ajax_url, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            isUserInfoSubmitted = true;
            localStorage.setItem('isUserInfoSubmitted', 'true');
            userFormContainer.classList.add('hidden');
            chatInputArea.classList.remove('hidden');
            if (pendingMessage) {
                sendMessage(pendingMessage);
                pendingMessage = '';
            }
        } else {
            console.error('Error saving user data:', result.data);
            alert('خطا در ذخیره اطلاعات. لطفاً مجدداً تلاش کنید.');
        }
    } catch (error) {
        console.error('Request Error:', error);
        alert('خطا در ارتباط با سرور. لطفاً مجدداً تلاش کنید.');
    } finally {
        submitBtn.textContent = 'ثبت و ادامه گفتگو';
        submitBtn.disabled = false;
    }
}

// Event Listeners
sendButton.addEventListener('click', () => { sendMessage(); });
messageInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
});
messageInput.addEventListener('input', autoResizeTextarea);
clearChatBtn.addEventListener('click', clearChat);
userInfoForm.addEventListener('submit', submitUserInfo);

// اجرای توابع در زمان بارگذاری صفحه
window.onload = function() {
    const chatContainer = document.querySelector('.gemini-chat-container');
    if (chatContainer) {
        showDynamicGreeting();
        loadChat();
        createQuickPrompts();
    }
};
