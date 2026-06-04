<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'appointments';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المواعيد — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/appointments.css">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<header class="app-topbar">
    <div class="app-topbar-title">📅 المواعيد والاستشارات</div>
    <div class="app-topbar-right">
        <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
    </div>
    <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
</header>

<main class="appt-page">
    <!-- إحصائيات سريعة -->
    <div class="appt-stats" id="apptStats"></div>

    <!-- أزرار التحكم -->
    <div class="appt-toolbar">
        <div class="appt-tabs">
            <button class="appt-tab active" data-filter="all" onclick="filterAppts('all', this)">الكل</button>
            <button class="appt-tab" data-filter="pending" onclick="filterAppts('pending', this)">قيد الانتظار</button>
            <button class="appt-tab" data-filter="confirmed" onclick="filterAppts('confirmed', this)">مؤكدة</button>
            <button class="appt-tab" data-filter="completed" onclick="filterAppts('completed', this)">مكتملة</button>
            <button class="appt-tab" data-filter="cancelled" onclick="filterAppts('cancelled', this)">ملغاة</button>
        </div>
        <button class="btn-new-appt" onclick="showNewAppt()">+ حجز موعد جديد</button>
    </div>
    <!-- فلتر نطاق التاريخ -->
    <div class="appt-date-filter">
        <label>من:</label>
        <input type="date" id="filterDateFrom" onchange="renderAppointments()">
        <label>إلى:</label>
        <input type="date" id="filterDateTo" onchange="renderAppointments()">
        <button class="btn-clear-dates" onclick="clearDateFilter()">✕ مسح</button>
    </div>

    <!-- قائمة المواعيد -->
    <div class="appt-list" id="apptList">
        <div class="loading-placeholder">جارٍ التحميل...</div>
    </div>
</main>

<!-- نافذة حجز موعد جديد -->
<div class="modal-overlay" id="newApptModal" style="display:none">
    <div class="modal-box">
        <div class="modal-header">
            <h3>حجز موعد جديد</h3>
            <button class="modal-close" onclick="hideNewAppt()">✕</button>
        </div>
        <form id="newApptForm" onsubmit="return createAppointment(event)">
            <div class="form-group">
                <label><?= Auth::isDoctor() ? 'المريض' : 'الطبيب' ?></label>
                <select id="apContact" required onchange="onDoctorDateChange()">
                    <option value=""><?= Auth::isDoctor() ? 'اختر المريض...' : 'اختر الطبيب...' ?></option>
                </select>
            </div>
            <div class="form-group">
                <label>التاريخ</label>
                <input type="date" id="apDate" required onchange="onDoctorDateChange()">
            </div>
            <div class="form-group">
                <label>الوقت</label>
                <select id="apTime" required>
                    <option value="">اختر الطبيب والتاريخ أولاً</option>
                </select>
            </div>
            <div class="form-group">
                <label>سبب الاستشارة</label>
                <textarea id="apReason" rows="3" placeholder="صِف سبب طلب الاستشارة..."></textarea>
            </div>
            <input type="hidden" id="apAnalysisId" value="">
            <button type="submit" class="btn-submit-modal">حجز الموعد</button>
        </form>
    </div>
</div>

<!-- نافذة تقييم الطبيب -->
<div class="modal-overlay" id="ratingModal" style="display:none">
    <div class="modal-box" style="max-width:420px;">
        <div class="modal-header">
            <h3>⭐ تقييم الطبيب</h3>
            <button class="modal-close" onclick="closeRatingModal()">✕</button>
        </div>
        <div style="padding:1rem 0;">
            <p id="ratingDoctorName" style="font-weight:700;color:#1e293b;margin-bottom:.8rem;font-size:1rem;"></p>
            <div id="starRow" style="display:flex;gap:.4rem;justify-content:center;margin-bottom:1rem;font-size:2rem;cursor:pointer;">
                <span class="star" data-v="1">☆</span>
                <span class="star" data-v="2">☆</span>
                <span class="star" data-v="3">☆</span>
                <span class="star" data-v="4">☆</span>
                <span class="star" data-v="5">☆</span>
            </div>
            <div class="form-group">
                <label>تعليق (اختياري)</label>
                <textarea id="ratingComment" rows="3" placeholder="شاركنا تجربتك مع هذا الطبيب..."></textarea>
            </div>
            <div id="ratingErr" style="display:none;background:#fee2e2;color:#7f1d1d;border-radius:8px;padding:.5rem .8rem;font-size:.85rem;margin-bottom:.5rem;"></div>
            <div id="ratingOk"  style="display:none;background:#d1fae5;color:#065f46;border-radius:8px;padding:.5rem .8rem;font-size:.85rem;margin-bottom:.5rem;"></div>
            <input type="hidden" id="ratingApptId">
            <input type="hidden" id="ratingDoctorId">
            <button onclick="submitRating()" style="width:100%;padding:.75rem;background:#7c3aed;color:#fff;border:none;border-radius:12px;font-size:.95rem;font-weight:700;font-family:inherit;cursor:pointer;margin-top:.5rem;">إرسال التقييم ⭐</button>
        </div>
    </div>
