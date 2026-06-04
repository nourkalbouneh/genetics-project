<?php
// يتطلب $activePage, $userName, $userRole
?>
<!-- Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="app-sidebar" id="appSidebar">
    <button class="sidebar-close-btn" onclick="closeSidebar()" title="إغلاق">✕</button>
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">🧬</div>
        <div class="sidebar-logo-text">
            <div class="sidebar-logo-name">التنبؤ الجيني</div>
            <div class="sidebar-logo-sub">منصة الوراثة الطبية</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-section-label">القائمة الرئيسية</div>
        <a href="index.php" class="sidebar-item <?= ($activePage ?? '') === 'index' ? 'active' : '' ?>">
            <span class="si-icon">🔬</span><span class="si-label">تحليل جديد</span>
        </a>
        <a href="my-analyses.php" class="sidebar-item <?= ($activePage ?? '') === 'analyses' ? 'active' : '' ?>">
            <span class="si-icon">📋</span><span class="si-label">سجلاتي</span><span class="notif-badge" id="badgeNotes" style="display:none">0</span>
        </a>
        <a href="compare.php" class="sidebar-item <?= ($activePage ?? '') === 'compare' ? 'active' : '' ?>">
            <span class="si-icon">⚖️</span><span class="si-label">مقارنة تحليلات</span>
        </a>
        <a href="reverse-analysis.php" class="sidebar-item <?= ($activePage ?? '') === 'reverse' ? 'active' : '' ?>">
            <span class="si-icon">🔁</span><span class="si-label">الاستدلال العكسي</span>
        </a>
        <a href="dashboard.php" class="sidebar-item <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
            <span class="si-icon">📊</span><span class="si-label">لوحة التحكم</span>
        </a>
        <div class="sidebar-section-label" style="margin-top:.5rem">التواصل</div>
        <a href="chat.php" class="sidebar-item <?= ($activePage ?? '') === 'chat' ? 'active' : '' ?>">
            <span class="si-icon">💬</span><span class="si-label">المحادثات</span><span class="notif-badge" id="badgeChat" style="display:none">0</span>
        </a>
        <a href="appointments.php" class="sidebar-item <?= ($activePage ?? '') === 'appointments' ? 'active' : '' ?>">
            <span class="si-icon">📅</span><span class="si-label">المواعيد</span><span class="notif-badge" id="badgeAppt" style="display:none">0</span>
        </a>
        <?php if (Auth::isDoctorOnly()): ?>
        <a href="patients.php" class="sidebar-item <?= ($activePage ?? '') === 'patients' ? 'active' : '' ?>">
            <span class="si-icon">👨‍⚕️</span><span class="si-label">المرضى</span>
        </a>
        <a href="add_analysis.php" class="sidebar-item <?= ($activePage ?? '') === 'add_analysis' ? 'active' : '' ?>">
            <span class="si-icon">➕</span><span class="si-label">إضافة تحليل</span>
        </a>
        <?php endif; ?>
        <div class="sidebar-section-label" style="margin-top:.5rem">تعليمي</div>
        <a href="education.php" class="sidebar-item <?= ($activePage ?? '') === 'education' ? 'active' : '' ?>">
            <span class="si-icon">📚</span><span class="si-label">تعلّم الوراثة</span>
        </a>
        <div class="sidebar-section-label" style="margin-top:.5rem">المنصة</div>
        <a href="about.php" class="sidebar-item <?= ($activePage ?? '') === 'about' ? 'active' : '' ?>">
            <span class="si-icon">ℹ️</span><span class="si-label">عن المنصة</span>
        </a>
        <a href="contact.php" class="sidebar-item <?= ($activePage ?? '') === 'contact' ? 'active' : '' ?>">
            <span class="si-icon">✉️</span><span class="si-label">تواصل معنا</span>
        </a>
        <a href="complaints.php" class="sidebar-item <?= ($activePage ?? '') === 'complaints' ? 'active' : '' ?>">
            <span class="si-icon">📣</span><span class="si-label">الشكاوى</span>
        </a>
        <?php if (Auth::isAdmin()): ?>
        <div class="sidebar-section-label" style="margin-top:.5rem">الإدارة</div>
        <a href="admin.php" class="sidebar-item <?= ($activePage ?? '') === 'admin' ? 'active' : '' ?>">
            <span class="si-icon">⚙️</span><span class="si-label">إدارة المستخدمين</span>
        </a>
        <a href="admin.php#complaints" class="sidebar-item <?= ($activePage ?? '') === 'admin_complaints' ? 'active' : '' ?>">
            <span class="si-icon">📋</span><span class="si-label">إدارة الشكاوى</span>
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><?= mb_substr($userName ?? '؟', 0, 1) ?></div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= htmlspecialchars($userName ?? '') ?></div>
                <div class="sidebar-user-role"><?= match($userRole ?? '') { 'admin' => 'مسؤول', 'doctor' => 'طبيب', default => 'مستخدم' } ?></div>
            </div>
        </div>
        <a href="logout.php" class="sidebar-logout">خروج ↩</a>
    </div>
