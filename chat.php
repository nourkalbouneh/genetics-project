<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'chat';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المحادثات — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/design-system.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/chat.css">
    <link rel="stylesheet" href="assets/css/purple-accents.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar topbar-with-centered-title">
            <div class="topbar-left"></div>
            <div class="app-topbar-title">💬 المحادثات</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

        <main class="chat-layout">
    <!-- قائمة المحادثات -->
    <aside class="conv-list" id="convList">
        <div class="conv-list-header">
            <h3>محادثاتي</h3>
            <button class="btn-new-conv" onclick="showNewConv()" title="محادثة جديدة">+ جديدة</button>
        </div>
        <div class="conv-items" id="convItems">
            <div class="loading-placeholder">جارٍ التحميل...</div>
        </div>
    </aside>

    <!-- منطقة المحادثة -->
    <section class="chat-area" id="chatArea">
        <!-- الحالة الافتراضية -->
        <div class="chat-empty" id="chatEmpty">
            <div class="chat-empty-icon">💬</div>
            <h3>اختر محادثة أو أنشئ واحدة جديدة</h3>
            <p>تواصل مع الأطباء حول نتائج تحليلاتك الوراثية</p>
        </div>

        <!-- رأس المحادثة -->
        <div class="chat-header" id="chatHeader" style="display:none">
            <button class="btn-back-conv" onclick="backToList()">→</button>
            <div class="chat-header-info">
                <span class="chat-header-name" id="chatHeaderName"></span>
                <span class="chat-header-subject" id="chatHeaderSubject"></span>
            </div>
        </div>

        <!-- الرسائل -->
        <div class="chat-messages" id="chatMessages" style="display:none"></div>

        <!-- معاينة المرفق قبل الإرسال -->
        <div class="attach-preview" id="attachPreview" style="display:none">
            <img id="attachPreviewImg" alt="" style="display:none">
            <span class="attach-preview-icon" id="attachPreviewIcon" style="display:none">📎</span>
            <span class="attach-preview-name" id="attachPreviewName"></span>
            <button type="button" class="attach-preview-remove" onclick="clearAttachment()" title="إزالة">✕</button>
        </div>

        <!-- حقل الإرسال -->
        <div class="chat-input-bar" id="chatInputBar" style="display:none">
            <label class="btn-attach" title="إرفاق ملف/صورة">
                📎
                <input type="file" id="attachFile" accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" onchange="onAttachChange(this)" hidden>
            </label>
            <textarea id="msgInput" placeholder="اكتب رسالتك..." rows="1"></textarea>
            <button class="btn-send" onclick="sendMessage()">إرسال</button>
        </div>
        </section>
        </main>
    </div>
</div>

<!-- نافذة إنشاء محادثة جديدة -->
<div class="modal-overlay" id="newConvModal" style="display:none">
    <div class="modal-box">
        <div class="modal-header">
            <h3>محادثة جديدة</h3>
            <button class="modal-close" onclick="hideNewConv()">✕</button>
        </div>
        <form id="newConvForm" onsubmit="return createConversation(event)">
            <div class="form-group">
                <label id="ncContactLabel"><?= Auth::isDoctor() ? 'المريض' : 'الطبيب' ?></label>
                <select id="ncContact" required>
                    <option value=""><?= Auth::isDoctor() ? 'اختر المريض...' : 'اختر الطبيب...' ?></option>
                </select>
            </div>
            <div class="form-group">
                <label>الموضوع</label>
                <input type="text" id="ncSubject" placeholder="مثال: استشارة حول نتائج التحليل" required>
            </div>
            <div class="form-group">
                <label>رقم التحليل (اختياري)</label>
                <input type="number" id="ncAnalysisId" placeholder="رقم التحليل إن وُجد">
            </div>
            <div class="form-group">
                <label>الرسالة الأولى</label>
                <textarea id="ncMessage" rows="3" placeholder="اكتب رسالتك للطبيب..." required></textarea>
            </div>
            <button type="submit" class="btn-submit-modal">إرسال</button>
        </form>
    </div>
</div>

<script>
const API = 'backend/chat_api.php';
const myId = <?= Auth::id() ?>;
const isDoctor = <?= Auth::isDoctor() ? 'true' : 'false' ?>;
let currentConvId = null;
let refreshTimer = null;