</div>

<script>
const API = 'backend/appointments_api.php';
const CHAT_API = 'backend/chat_api.php';
const RATINGS_API = 'backend/ratings_api.php';
const isDoctor = <?= Auth::isDoctor() ? 'true' : 'false' ?>;
const myId = <?= Auth::id() ?>;
let allAppointments = [];
let currentFilter = 'all';
let selectedRating = 0;

// ========== تحميل المواعيد ==========
async function loadAppointments() {
    const res = await fetch(API + '?action=list');
    const data = await res.json();
    allAppointments = data.appointments || [];
    renderStats();
    renderAppointments();
}

// ========== إحصائيات ==========
function renderStats() {
    const pending   = allAppointments.filter(a => a.status === 'pending').length;
    const confirmed = allAppointments.filter(a => a.status === 'confirmed').length;
    const completed = allAppointments.filter(a => a.status === 'completed').length;
    const total     = allAppointments.length;

    document.getElementById('apptStats').innerHTML = `
        <div class="stat-card stat-total"><div class="stat-num">${total}</div><div class="stat-label">إجمالي المواعيد</div></div>
        <div class="stat-card stat-pending"><div class="stat-num">${pending}</div><div class="stat-label">قيد الانتظار</div></div>
        <div class="stat-card stat-confirmed"><div class="stat-num">${confirmed}</div><div class="stat-label">مؤكدة</div></div>
        <div class="stat-card stat-completed"><div class="stat-num">${completed}</div><div class="stat-label">مكتملة</div></div>
    `;
}