</aside>


<script>
function openSidebar() {
    document.getElementById('appSidebar').classList.add('sidebar-open');
    document.getElementById('sidebarOverlay').classList.add('sidebar-open');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('appSidebar').classList.remove('sidebar-open');
    document.getElementById('sidebarOverlay').classList.remove('sidebar-open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeSidebar();
});

// أضف زر القائمة + جرس الإشعارات في التوب بار
document.addEventListener('DOMContentLoaded', function() {
    // دعم كلا من navbar و app-topbar
    const topbar = document.querySelector('.navbar') || document.querySelector('.app-topbar');
    if (!topbar) return;

    if (topbar.classList.contains('navbar')) {
        // لا حاجة لتعيين gap للـ navbar
    } else {
        topbar.style.gap = '0.5rem';
    }

    const cur = window.location.pathname.split('/').pop();
    const navGroups = [
        { items: [
            { href:'index.php',            icon:'🔬', label:'تحليل جديد'              },
            { href:'my-analyses.php',      icon:'📋', label:'سجلاتي'                  },
            { href:'reverse-analysis.php', icon:'🔁', label:'استدلال عكسي'            },
            { href:'dashboard.php',        icon:'📊', label:'لوحة التحكم'             },
        ]},
        { divider: true },
        { items: [
            { href:'chat.php',             icon:'💬', label:'المحادثات'               },
            { href:'appointments.php',     icon:'📅', label:'المواعيد'               },
            <?php if (Auth::isDoctorOnly()): ?>
            { href:'patients.php',         icon:'🏥', label:'إدارة المرضى والتحليلات'},
            { href:'add_analysis.php',     icon:'➕', label:'إضافة تحليل جيني'      },
            <?php endif; ?>
        ]},
        { divider: true },
        { items: [
            { href:'education.php',        icon:'📚', label:'تعلّم الوراثة'           },
            { href:'family-tree.php',      icon:'🌳', label:'الشجرة الجينية'          },
            { href:'about.php',            icon:'ℹ️', label:'عن المنصة'              },
            { href:'contact.php',          icon:'✉️', label:'تواصل معنا'              },
            <?php if (Auth::isAdmin()): ?>
            { href:'admin.php',            icon:'⚙️', label:'الإدارة'                },
            <?php endif; ?>
        ]},
        { divider: true },
        { items: [
            { href:'profile.php',          icon:'👤', label:'ملفي الشخصي'            },
            { href:'logout.php',           icon:'↩️', label:'خروج'                   },
        ]},
    ];

    // زر القائمة
    const menuBtn = document.createElement('button');
    menuBtn.id = 'topbarMenuBtn';
    menuBtn.className = 'topbar-menu-btn';
    menuBtn.type = 'button';
    menuBtn.title = 'القائمة';
    menuBtn.innerHTML = `
        <div class="menu-hamburger">
            <span></span><span></span><span></span>
        </div>
        <span>القائمة</span>
    `;

    // القائمة المنسدلة
    const menuDd = document.createElement('div');
    menuDd.id = 'topbarMenuDd';
    menuDd.className = 'topbar-menu-dd';

    navGroups.forEach(group => {
        if (group.divider) {
            const hr = document.createElement('hr');
            hr.className = 'dd-divider';
            menuDd.appendChild(hr);
        } else {
            group.items.forEach(n => {
                const a = document.createElement('a');
                a.href = n.href;
                a.className = cur === n.href ? 'active' : '';
                a.innerHTML = `<span class="dd-icon">${n.icon}</span>${n.label}`;
                menuDd.appendChild(a);
            });
        }
    });

    menuBtn.appendChild(menuDd);

    menuBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        const isOpen = menuDd.classList.toggle('open');
        menuBtn.classList.toggle('is-open', isOpen);
    });
    document.addEventListener('click', function() {
        menuDd.classList.remove('open');
        menuBtn.classList.remove('is-open');
    });

    // === إضافة الأزرار في الموقع الصحيح ===
    const topbarLeft = topbar.querySelector('.topbar-left');
    const leftSection = topbar.querySelector('.left-section');
    const rightArea = topbar.querySelector('.app-topbar-right');

    // تحديد المكان الصحيح لإضافة القائمة
    let menuContainer = null;
    if (topbarLeft) {
        // للـ app-topbar مع topbar-left - أضف في topbar-left
        menuContainer = topbarLeft;
    } else if (leftSection) {
        // للـ navbar - أضف في left-section
        menuContainer = leftSection;
    } else if (rightArea) {
        // للـ app-topbar القديم - أضف في app-topbar-right
        menuContainer = rightArea;
    } else {
        topbar.insertBefore(menuBtn, topbar.firstChild);
    }

    if (menuContainer) {
        menuContainer.appendChild(menuBtn);
    }

    // === إضافة جرس الإشعارات في التوب بار ===
    const bellBtn = document.createElement('button');
    bellBtn.className = 'topbar-notif-bell';
    bellBtn.id = 'topbarBell';
    bellBtn.type = 'button';
    bellBtn.title = 'الإشعارات';
    bellBtn.innerHTML = '🔔<span class="topbar-notif-count" id="topbarNotifCount" style="display:none">0</span>';

    // تحديد المكان الصحيح لإضافة الجرس
    let bellContainer = null;
    if (topbarLeft) {
        // للـ app-topbar مع topbar-left - أضف في topbar-left
        bellContainer = topbarLeft;
    } else if (leftSection) {
        // للـ navbar - أضف في left-section
        bellContainer = leftSection;
    } else if (rightArea) {
        // للـ app-topbar القديم - أضف في app-topbar-right
        bellContainer = rightArea;
    } else {
        bellContainer = null;
    }

    if (bellContainer) {
        bellContainer.appendChild(bellBtn);
    } else {
        topbar.appendChild(bellBtn);
    }

    // عند الضغط على الجرس — أظهر قائمة منسدلة
    bellBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        const dd = document.getElementById('notifDropdown');
        dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
    });
    document.addEventListener('click', function() {
        const dd = document.getElementById('notifDropdown');
        if (dd) dd.style.display = 'none';
    });
});

