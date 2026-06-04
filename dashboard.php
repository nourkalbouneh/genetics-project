<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');
$userName   = Auth::name();
$userRole   = Auth::role();
$canSeeAll  = Auth::canSeeAll();
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">📊 لوحة التحكم</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main">

            <?php if (!$canSeeAll): ?>
            <div class="role-notice">
                ℹ️ أنت مسجّل كـ <strong>مستخدم عادي</strong> — تظهر هنا سجلاتك الخاصة فقط. للاطلاع على جميع السجلات تواصل مع الطبيب أو المسؤول.
            </div>
            <?php else: ?>
            <div class="role-notice doctor-notice">
                ✅ أنت مسجّل كـ <strong><?= $userRole === 'admin' ? 'مسؤول (Admin)' : 'طبيب' ?></strong> — تظهر هنا جميع سجلات المنصة.
            </div>
            <?php endif; ?>

            <div class="page-header">
                <h2>📊 لوحة التحكم</h2>
                <a href="index.php" class="btn-new">تحليل جديد</a>
            </div>

            <!-- بطاقات الإحصاء السريع -->
            <div class="stats-row" id="statsRow">
                <div class="stat-card blue"><div class="num" id="totalCount">...</div><div class="lbl">إجمالي التحليلات</div></div>
                <div class="stat-card green"><div class="num" id="lowRiskCount">...</div><div class="lbl">خطر منخفض</div></div>
                <div class="stat-card orange"><div class="num" id="medRiskCount">...</div><div class="lbl">خطر متوسط</div></div>
                <div class="stat-card red"><div class="num" id="highRiskCount">...</div><div class="lbl">خطر مرتفع</div></div>
            </div>

            <!-- الرسوم البيانية -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>توزيع مستوى الخطر الجيني</h3>
                    <div class="chart-wrap"><canvas id="riskChart"></canvas></div>
                </div>
                <div class="chart-card">
                    <h3>خطر الثلاسيميا وفقر الدم المنجلي</h3>
                    <div class="chart-wrap"><canvas id="diseaseChart"></canvas></div>
                </div>
                <div class="chart-card">
                    <h3>التوافق الجيني</h3>
                    <div class="chart-wrap"><canvas id="compatibilityChart"></canvas></div>
                </div>
                <div class="chart-card">
                    <h3>الحالات حسب الدولة</h3>
                    <div class="chart-wrap"><canvas id="regionChart"></canvas></div>
                </div>
            </div>

            <!-- جدول أحدث النتائج -->
            <div class="table-card">
                <div class="table-toolbar">
                    <h3 class="table-toolbar-title">📋 أحدث نتائج التحليل</h3>
                    <div class="table-toolbar-actions">
                        <div class="search-wrap">
                            <span class="search-icon">🔍</span>
                            <input type="text" id="searchInput" placeholder="بحث بالدولة أو فصيلة الدم...">
                        </div>
                        <select id="riskFilter" class="role-select">
                            <option value="">كل المستويات</option>
                            <option value="منخفض">منخفض</option>
                            <option value="متوسط">متوسط</option>
                            <option value="مرتفع">مرتفع</option>
                        </select>
                        <button onclick="refreshTable()" class="btn-sm save">تحديث</button>
                    </div>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>التاريخ</th>
                                <th>الدولة</th>
                                <th>الخطر الجيني</th>
                                <th>الثلاسيميا</th>
                                <th>فقر الدم المنجلي</th>
                                <th>التوافق</th>
                                <th>فصيلة الدم (أب/أم)</th>
                                <th>التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody id="resultsTable">
                            <tr><td colspan="9" class="loading">جاري التحميل...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="tablePager" class="table-pager"></div>
            </div>

        </main>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة © <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a> &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a></footer>
    </div>
</div>

<script>
const API = 'backend/get_results.php';
const CAN_SEE_ALL = <?= $canSeeAll ? 'true' : 'false' ?>;

function riskBadge(risk) {
    if (!risk) return '<span class="badge badge-low">غير محدد</span>';
    if (risk.includes('مرتفع'))  return `<span class="badge badge-high">${risk}</span>`;
    if (risk.includes('متوسط')) return `<span class="badge badge-medium">${risk}</span>`;
    return `<span class="badge badge-low">${risk}</span>`;
}