// ========== تحميل المحادثات ==========
async function loadConversations() {
    const res = await fetch(API + '?action=list');
    const data = await res.json();
    const container = document.getElementById('convItems');

    if (!data.conversations || data.conversations.length === 0) {
        container.innerHTML = '<div class="conv-empty">لا توجد محادثات بعد</div>';
        return;
    }

    container.innerHTML = data.conversations.map(c => {
        const otherName = (c.patient_id == myId) ? c.doctor_name : c.patient_name;
        const unreadBadge = c.unread > 0 ? `<span class="unread-badge">${c.unread}</span>` : '';
        const active = c.id == currentConvId ? 'conv-active' : '';
        return `<div class="conv-item ${active}" onclick="openConversation(${c.id})">
            <button class="conv-del" title="حذف المحادثة" onclick="deleteConversation(event, ${c.id})">🗑</button>
            <div class="conv-item-top">
                <span class="conv-item-name">${escHtml(otherName)}</span>
                ${unreadBadge}
            </div>
            <div class="conv-item-subject">${escHtml(c.subject)}</div>
            <div class="conv-item-time">${formatTime(c.updated_at)}</div>
        </div>`;
    }).join('');
}

// ========== حذف محادثة ==========
async function deleteConversation(evt, id) {
    evt.stopPropagation();
    if (!confirm('هل تريد حذف هذه المحادثة وجميع رسائلها؟\nلا يمكن التراجع.')) return;
    const form = new FormData();
    form.append('action', 'delete');
    form.append('conversation_id', id);
    const res = await fetch(API, { method: 'POST', body: form });
    const data = await res.json();
    if (data.error) { alert(data.error); return; }
    if (currentConvId == id) {
        currentConvId = null;
        document.getElementById('chatEmpty').style.display = 'flex';
        document.getElementById('chatHeader').style.display = 'none';
        document.getElementById('chatMessages').style.display = 'none';
        document.getElementById('chatInputBar').style.display = 'none';
        clearInterval(refreshTimer);
    }
    loadConversations();
}

// ========== فتح محادثة ==========
async function openConversation(id) {
    currentConvId = id;

    let data;
    try {
        const res = await fetch(API + '?action=messages&conversation_id=' + id);
        data = await res.json();
        console.log('messages response:', data);
    } catch (e) {
        console.error('chat fetch failed:', e);
        return;
    }

    if (data.error) { alert('خطأ: ' + data.error); return; }

    const conv = data.conversation;
    const msgs = Array.isArray(data.messages) ? data.messages : [];

    const otherName = (conv.patient_id == myId) ? conv.doctor_name :
                      (isDoctor ? conv.patient_name : conv.doctor_name);

    // إظهار عناصر المحادثة
    document.getElementById('chatEmpty').style.display = 'none';
    document.getElementById('chatHeader').style.display = 'flex';
    document.getElementById('chatMessages').style.display = 'flex';
    document.getElementById('chatInputBar').style.display = 'flex';

    document.getElementById('chatHeaderName').textContent = otherName || '';
    document.getElementById('chatHeaderSubject').textContent = conv.subject;

    // عرض الرسائل — أو placeholder لو فاضية
    const container = document.getElementById('chatMessages');
    if (msgs.length === 0) {
        container.innerHTML = `
            <div class="chat-start-hint">
                <div class="chat-start-icon">💬</div>
                <p>ابدأ المحادثة الآن</p>
                <span>أرسل رسالتك الأولى ${escHtml(otherName) ? 'إلى ' + escHtml(otherName) : ''}</span>
            </div>`;
    } else {
        container.innerHTML = msgs.map(m => {
            const isMine = m.sender_id == myId;
            const roleLabel = m.sender_role === 'doctor' || m.sender_role === 'admin' ? 'طبيب' : '';

            let attachmentHtml = '';
            if (m.attachment_url) {
                if (m.attachment_type === 'image') {
                    attachmentHtml = `<a href="${m.attachment_url}" target="_blank" class="msg-image-link">
                        <img class="msg-image" src="${m.attachment_url}" alt="">
                    </a>`;
                } else {
                    const name = m.attachment_name || 'ملف';
                    attachmentHtml = `<a href="${m.attachment_url}" target="_blank" download="${escHtml(name)}" class="msg-file">
                        <span class="msg-file-icon">📄</span>
                        <span class="msg-file-name">${escHtml(name)}</span>
                        <span class="msg-file-dl">↓</span>
                    </a>`;
                }
            }

            const textHtml = m.message && m.message.trim() !== ''
                ? `<div class="msg-text">${escHtml(m.message)}</div>` : '';

            return `<div class="msg ${isMine ? 'msg-mine' : 'msg-other'}">
                <div class="msg-sender">${escHtml(m.sender_name)} ${roleLabel ? '<span class="msg-role-badge">' + roleLabel + '</span>' : ''}</div>
                ${attachmentHtml}
                ${textHtml}
                <div class="msg-time">${formatTime(m.created_at)}</div>
            </div>`;
        }).join('');
    }

    container.scrollTop = container.scrollHeight;

    // تفعيل التحديث التلقائي
    clearInterval(refreshTimer);
    refreshTimer = setInterval(async () => {
        await openConversation(id);
        loadConversations();
    }, 10000);

    loadConversations();

    // إظهار منطقة المحادثة على الجوال
    document.querySelector('.chat-layout').classList.add('show-chat');
}