// === نظام الإشعارات (مع تتبع "مرئي" عبر localStorage) ===
// مفاتيح localStorage:
//   apptSeenCount — عدد المواعيد المعلقة التي رآها المستخدم آخر مرة
//   chatSeenCount — عدد الرسائل غير المقروءة التي رآها آخر مرة

function getSeen(key) { return parseInt(localStorage.getItem(key) || '0', 10); }
function setSeen(key, val) { localStorage.setItem(key, String(val)); }

// إذا كان المستخدم في صفحة المواعيد/المحادثات → مسح الإشعارات فوراً
(function markSeenOnLoad() {
    const path = window.location.pathname;
    if (path.endsWith('appointments.php')) {
        // سنحدّث القيمة بعد أول fetch (لنعرف العدد الحالي)
        window.__markApptSeen = true;
    }
    if (path.endsWith('chat.php')) {
        window.__markChatSeen = true;
    }
    if (path.endsWith('my-analyses.php')) {
        window.__markNotesSeen = true;
    }
})();

function updateNotifications() {
    fetch('backend/notifications_api.php')
        .then(r => r.json())
        .then(data => {
            const rawMsgs  = data.unread_messages      || 0;
            const rawAppt  = data.pending_appointments || 0;
            const rawNotes = data.doctor_notes         || 0;

            // إذا كنا في الصفحة المعنية — اعتبر الكل مرئي
            if (window.__markApptSeen)  setSeen('apptSeenCount',  rawAppt);
            if (window.__markChatSeen)  setSeen('chatSeenCount',  rawMsgs);
            if (window.__markNotesSeen) setSeen('notesSeenCount', rawNotes);

            // عدد الإشعارات "الجديدة" = الحالي - آخر مرئي
            const newMsgs  = Math.max(0, rawMsgs  - getSeen('chatSeenCount'));
            const newAppt  = Math.max(0, rawAppt  - getSeen('apptSeenCount'));
            const newNotes = Math.max(0, rawNotes - getSeen('notesSeenCount'));

            // إعادة ضبط العدّاد إذا قلّ
            if (rawAppt  < getSeen('apptSeenCount'))  setSeen('apptSeenCount',  rawAppt);
            if (rawMsgs  < getSeen('chatSeenCount'))  setSeen('chatSeenCount',  rawMsgs);
            if (rawNotes < getSeen('notesSeenCount')) setSeen('notesSeenCount', rawNotes);

            const chatBadge  = document.getElementById('badgeChat');
            const apptBadge  = document.getElementById('badgeAppt');
            const notesBadge = document.getElementById('badgeNotes');
            const topbarCount = document.getElementById('topbarNotifCount');
            const total = newMsgs + newAppt + newNotes;

            // بادج المحادثات — يُظهر "الجديد" (بعد آخر زيارة)
            if (chatBadge) {
                if (newMsgs > 0) {
                    chatBadge.textContent = newMsgs;
                    chatBadge.style.display = 'inline-flex';
                } else {
                    chatBadge.style.display = 'none';
                }
            }

            // بادج المواعيد — يُظهر "الجديد" (بعد آخر زيارة)
            if (apptBadge) {
                if (newAppt > 0) {
                    apptBadge.textContent = newAppt;
                    apptBadge.style.display = 'inline-flex';
                } else {
                    apptBadge.style.display = 'none';
                }
            }

            // بادج ملاحظات الطبيب
            if (notesBadge) {
                if (newNotes > 0) {
                    notesBadge.textContent = newNotes;
                    notesBadge.style.display = 'inline-flex';
                } else {
                    notesBadge.style.display = 'none';
                }
            }

            // عدّاد الجرس العلوي
            if (topbarCount) {
                if (total > 0) {
                    topbarCount.textContent = total;
                    topbarCount.style.display = 'flex';
                } else {
                    topbarCount.style.display = 'none';
                }
            }

            const bell = document.getElementById('topbarBell');
            if (bell && total > 0) {
                bell.classList.add('has-notif');
                setTimeout(() => bell.classList.remove('has-notif'), 700);
            }

            updateNotifDropdown({ unread_messages: newMsgs, pending_appointments: newAppt, doctor_notes: newNotes });
        })
        .catch(() => {});
}