async function loadStats() {
    const res  = await fetch(API + '?type=stats');
    const data = await res.json();

    document.getElementById('totalCount').textContent = data.total ?? 0;

    let low = 0, med = 0, high = 0;
    (data.risk_counts || []).forEach(row => {
        const r = row.genetic_risk || '';
        if (r.includes('مرتفع'))       high += parseInt(row.count);
        else if (r.includes('متوسط')) med  += parseInt(row.count);
        else                           low  += parseInt(row.count);
    });
    document.getElementById('lowRiskCount').textContent  = low;
    document.getElementById('medRiskCount').textContent  = med;
    document.getElementById('highRiskCount').textContent = high;

    // Distinct chart palette (more separable colors while staying earthy)
    const PALETTE = {
        ink:     '#15130f',
        gold:    '#b89968',
        goldDk:  '#9a7d4f',
        sage:    '#5f8f6b',
        terra:   '#b8593f',
        ochre:   '#d49a52',
        steel:   '#4a6f8a',
        neutral: '#a39d93',
    };
    const CHART_SET = [PALETTE.sage, PALETTE.ochre, PALETTE.terra, PALETTE.neutral];
    // Chart.js global defaults — bigger font for readability
    Chart.defaults.font.family = 'Cairo, Tahoma, sans-serif';
    Chart.defaults.font.size = 13;
    Chart.defaults.color = '#3a352d';
    Chart.defaults.borderColor = 'rgba(21,19,15,.06)';
    Chart.defaults.plugins.tooltip.backgroundColor = '#15130f';
    Chart.defaults.plugins.tooltip.titleFont = { family: 'Cairo, Tahoma, sans-serif', weight: '700', size: 13 };
    Chart.defaults.plugins.tooltip.bodyFont  = { family: 'Cairo, Tahoma, sans-serif', size: 12 };
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.responsive = true;
    Chart.defaults.maintainAspectRatio = false;

    const riskLabels = (data.risk_counts || []).map(r => r.genetic_risk || 'غير محدد');
    const riskData   = (data.risk_counts || []).map(r => parseInt(r.count));
    new Chart(document.getElementById('riskChart'), {
        type: 'doughnut',
        data: {
            labels: riskLabels,
            datasets: [{
                data: riskData,
                backgroundColor: [PALETTE.sage, PALETTE.ochre, PALETTE.terra, PALETTE.neutral],
                borderColor: '#fff',
                borderWidth: 4,
                hoverOffset: 8,
            }]
        },
        options: {
            cutout: '64%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 16, usePointStyle: true, pointStyle: 'circle', font: { size: 12, weight: '600' } }
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const total = ctx.dataset.data.reduce((a,b) => a+b, 0);
                            const pct = total ? Math.round(ctx.raw / total * 100) : 0;
                            return `${ctx.label}: ${ctx.raw} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });

    const thaLabels = (data.thalassemia_counts || []).map(r => 'ثلاسيميا: ' + (r.thalassemia_risk || 'غير محدد'));
    const thaData   = (data.thalassemia_counts || []).map(r => parseInt(r.count));
    const sicLabels = (data.sickle_cell_counts || []).map(r => 'منجلي: '  + (r.sickle_cell_risk || 'غير محدد'));
    const sicData   = (data.sickle_cell_counts || []).map(r => parseInt(r.count));
    // Thalassemia = sage, Sickle = terracotta (clearly different)
    const diseaseBg = [...thaData.map(() => PALETTE.sage), ...sicData.map(() => PALETTE.terra)];
    new Chart(document.getElementById('diseaseChart'), {
        type: 'bar',
        data: {
            labels: [...thaLabels, ...sicLabels],
            datasets: [{
                label: 'عدد الحالات',
                data: [...thaData, ...sicData],
                backgroundColor: diseaseBg,
                borderRadius: 8,
                maxBarThickness: 22,
            }]
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 12 } }, grid: { color: 'rgba(21,19,15,.05)' } },
                y: { grid: { display: false }, ticks: { font: { size: 12, weight: '600' } } }
            }
        }
    });

    const compLabels = (data.compatibility_counts || []).map(r => r.compatibility || 'غير محدد');
    const compData   = (data.compatibility_counts || []).map(r => parseInt(r.count));
    new Chart(document.getElementById('compatibilityChart'), {
        type: 'pie',
        data: {
            labels: compLabels,
            datasets: [{
                data: compData,
                backgroundColor: [PALETTE.sage, PALETTE.steel, PALETTE.ochre, PALETTE.terra],
                borderColor: '#fff',
                borderWidth: 4,
                hoverOffset: 8,
            }]
        },
        options: {
            plugins: {
                legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, pointStyle: 'circle', font: { size: 12, weight: '600' } } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const total = ctx.dataset.data.reduce((a,b) => a+b, 0);
                            const pct = total ? Math.round(ctx.raw / total * 100) : 0;
                            return `${ctx.label}: ${ctx.raw} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });

    const regLabels = (data.region_counts || []).map(r => r.region || 'غير محدد');
    const regData   = (data.region_counts || []).map(r => parseInt(r.count));
    new Chart(document.getElementById('regionChart'), {
        type: 'bar',
        data: {
            labels: regLabels,
            datasets: [{
                label: 'عدد الحالات',
                data: regData,
                backgroundColor: PALETTE.goldDk,
                hoverBackgroundColor: PALETTE.ink,
                borderRadius: 8,
                maxBarThickness: 36,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 12 } }, grid: { color: 'rgba(21,19,15,.05)' } },
                x: { grid: { display: false }, ticks: { font: { size: 12, weight: '600' } } }
            }
        }
    });

}