// ========== إرسال رسالة (نص و/أو مرفق) ==========
async function sendMessage() {
    const input   = document.getElementById('msgInput');
    const fileEl  = document.getElementById('attachFile');
    const message = input.value.trim();
    const file    = fileEl.files[0];

    if (!message && !file) return;
    if (!currentConvId) return;

    const form = new FormData();
    form.append('action', 'send');
    form.append('conversation_id', currentConvId);
    form.append('message', message);
    if (file) form.append('attachment', file);

    input.value = '';
    clearAttachment();

    try {
        const res = await fetch(API, { method: 'POST', body: form });
        const data = await res.json();
        if (data.error) { alert(data.error); return; }
    } catch (e) {
        alert('فشل إرسال الرسالة');
        return;
    }
    await openConversation(currentConvId);
}

// ========== مرفقات ==========
function onAttachChange(input) {
    const f = input.files[0];
    if (!f) { clearAttachment(); return; }
    if (f.size > 10 * 1024 * 1024) { alert('الحجم يتجاوز 10MB'); clearAttachment(); return; }

    const wrap = document.getElementById('attachPreview');
    const img  = document.getElementById('attachPreviewImg');
    const ico  = document.getElementById('attachPreviewIcon');
    const name = document.getElementById('attachPreviewName');

    name.textContent = f.name;
    if (f.type.startsWith('image/')) {
        img.src = URL.createObjectURL(f);
        img.style.display = 'block';
        ico.style.display = 'none';
    } else {
        img.style.display = 'none';
        ico.style.display = 'inline-block';
    }
    wrap.style.display = 'flex';
}
function clearAttachment() {
    const el = document.getElementById('attachFile');
    if (el) el.value = '';
    const wrap = document.getElementById('attachPreview');
    if (wrap) wrap.style.display = 'none';
}

// ========== إنشاء محادثة جديدة ==========
function showNewConv() {
    document.getElementById('newConvModal').style.display = 'flex';
    loadContacts();
}
function hideNewConv() {
    document.getElementById('newConvModal').style.display = 'none';
}

async function loadContacts() {
    const res = await fetch(API + '?action=get_doctors');
    const data = await res.json();
    const sel = document.getElementById('ncContact');
    const placeholder = isDoctor ? 'اختر المريض...' : 'اختر الطبيب...';
    sel.innerHTML = `<option value="">${placeholder}</option>`;
    (data.contacts || []).forEach(d => {
        sel.innerHTML += `<option value="${d.id}">${escHtml(d.name)}</option>`;
    });
}

async function createConversation(e) {
    e.preventDefault();
    const form = new FormData();
    form.append('action', 'create');
    form.append('other_id', document.getElementById('ncContact').value);
    form.append('subject', document.getElementById('ncSubject').value);
    form.append('analysis_id', document.getElementById('ncAnalysisId').value || '0');
    form.append('message', document.getElementById('ncMessage').value);

    const res = await fetch(API, { method: 'POST', body: form });
    const data = await res.json();

    if (data.error) { alert(data.error); return; }

    hideNewConv();
    document.getElementById('newConvForm').reset();
    await loadConversations();
    openConversation(data.conversation_id);
}

// ========== الرجوع للقائمة (جوال) ==========
function backToList() {
    document.querySelector('.chat-layout').classList.remove('show-chat');
    clearInterval(refreshTimer);
    currentConvId = null;
}

// ========== أدوات مساعدة ==========
function escHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

function formatTime(ts) {
    if (!ts) return '';
    const d = new Date(ts);
    const now = new Date();
    const isToday = d.toDateString() === now.toDateString();
    if (isToday) return d.toLocaleTimeString('ar-SA', { hour: '2-digit', minute: '2-digit' });
    return d.toLocaleDateString('ar-SA', { month: 'short', day: 'numeric' }) + ' ' +
           d.toLocaleTimeString('ar-SA', { hour: '2-digit', minute: '2-digit' });
}

// Enter للإرسال
document.getElementById('msgInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// تحميل أولي
loadConversations();

// تحقق من وجود معرف تحليل في الرابط
const urlParams = new URLSearchParams(window.location.search);
const presetAnalysis = urlParams.get('analysis_id');
const presetDoctor = urlParams.get('doctor_id');
if (presetAnalysis || presetDoctor) {
    showNewConv();
    if (presetAnalysis) document.getElementById('ncAnalysisId').value = presetAnalysis;
}
</script>
</body>
</html>