function updateNotifDropdown(data) {
    let dd = document.getElementById('notifDropdown');
    if (!dd) {
        dd = document.createElement('div');
        dd.id = 'notifDropdown';
        dd.className = 'notif-dropdown';
        dd.style.display = 'none';
        const bell = document.getElementById('topbarBell');
        if (bell) bell.appendChild(dd);
    }

    const items = [];
    if (data.unread_messages > 0) {
        items.push('<a href="chat.php" class="notif-dd-item notif-dd-chat"><span class="notif-dd-icon">💬</span><span class="notif-dd-text">' + data.unread_messages + ' رسالة جديدة</span></a>');
    }
    if (data.pending_appointments > 0) {
        const label = data.pending_appointments === 1 ? 'موعد جديد' : 'مواعيد جديدة';
        items.push('<a href="appointments.php?focus=new" class="notif-dd-item notif-dd-appt"><span class="notif-dd-icon">📅</span><span class="notif-dd-text">' + data.pending_appointments + ' ' + label + '</span></a>');
    }
    if (data.doctor_notes > 0) {
        const label = data.doctor_notes === 1 ? 'ملاحظة طبيب جديدة' : 'ملاحظات طبيب جديدة';
        items.push('<a href="my-analyses.php" class="notif-dd-item notif-dd-notes"><span class="notif-dd-icon">🩺</span><span class="notif-dd-text">' + data.doctor_notes + ' ' + label + '</span></a>');
    }

    if (items.length === 0) {
        dd.innerHTML = '<div class="notif-dd-empty">لا توجد إشعارات جديدة</div>';
    } else {
        dd.innerHTML = '<div class="notif-dd-header">الإشعارات</div>' + items.join('');
    }
}