let allRows = [];
const PAGE_SIZE = 10;
let currentPage = 1;

async function loadTable() {
    const res  = await fetch(API + '?type=all');
    allRows = await res.json();
    if (!Array.isArray(allRows)) allRows = [];
    renderTable();
}

function refreshTable() { loadTable(); }

function renderTable() {
    const search = document.getElementById('searchInput').value.trim().toLowerCase();
    const riskF  = document.getElementById('riskFilter').value;

    let filtered = allRows.filter(r => {
        const matchSearch = !search ||
            (r.region || '').toLowerCase().includes(search) ||
            (r.father_blood_type || '').toLowerCase().includes(search) ||
            (r.mother_blood_type || '').toLowerCase().includes(search);
        const matchRisk = !riskF || (r.genetic_risk || '').includes(riskF);
        return matchSearch && matchRisk;
    });

    const total = filtered.length;
    const pages = Math.ceil(total / PAGE_SIZE) || 1;
    if (currentPage > pages) currentPage = 1;

    const start = (currentPage - 1) * PAGE_SIZE;
    const page  = filtered.slice(start, start + PAGE_SIZE);

    const tbody = document.getElementById('resultsTable');
    if (page.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;color:#94a3b8;">لا توجد نتائج</td></tr>';
        document.getElementById('tablePager').textContent = '';
        return;
    }

    tbody.innerHTML = page.map((r, i) => `
        <tr>
            <td style="color:var(--ink-500);font-weight:600;">${start + i + 1}</td>
            <td style="font-size:.85rem;color:var(--ink-700);">${(r.created_at || '').slice(0, 16)}</td>
            <td>${r.region || '<span style="color:var(--ink-400)">—</span>'}</td>
            <td>${riskBadge(r.genetic_risk)}</td>
            <td style="font-size:.82rem;">${r.thalassemia_risk || '—'}</td>
            <td style="font-size:.82rem;">${r.sickle_cell_risk || '—'}</td>
            <td style="font-size:.82rem;">${r.compatibility || '—'}</td>
            <td style="font-weight:700;">${r.father_blood_type || '?'} / ${r.mother_blood_type || '?'}</td>
            <td><a href="result.php?id=${r.id}" class="btn-view-sm">عرض ←</a></td>
        </tr>
    `).join('');

    let pager = `<span class="pager-info">صفحة <strong>${currentPage}</strong> من <strong>${pages}</strong> — إجمالي ${total} نتيجة</span>`;
    pager += `<span class="pager-nav">`;
    if (currentPage > 1) pager += `<a href="#" onclick="changePage(${currentPage-1});return false;">◀ السابق</a>`;
    if (currentPage < pages) pager += `<a href="#" onclick="changePage(${currentPage+1});return false;">التالي ▶</a>`;
    pager += `</span>`;
    document.getElementById('tablePager').innerHTML = pager;
}

function changePage(p) { currentPage = p; renderTable(); }

document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; renderTable(); });
document.getElementById('riskFilter').addEventListener('change', () => { currentPage = 1; renderTable(); });

loadStats();
loadTable();
</script>
</body>
</html>