// ========== عرض المواعيد ==========
function renderAppointments() {
    const dateFrom = document.getElementById('filterDateFrom')?.value || '';
    const dateTo   = document.getElementById('filterDateTo')?.value || '';

    let filtered = currentFilter === 'all' ? allAppointments : allAppointments.filter(a => a.status === currentFilter);
    if (dateFrom) filtered = filtered.filter(a => a.appointment_date >= dateFrom);
    if (dateTo)   filtered = filtered.filter(a => a.appointment_date <= dateTo);
    const container = document.getElementById('apptList');

    if (filtered.length === 0) {
        container.innerHTML = '<div class="appt-empty"><div class="appt-empty-icon">📅</div><p>لا توجد مواعيد</p></div>';
        return;
    }

    container.innerHTML = filtered.map(a => {
        const statusMap = {
            pending:   { label: 'قيد الانتظار', cls: 'status-pending',   icon: '⏳' },
            confirmed: { label: 'مؤكد',         cls: 'status-confirmed', icon: '✅' },
            completed: { label: 'مكتمل',        cls: 'status-completed', icon: '🏁' },
            cancelled: { label: 'ملغى',         cls: 'status-cancelled', icon: '❌' }
        };
        const st = statusMap[a.status] || statusMap.pending;
        const dateStr = new Date(a.appointment_date).toLocaleDateString('ar-SA', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        const timeStr = a.appointment_time.substring(0, 5);
        const otherName = isDoctor ? a.patient_name : a.doctor_name;
        const otherLabel = isDoctor ? 'المريض' : 'الطبيب';

        let actions = '';
        if (a.status === 'pending' && isDoctor) {
            actions = `<button class="btn-appt-action btn-confirm" onclick="updateStatus(${a.id},'confirmed')">تأكيد</button>
                       <button class="btn-appt-action btn-cancel" onclick="updateStatus(${a.id},'cancelled')">رفض</button>`;
        } else if (a.status === 'pending' && !isDoctor) {
            actions = `<button class="btn-appt-action btn-cancel" onclick="updateStatus(${a.id},'cancelled')">إلغاء</button>`;
        } else if (a.status === 'confirmed' && isDoctor) {
            actions = `<button class="btn-appt-action btn-complete" onclick="updateStatus(${a.id},'completed')">مكتمل</button>
                       <button class="btn-appt-action btn-cancel" onclick="updateStatus(${a.id},'cancelled')">إلغاء</button>`;
        } else if (a.status === 'completed' && !isDoctor) {
            actions = `<button class="btn-appt-action btn-rate" onclick="openRatingModal(${a.id}, ${a.doctor_id ?? 0}, '${(a.doctor_name||'').replace(/'/g,"\\'")}')">⭐ تقييم الطبيب</button>`;
        }

        const needsAction = (a.status === 'pending' && isDoctor);
        const cardCls = needsAction ? 'appt-card appt-card-attention' : 'appt-card';
        const ribbon = needsAction ? '<span class="appt-ribbon">🔔 جديد</span>' : '';

        return `<div class="${cardCls}" data-appt-id="${a.id}" data-status="${a.status}">
            ${ribbon}
            <div class="appt-card-right">
                <div class="appt-date-box">
                    <span class="appt-day">${new Date(a.appointment_date).getDate()}</span>
                    <span class="appt-month">${new Date(a.appointment_date).toLocaleDateString('ar-SA', { month: 'short' })}</span>
                </div>
            </div>
            <div class="appt-card-body">
                <div class="appt-card-top">
                    <span class="appt-status ${st.cls}">${st.icon} ${st.label}</span>
                    <span class="appt-time-badge">${timeStr}</span>
                </div>
                <div class="appt-card-info">
                    <span class="appt-other">${otherLabel}: <strong>${escHtml(otherName)}</strong></span>
                    <span class="appt-full-date">${dateStr}</span>
                </div>
                ${a.reason ? `<div class="appt-reason">${escHtml(a.reason)}</div>` : ''}
                <div class="appt-card-actions">${actions}</div>
            </div>
        </div>`;
    }).join('');

    // إذا قدم المستخدم من إشعار — اظهر شعار "الجديد" + scroll تلقائي
    if (new URLSearchParams(window.location.search).get('focus') === 'new') {
        const first = container.querySelector('.appt-card-attention');
        if (first) {
            setTimeout(() => {
                first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                first.classList.add('appt-card-pulse');
                setTimeout(() => first.classList.remove('appt-card-pulse'), 3000);
            }, 150);
        }
    }
}

// ========== مسح فلتر التاريخ ==========
function clearDateFilter() {
    document.getElementById('filterDateFrom').value = '';
    document.getElementById('filterDateTo').value = '';
    renderAppointments();
}

// ========== تصفية ==========
function filterAppts(filter, btn) {
    currentFilter = filter;
    document.querySelectorAll('.appt-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    renderAppointments();
}

// ========== تحديث حالة الموعد ==========
async function updateStatus(id, status) {
    const labels = { confirmed: 'تأكيد', cancelled: 'إلغاء', completed: 'إكمال' };
    if (!confirm(`هل تريد ${labels[status]} هذا الموعد؟`)) return;

    const form = new FormData();
    form.append('action', 'update_status');
    form.append('appointment_id', id);
    form.append('status', status);

    const res = await fetch(API, { method: 'POST', body: form });
    const data = await res.json();
    if (data.error) { alert(data.error); return; }
    loadAppointments();
}

// ========== حجز موعد جديد ==========
function showNewAppt() {
    document.getElementById('newApptModal').style.display = 'flex';
    loadContacts();
    // تحديد الحد الأدنى للتاريخ = اليوم
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('apDate').min = today;
}
function hideNewAppt() {
    document.getElementById('newApptModal').style.display = 'none';
}

async function loadContacts() {
    const res = await fetch(CHAT_API + '?action=get_doctors');
    const data = await res.json();
    const sel = document.getElementById('apContact');
    const placeholder = isDoctor ? 'اختر المريض...' : 'اختر الطبيب...';
    sel.innerHTML = `<option value="">${placeholder}</option>`;
    (data.contacts || []).forEach(d => {
        sel.innerHTML += `<option value="${d.id}">${escHtml(d.name)}</option>`;
    });
}

async function onDoctorDateChange() {
    const contactId = document.getElementById('apContact').value;
    const date = document.getElementById('apDate').value;
    const timeSel = document.getElementById('apTime');
    const placeholder = isDoctor ? 'اختر المريض والتاريخ أولاً' : 'اختر الطبيب والتاريخ أولاً';

    if (!contactId || !date) {
        timeSel.innerHTML = `<option value="">${placeholder}</option>`;
        return;
    }

    // الأوقات المتاحة تعتمد على جدول الطبيب
    const doctorId = isDoctor ? myId : contactId;
    const res = await fetch(API + `?action=available_times&doctor_id=${doctorId}&date=${date}`);
    const data = await res.json();

    if (!data.available || data.available.length === 0) {
        timeSel.innerHTML = '<option value="">لا توجد أوقات متاحة في هذا اليوم</option>';
        return;
    }

    timeSel.innerHTML = '<option value="">اختر الوقت...</option>';
    data.available.forEach(t => {
        const display = t.substring(0, 5);
        timeSel.innerHTML += `<option value="${t}">${display}</option>`;
    });
}

async function createAppointment(e) {
    e.preventDefault();
    const form = new FormData();
    form.append('action', 'create');
    form.append('other_id', document.getElementById('apContact').value);
    form.append('appointment_date', document.getElementById('apDate').value);
    form.append('appointment_time', document.getElementById('apTime').value);
    form.append('reason', document.getElementById('apReason').value);
    form.append('analysis_id', document.getElementById('apAnalysisId').value || '0');

    const res = await fetch(API, { method: 'POST', body: form });
    const data = await res.json();
    if (data.error) { alert(data.error); return; }

    hideNewAppt();
    document.getElementById('newApptForm').reset();
    loadAppointments();
}

// ========== تقييم الطبيب ==========
function openRatingModal(apptId, doctorId, doctorName) {
    selectedRating = 0;
    document.getElementById('ratingApptId').value   = apptId;
    document.getElementById('ratingDoctorId').value = doctorId;
    document.getElementById('ratingDoctorName').textContent = 'الطبيب: ' + doctorName;
    document.getElementById('ratingComment').value  = '';
    document.getElementById('ratingErr').style.display = 'none';
    document.getElementById('ratingOk').style.display  = 'none';
    updateStars(0);
    document.getElementById('ratingModal').style.display = 'flex';

    // تحقق من تقييم سابق
    fetch(RATINGS_API + `?action=my_rating&appointment_id=${apptId}`)
        .then(r => r.json())
        .then(data => {
            if (data.rating > 0) {
                selectedRating = data.rating;
                updateStars(data.rating);
                document.getElementById('ratingComment').value = data.comment || '';
            }
        }).catch(() => {});
}
function closeRatingModal() { document.getElementById('ratingModal').style.display = 'none'; }

function updateStars(val) {
    document.querySelectorAll('#starRow .star').forEach((s, i) => {
        s.textContent = i < val ? '⭐' : '☆';
    });
}

document.querySelectorAll('#starRow .star').forEach(s => {
    s.addEventListener('click', () => {
        selectedRating = parseInt(s.dataset.v);
        updateStars(selectedRating);
    });
    s.addEventListener('mouseover', () => updateStars(parseInt(s.dataset.v)));
    s.addEventListener('mouseout',  () => updateStars(selectedRating));
});

async function submitRating() {
    const errEl = document.getElementById('ratingErr');
    const okEl  = document.getElementById('ratingOk');
    errEl.style.display = 'none'; okEl.style.display = 'none';
    if (!selectedRating) { errEl.textContent = 'يرجى اختيار عدد النجوم.'; errEl.style.display = 'block'; return; }
    const fd = new FormData();
    fd.append('action',         'submit');
    fd.append('doctor_id',      document.getElementById('ratingDoctorId').value);
    fd.append('appointment_id', document.getElementById('ratingApptId').value);
    fd.append('rating',         selectedRating);
    fd.append('comment',        document.getElementById('ratingComment').value);
    const res = await fetch(RATINGS_API, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.error) { errEl.textContent = data.error; errEl.style.display = 'block'; }
    else { okEl.textContent = 'شكراً على تقييمك!'; okEl.style.display = 'block'; setTimeout(closeRatingModal, 1800); }
}

// ========== أدوات مساعدة ==========
function escHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

// تحميل أولي
loadAppointments();

// التحقق من معاملات الرابط
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('new') === '1') showNewAppt();
if (urlParams.get('analysis_id')) document.getElementById('apAnalysisId').value = urlParams.get('analysis_id');
</script>
</body>
</html>