// تحديث فوري + كل 15 ثانية
updateNotifications();
setInterval(updateNotifications, 15000);

// === Custom color-select dropdowns ===
const COLOR_MAPS = {
    eye:  {brown:'#6D4C41', hazel:'#A07515', green:'#2E7D32', blue:'#1565C0', gray:'#78909C', amber:'#E65100'},
    hair: {black:'#1A1A1A', brown:'#5D3A1A', dark_brown:'#2C1A0E', blonde:'#D4A843', red:'#B22222', gray:'#9E9E9E', white:'#E0E0E0'}
};
function initColorSelects(root) {
    (root || document).querySelectorAll('.color-select-wrap[data-type]:not([data-initialized])').forEach(wrap => {
        wrap.dataset.initialized = '1';
        const sel = wrap.querySelector('select');
        if (!sel) return;
        const colorMap = COLOR_MAPS[wrap.dataset.type] || COLOR_MAPS.eye;
        const options = Array.from(sel.options);
        let currentVal = sel.value || options[0]?.value;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'color-select-btn';

        const dd = document.createElement('div');
        dd.className = 'color-select-dropdown';

        function dotHtml(val) {
            const c = colorMap[val];
            return c ? `<span class="cs-dot" style="background:${c}"></span>` : '<span class="cs-dot" style="background:transparent;border-color:#ccc"></span>';
        }
        function renderBtn(val, label) {
            btn.innerHTML = `${dotHtml(val)}<span class="cs-text">${label}</span><span class="cs-arrow">▾</span>`;
        }

        options.forEach(opt => {
            const div = document.createElement('div');
            div.className = 'cs-option' + (opt.value === currentVal ? ' selected' : '');
            div.innerHTML = `${dotHtml(opt.value)}${opt.text}`;
            div.addEventListener('click', () => {
                currentVal = opt.value;
                sel.value = opt.value;
                renderBtn(opt.value, opt.text);
                dd.querySelectorAll('.cs-option').forEach(o => o.classList.remove('selected'));
                div.classList.add('selected');
                dd.classList.remove('open');
            });
            dd.appendChild(div);
        });

        const first = options.find(o => o.value === currentVal) || options[0];
        renderBtn(first?.value, first?.text);

        btn.addEventListener('click', e => {
            e.stopPropagation();
            const wasOpen = dd.classList.contains('open');
            document.querySelectorAll('.color-select-dropdown.open').forEach(d => d.classList.remove('open'));
            if (!wasOpen) dd.classList.add('open');
        });

        sel.style.display = 'none';
        wrap.appendChild(btn);
        wrap.appendChild(dd);
    });
}
document.addEventListener('click', () => {
    document.querySelectorAll('.color-select-dropdown.open').forEach(d => d.classList.remove('open'));
}, true);
document.addEventListener('DOMContentLoaded', () => initColorSelects());
</script>
