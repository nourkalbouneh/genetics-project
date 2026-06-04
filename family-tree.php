<?php
require_once 'backend/Auth.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');
$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'family-tree';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الشجرة الجينية العائلية — التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <style>
        *{box-sizing:border-box;}

        .ft-page{max-width:1500px;margin:0 auto;padding:2rem 1.2rem;}

        /* Hero */
        .ft-hero{
            background:linear-gradient(135deg,#fef3c7,#fde68a);
            border-radius:20px;padding:1.8rem 2.2rem;
            border:1px solid #fbbf24;margin-bottom:1.5rem;
        }
        .ft-hero h1{margin:0 0 .3rem;font-size:1.5rem;color:#78350f;}
        .ft-hero p{margin:0;color:#92400e;font-size:.9rem;}

        /* Toolbar */
        .ft-toolbar{display:flex;gap:.7rem;flex-wrap:wrap;margin-bottom:1.2rem;align-items:center;}
        .ft-btn{
            padding:.55rem 1.1rem;border-radius:10px;
            border:1.5px solid #d1dae9;background:#fff;
            font-family:inherit;font-size:.88rem;font-weight:600;
            cursor:pointer;color:#374151;transition:all .2s;
        }
        .ft-btn:hover{border-color:#7c3aed;color:#7c3aed;}
        .ft-btn.primary{background:#7c3aed;color:#fff;border-color:#7c3aed;}
        .ft-btn.primary:hover{background:#6d28d9;}
        .ft-btn.danger{color:#ef4444;border-color:#fca5a5;}
        .ft-btn.danger:hover{background:#fee2e2;}

        /* Legend */
        .ft-legend{
            display:flex;flex-wrap:wrap;gap:1.5rem;
            margin-bottom:1.2rem;padding:1rem 1.5rem;
            background:#f8f9fb;border-radius:14px;border:1px solid #e2e8f0;
        }
        .leg{display:flex;align-items:center;gap:.5rem;font-size:.83rem;color:#475569;}
        .leg-dot{width:14px;height:14px;border-radius:50%;flex-shrink:0;}

        /* ─── PEDIGREE CANVAS ─── */
        .pedigree-scroll{
            background:#fff;border:1px solid #d1dae9;border-radius:20px;
            overflow:auto;position:relative;
            min-height:520px;
            box-shadow:0 2px 12px rgba(0,0,0,.07);
        }
        #pedigreeCanvas{
            position:relative;
            /* width/height set by JS */
        }
        #pedigreeSvg{
            position:absolute;top:0;left:0;
            width:100%;height:100%;
            pointer-events:none;overflow:visible;
        }

        /* ─── NODE ─── */
        .pg-node{
            position:absolute;
            display:flex;flex-direction:column;align-items:center;
            cursor:pointer;
            transition:transform .18s;
            z-index:2;
        }
        .pg-node:hover{transform:translateY(-4px);}

        .pg-card{
            width:130px;
            background:linear-gradient(135deg,#fff,#f9fafb);
            border:2px solid #e2e8f0;border-radius:14px;
            padding:.9rem .7rem .7rem;
            text-align:center;
            position:relative;
            box-shadow:0 2px 8px rgba(0,0,0,.06);
            transition:border-color .2s,box-shadow .2s;
        }
        .pg-node:hover .pg-card{border-color:#7c3aed;box-shadow:0 6px 20px rgba(124,58,237,.15);}

        .pg-icon{font-size:2.2rem;line-height:1;display:block;margin-bottom:.3rem;}
        .pg-name{font-size:.82rem;font-weight:700;color:#1e293b;word-break:break-word;min-height:1em;}
        .pg-role{font-size:.7rem;color:#64748b;margin-top:.2rem;}
        .pg-disease{font-size:.7rem;color:#ef4444;font-weight:600;margin-top:.2rem;}

        /* Status dot */
        .pg-status{
            position:absolute;bottom:6px;right:6px;
            width:15px;height:15px;border-radius:50%;
            border:2.5px solid #fff;
            box-shadow:0 1px 4px rgba(0,0,0,.15);
        }
        .s-normal{background:#22c55e;}
        .s-carrier{background:#f59e0b;}
        .s-affected{background:#ef4444;}

        /* Corrected node highlight */
        .pg-node.corrected .pg-card{
            border-color:#f59e0b !important;
            box-shadow:0 0 0 3px rgba(245,158,11,.25), 0 4px 14px rgba(245,158,11,.2) !important;
            animation:pulse-correction 1.8s ease-in-out 3;
        }
        @keyframes pulse-correction{
            0%,100%{box-shadow:0 0 0 3px rgba(245,158,11,.25);}
            50%     {box-shadow:0 0 0 7px rgba(245,158,11,.45);}
        }
        .correction-badge{
            position:absolute;top:-8px;left:50%;transform:translateX(-50%);
            background:#f59e0b;color:#fff;font-size:.6rem;font-weight:700;
            padding:.15rem .45rem;border-radius:20px;white-space:nowrap;z-index:10;
        }

        /* Consistency report banner */
        .consistency-banner{
            margin-bottom:1rem;padding:1rem 1.2rem;border-radius:14px;
            border:1.5px solid;animation:slideDown .3s ease;
        }
        @keyframes slideDown{from{transform:translateY(-10px);opacity:0}to{transform:none;opacity:1}}
        .consistency-banner.ok{background:#f0fdf4;border-color:#86efac;color:#166534;}
        .consistency-banner.warn{background:#fffbeb;border-color:#fcd34d;color:#92400e;}
        .consistency-banner.error{background:#fef2f2;border-color:#fca5a5;color:#991b1b;}
        .consistency-banner-head{display:flex;justify-content:space-between;align-items:flex-start;}
        .consistency-banner-title{font-weight:800;font-size:.95rem;margin-bottom:.35rem;}
        .consistency-banner-body{font-size:.82rem;line-height:1.7;}
        .consistency-banner ul{margin:.3rem 0 0 1rem;padding:0;}
        .consistency-banner li{margin:.15rem 0;}

        /* Couple bracket */
        .pg-couple{
            position:absolute;
            height:2px;background:#c4b5fd;
            z-index:1;
        }

        /* ─── MODAL ─── */
        .modal-bg{
            display:none;position:fixed;inset:0;
            background:rgba(0,0,0,.45);z-index:9000;
            align-items:center;justify-content:center;
        }
        .modal-bg.open{display:flex;animation:fadeIn .2s;}
        @keyframes fadeIn{from{opacity:0}to{opacity:1}}

        .modal-box{
            background:#fff;border-radius:20px;
            padding:2rem;width:100%;max-width:500px;margin:1rem;
            box-shadow:0 20px 60px rgba(0,0,0,.3);
            animation:slideUp .25s;
        }
        @keyframes slideUp{from{transform:translateY(30px);opacity:0}to{transform:none;opacity:1}}

        .modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;}
        .modal-title{font-size:1.05rem;font-weight:800;color:#1e293b;}
        .modal-close{background:none;border:none;font-size:1.4rem;cursor:pointer;color:#6b7280;}
        .modal-close:hover{color:#111;}

        .mf{margin-bottom:.9rem;}
        .mf label{display:block;font-size:.83rem;font-weight:600;color:#374151;margin-bottom:.35rem;}
        .mf input,.mf select{
            width:100%;padding:.65rem .9rem;
            border:1.5px solid #d1d5db;border-radius:10px;
            font-family:inherit;font-size:.9rem;transition:border-color .2s;
        }
        .mf input:focus,.mf select:focus{border-color:#7c3aed;outline:none;box-shadow:0 0 0 3px rgba(124,58,237,.1);}

        .modal-actions{display:flex;gap:.7rem;margin-top:1.5rem;}
        .modal-actions button{flex:1;}

        /* members list panel */
        .members-list{
            background:#f8f9fb;border:1px solid #e2e8f0;border-radius:14px;
            padding:1rem;margin-top:1rem;
        }
        .members-list h4{margin:0 0 .7rem;font-size:.88rem;color:#374151;}
        .member-chip{
            display:inline-flex;align-items:center;gap:.4rem;
            background:#fff;border:1px solid #e2e8f0;border-radius:8px;
            padding:.3rem .6rem;margin:.25rem;font-size:.78rem;cursor:pointer;
            transition:border-color .15s;
        }
        .member-chip:hover{border-color:#7c3aed;color:#7c3aed;}

        /* ── Form Sections ── */
        .form-section{border:1.5px solid #e2e8f0;border-radius:14px;overflow:hidden;}
        .form-section-header{
            display:flex;align-items:center;gap:.8rem;
            padding:.9rem 1.1rem;
            background:linear-gradient(135deg,#f5f3ff,#ede9fe);
            border-bottom:1.5px solid #ddd6fe;
        }
        .form-section-icon{
            width:36px;height:36px;border-radius:9px;flex-shrink:0;
            background:linear-gradient(135deg,#ede9fe,#ddd6fe);
            display:flex;align-items:center;justify-content:center;font-size:1.1rem;
        }
        .form-section-title{font-size:.88rem;font-weight:800;color:#1e293b;}
        .form-section-sub{font-size:.73rem;color:#64748b;margin-top:.1rem;}
        .form-section-body{padding:1rem 1.1rem;}

        /* ── Two-col row ── */
        .mf-row{display:flex;gap:.7rem;margin-bottom:.9rem;}
        .mf-row .mf{margin-bottom:0;}

        /* ── Status radio pills ── */
        .status-radio-group{display:flex;gap:.5rem;flex-wrap:wrap;}
        .status-radio{cursor:pointer;}
        .status-radio input[type=radio]{display:none;}
        .status-radio-pill{
            display:flex;align-items:center;gap:.4rem;
            padding:.45rem .85rem;border-radius:20px;
            border:2px solid transparent;
            font-size:.82rem;font-weight:600;
            transition:all .18s;cursor:pointer;user-select:none;
        }
        .status-radio-pill.normal  {background:#f0fdf4;color:#15803d;border-color:#86efac;}
        .status-radio-pill.carrier {background:#fffbeb;color:#b45309;border-color:#fcd34d;}
        .status-radio-pill.affected{background:#fef2f2;color:#b91c1c;border-color:#fca5a5;}
        .status-radio-dot{width:10px;height:10px;border-radius:50%;}
        .status-radio-pill.normal .status-radio-dot  {background:#22c55e;}
        .status-radio-pill.carrier .status-radio-dot {background:#f59e0b;}
        .status-radio-pill.affected .status-radio-dot{background:#ef4444;}
        .status-radio input:checked + .status-radio-pill.normal  {background:#dcfce7;border-color:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.15);}
        .status-radio input:checked + .status-radio-pill.carrier {background:#fef3c7;border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.15);}
        .status-radio input:checked + .status-radio-pill.affected{background:#fee2e2;border-color:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,.15);}

        /* ── Parent select cards ── */
        .parent-select-card{
            background:#f8fafc;border:1.5px solid #e2e8f0;
            border-radius:10px;padding:.75rem .9rem;
        }
        .parent-select-card+.parent-select-card{margin-top:.7rem;}
        .parent-select-label{display:flex;align-items:center;gap:.6rem;margin-bottom:.6rem;}
        .parent-select{
            width:100%;padding:.6rem .9rem;
            border:1.5px solid #d1d5db;border-radius:8px;
            font-family:inherit;font-size:.88rem;
            background:#fff;color:#1e293b;transition:border-color .2s;
        }
        .parent-select:focus{border-color:#7c3aed;outline:none;box-shadow:0 0 0 3px rgba(124,58,237,.1);}

        /* scrollable modal body on small screens */
        .modal-box{max-height:92vh;overflow-y:auto;}
    </style>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">🌳 الشجرة الجينية العائلية</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip"><?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

        <main class="app-main">
            <div class="ft-page">

                <div class="ft-hero">
                    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <div style="font-size:3rem;">🌳</div>
                        <div>
                            <h1>الشجرة الجينية العائلية</h1>
                            <p>نظام ديناميكي حقيقي للشجرة الجينية — أضف أي فرد وحدد والديه وسيُرسم تلقائياً</p>
                        </div>
                    </div>
                </div>

                <!-- Toolbar -->
                <div class="ft-toolbar">
                    <button class="ft-btn primary" onclick="openAddModal()">➕ إضافة فرد</button>
                    <button class="ft-btn" onclick="buildDefaultTree()">🌱 شجرة افتراضية</button>
                    <button class="ft-btn" onclick="recalcAll()" style="background:#ede9fe;color:#6d28d9;border-color:#c4b5fd;" title="إعادة حساب انتقال الأمراض لجميع الأبناء">🧬 احسب التوارث</button>
                    <button class="ft-btn" onclick="runConsistencyCheck()" style="background:#fef3c7;color:#92400e;border-color:#fbbf24;" title="فحص وتصحيح التناقضات الجينية تلقائياً">🔬 فحص التوارث</button>
                    <button class="ft-btn danger" onclick="clearAll()">🗑️ مسح الكل</button>
                    <span style="font-size:.8rem;color:#94a3b8;margin-right:auto;">💡 اضغط على أي فرد لتعديله</span>
                </div>

                <!-- Legend -->
                <div class="ft-legend">
                    <span style="font-weight:700;font-size:.85rem;color:#374151;">دلالة الألوان:</span>
                    <div class="leg"><div class="leg-dot" style="background:#22c55e;"></div>سليم</div>
                    <div class="leg"><div class="leg-dot" style="background:#f59e0b;"></div>ناقل للجين</div>
                    <div class="leg"><div class="leg-dot" style="background:#ef4444;"></div>مصاب</div>
                    <div class="leg" style="gap:.6rem;">
                        <span style="color:#3b82f6;font-size:1.1rem;">👨</span>ذكر
                        <span style="color:#ec4899;font-size:1.1rem;margin-right:.4rem;">👩</span>أنثى
                    </div>
                </div>

                <!-- Consistency Banner -->
                <div id="consistencyBanner" style="display:none;"></div>

                <!-- Members List -->
                <div class="members-list" id="membersList" style="display:none;">
                    <h4>👥 أفراد الشجرة — اضغط لتعديل</h4>
                    <div id="memberChips"></div>
                </div>

                <!-- Pedigree Canvas -->
                <div class="pedigree-scroll" id="pedigreeScroll" style="margin-top:1rem;">
                    <div id="pedigreeCanvas">
                        <svg id="pedigreeSvg"></svg>
                    </div>
                </div>

            </div>
        </main>
        <footer class="app-footer">منصة التنبؤ الجيني &copy; <?= date('Y') ?></footer>
    </div>
</div>

<!-- ─── ADD / EDIT MODAL ─── -->
<div class="modal-bg" id="personModal">
    <div class="modal-box">

        <!-- Header -->
        <div class="modal-head">
            <div style="display:flex;align-items:center;gap:.7rem;">
                <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#ede9fe,#ddd6fe);display:flex;align-items:center;justify-content:center;font-size:1.2rem;">🧬</div>
                <div>
                    <div class="modal-title" id="modalTitle" style="margin:0;font-size:1rem;">إضافة فرد جديد</div>
                    <div style="font-size:.75rem;color:#94a3b8;margin-top:.1rem;">محرر الشجرة الجينية</div>
                </div>
            </div>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>

        <!-- ══ SECTION 1: Basic Information ══ -->
        <div class="form-section">
            <div class="form-section-header">
                <span class="form-section-icon">👤</span>
                <div>
                    <div class="form-section-title">المعلومات الأساسية</div>
                    <div class="form-section-sub">البيانات الشخصية والحالة الجينية للفرد</div>
                </div>
            </div>

            <div class="form-section-body">
                <div class="mf">
                    <label>الاسم الكامل</label>
                    <input id="fName" type="text" placeholder="مثال: أحمد محمد، فاطمة علي...">
                </div>

                <div class="mf-row">
                    <div class="mf" style="flex:1;">
                        <label>الجنس</label>
                        <select id="fGender">
                            <option value="male">👨 ذكر</option>
                            <option value="female">👩 أنثى</option>
                        </select>
                    </div>
                    <div class="mf" style="flex:1.4;">
                        <label>الصلة بالعائلة</label>
                        <select id="fRole">
                            <optgroup label="الجيل الأول — الأجداد">
                                <option value="الجد">الجد</option>
                                <option value="الجدة">الجدة</option>
                            </optgroup>
                            <optgroup label="الجيل الثاني — الوالدان">
                                <option value="الأب">الأب</option>
                                <option value="الأم">الأم</option>
                            </optgroup>
                            <optgroup label="الجيل الثالث — الحالة المدروسة">
                                <option value="أنا">أنا (المريض / Proband)</option>
                                <option value="الأخ">الأخ</option>
                                <option value="الأخت">الأخت</option>
                            </optgroup>
                            <optgroup label="الجيل الرابع — الأبناء">
                                <option value="الابن">الابن</option>
                                <option value="البنت">البنت</option>
                            </optgroup>
                        </select>
                    </div>
                </div>

                <div class="mf">
                    <label>الحالة الجينية</label>
                    <div class="status-radio-group">
                        <label class="status-radio">
                            <input type="radio" name="fStatus" value="normal" checked>
                            <span class="status-radio-pill normal">
                                <span class="status-radio-dot"></span>سليم
                            </span>
                        </label>
                        <label class="status-radio">
                            <input type="radio" name="fStatus" value="carrier">
                            <span class="status-radio-pill carrier">
                                <span class="status-radio-dot"></span>ناقل للجين
                            </span>
                        </label>
                        <label class="status-radio">
                            <input type="radio" name="fStatus" value="affected">
                            <span class="status-radio-pill affected">
                                <span class="status-radio-dot"></span>مصاب
                            </span>
                        </label>
                    </div>
                </div>

                <div class="mf" style="margin-bottom:0;">
                    <label>اسم المرض / الحالة <span style="color:#94a3b8;font-weight:400;">(اختياري)</span></label>
                    <input id="fDisease" type="text" placeholder="مثال: ثلاسيميا، هيموفيليا، متلازمة داون...">
                </div>
            </div>
        </div>

        <!-- ══ SECTION 2: Family Connections ══ -->
        <div class="form-section" style="margin-top:1rem;">
            <div class="form-section-header" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-color:#bbf7d0;">
                <span class="form-section-icon" style="background:linear-gradient(135deg,#dcfce7,#bbf7d0);">🔗</span>
                <div>
                    <div class="form-section-title">الارتباط العائلي داخل الشجرة</div>
                    <div class="form-section-sub">حدد الوالدين لتحديد موضع هذا الفرد تلقائياً في الشجرة الجينية</div>
                </div>
            </div>

            <div class="form-section-body">
                <div id="noMembersHint" style="display:none;text-align:center;padding:.8rem;color:#94a3b8;font-size:.82rem;background:#f8fafc;border-radius:8px;">
                    لا يوجد أفراد آخرون في الشجرة بعد — أضف أفراداً أولاً ثم اربطهم ببعض
                </div>

                <div id="parentSelectsWrapper">
                    <div class="parent-select-card">
                        <div class="parent-select-label">
                            <span style="font-size:1.3rem;">👨</span>
                            <div>
                                <div style="font-weight:700;font-size:.85rem;color:#1e293b;">الأب</div>
                                <div style="font-size:.73rem;color:#64748b;">يظهر فقط الذكور من الشجرة</div>
                            </div>
                        </div>
                        <select id="fFather" class="parent-select">
                            <option value="">— غير محدد —</option>
                        </select>
                    </div>

                    <div class="parent-select-card" style="margin-top:.7rem;">
                        <div class="parent-select-label">
                            <span style="font-size:1.3rem;">👩</span>
                            <div>
                                <div style="font-weight:700;font-size:.85rem;color:#1e293b;">الأم</div>
                                <div style="font-size:.73rem;color:#64748b;">يظهر فقط الإناث من الشجرة</div>
                            </div>
                        </div>
                        <select id="fMother" class="parent-select">
                            <option value="">— غير محدد —</option>
                        </select>
                    </div>

                    <div style="margin-top:.8rem;padding:.65rem .9rem;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;display:flex;gap:.5rem;align-items:flex-start;">
                        <span style="font-size:.9rem;flex-shrink:0;">💡</span>
                        <span style="font-size:.77rem;color:#92400e;line-height:1.5;">
                            تحديد الوالدين يضع الفرد تلقائياً في المستوى الصحيح داخل الشجرة الجينية.
                            يمكن ترك الحقلين فارغين للأجداد وأصول الشجرة.
                        </span>
                    </div>

                    <!-- مؤشر التوارث التلقائي -->
                    <div id="inheritanceHint" style="display:none;margin-top:.7rem;padding:.65rem .9rem;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;font-size:.8rem;color:#166534;">
                        🧬 <strong>توارث مقترح:</strong> <span id="inheritanceText"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="modal-actions" style="margin-top:1.2rem;">
            <button class="ft-btn primary" onclick="savePerson()" style="gap:.4rem;display:flex;align-items:center;justify-content:center;">
                <span>💾</span> حفظ الفرد
            </button>
            <button class="ft-btn danger" id="btnDelete" onclick="deletePerson()" style="display:none;">
                🗑️ حذف
            </button>
            <button class="ft-btn" onclick="closeModal()">إلغاء</button>
        </div>
    </div>
</div>

<script>
/* ════════════════════════════════════════════
   DATA MODEL
   Each person: { id, name, gender, father_id, mother_id, status, disease }
   ════════════════════════════════════════════ */

const STORAGE_KEY = 'pg2_<?= Auth::id() ?>';
let members = [];      // array of person objects
let editingId = null;

/* ── helpers ── */
const uid = () => Date.now() + Math.floor(Math.random()*1000);
const esc = s => { const d=document.createElement('div'); d.textContent=s||''; return d.innerHTML; };
const byId = id => members.find(m=>m.id===id);

/* ── persistence: DB primary, localStorage fallback ── */
async function load(){
    try {
        const res = await fetch('/وراثه/backend/family_tree_api.php');
        const data = await res.json();
        if (data.ok && Array.isArray(JSON.parse(data.members || '[]'))) {
            members = JSON.parse(data.members);
            localStorage.setItem(STORAGE_KEY, data.members);
            return;
        }
    } catch(e) {}
    /* fallback to localStorage */
    const s = localStorage.getItem(STORAGE_KEY);
    if (s) members = JSON.parse(s);
}

function save(){
    const json = JSON.stringify(members);
    localStorage.setItem(STORAGE_KEY, json);
    /* async save to DB */
    fetch('/وراثه/backend/family_tree_api.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({members})
    }).catch(()=>{});
}

/* ════════════════════════════════════════════
   DISEASE INHERITANCE ENGINE
   ════════════════════════════════════════════ */

/* Returns true if the given child status is POSSIBLE given both parent statuses
   under autosomal-recessive rules (used for validation). */
function isAutosRecPossible(fStatus, mStatus, childStatus) {
    /* affected child requires both parents to carry at least one allele */
    if (childStatus === 'affected') {
        return (fStatus === 'affected' || fStatus === 'carrier') &&
               (mStatus === 'affected' || mStatus === 'carrier');
    }
    if (childStatus === 'carrier') {
        return (fStatus !== 'normal' || mStatus !== 'normal');
    }
    /* normal child is always possible (just probability drops) */
    return true;
}

function inferChildStatus(fatherId, motherId, disease) {
    const father = byId(fatherId);
    const mother = byId(motherId);
    if (!father || !mother) return {status:'normal', disease:''};

    const dis = disease || father.disease || mother.disease || '';

    /* X-linked diseases */
    const xLinked = ['عمى الألوان','هيموفيليا','نزيف الدم'];
    if (xLinked.some(d => dis.includes(d))) {
        const mStatus = mother.status, fStatus = father.status;
        if (mStatus === 'affected') return {status:'affected', disease:dis};
        if (mStatus === 'carrier')  return {status:'carrier',  disease:dis};
        if (fStatus === 'affected') return {status:'carrier',  disease:dis};
        return {status:'normal', disease:''};
    }

    /* autosomal recessive (ثلاسيميا، فقر الدم المنجلي ...) */
    const fStatus = father.status;
    const mStatus = mother.status;

    if (fStatus === 'affected' && mStatus === 'affected')
        return {status:'affected', disease:dis};
    if ((fStatus==='affected'&&mStatus==='carrier')||(fStatus==='carrier'&&mStatus==='affected'))
        return {status:'carrier', disease:dis};
    if (fStatus === 'carrier' && mStatus === 'carrier')
        return {status:'carrier', disease:dis};
    if (fStatus === 'carrier' || mStatus === 'carrier')
        return {status:'carrier', disease:dis};
    if (fStatus === 'affected' || mStatus === 'affected')
        return {status:'carrier', disease:dis};

    return {status:'normal', disease:''};
}

/* ════════════════════════════════════════════
   UPWARD INFERENCE (reverse logic)
   If a child is affected, both parents MUST be at least carriers.
   If a parent is carrier, at least one of their parents SHOULD be a carrier.
   Returns { id, oldStatus, newStatus, reason }[] — list of corrections made.
   ════════════════════════════════════════════ */
function inferUpward() {
    const corrections = [];
    const changed = new Set();

    /* Helper: upgrade a person's status to at minimum minStatus, return true if changed */
    function upgradeStatus(person, minStatus, reason) {
        const order = {normal:0, carrier:1, affected:2};
        if (order[person.status] < order[minStatus]) {
            const old = person.status;
            person.status = minStatus;
            corrections.push({id:person.id, name:person.name||person.role, oldStatus:old, newStatus:minStatus, reason});
            changed.add(person.id);
            return true;
        }
        return false;
    }

    /* Pass 1: for every affected child, both parents must be at least carriers */
    let madeChange = true;
    let passes = 0;
    while (madeChange && passes < 10) {
        madeChange = false; passes++;
        members.forEach(child => {
            if (child.status !== 'affected') return;
            const dis = child.disease || '';
            const xLinked = ['عمى الألوان','هيموفيليا','نزيف الدم'];
            const isXLinked = xLinked.some(d => dis.includes(d));
            if (isXLinked) return; /* skip X-linked — rules are different */

            const father = child.father_id ? byId(child.father_id) : null;
            const mother = child.mother_id ? byId(child.mother_id) : null;

            if (father) {
                const r = `الابن/البنت "${child.name||child.role}" مصاب — الأب يجب أن يكون ناقلاً على الأقل`;
                if (upgradeStatus(father, 'carrier', r)) madeChange = true;
            }
            if (mother) {
                const r = `الابن/البنت "${child.name||child.role}" مصاب — الأم يجب أن تكون ناقلة على الأقل`;
                if (upgradeStatus(mother, 'carrier', r)) madeChange = true;
            }
        });

        /* Pass 2: for every carrier parent, at least one of THEIR parents should be carrier/affected
           (we only upgrade, never downgrade, and only if grandparent status is 'normal') */
        members.forEach(person => {
            if (person.status !== 'carrier' && person.status !== 'affected') return;
            const dis = person.disease || members.find(m=>(m.father_id===person.id||m.mother_id===person.id))?.disease || '';
            const xLinked = ['عمى الألوان','هيموفيليا','نزيف الدم'];
            if (xLinked.some(d => dis.includes(d))) return;

            const gf = person.father_id ? byId(person.father_id) : null;
            const gm = person.mother_id ? byId(person.mother_id) : null;
            if (!gf && !gm) return;

            const gfOk = gf ? (gf.status==='carrier'||gf.status==='affected') : false;
            const gmOk = gm ? (gm.status==='carrier'||gm.status==='affected') : false;

            if (!gfOk && !gmOk) {
                /* At least one grandparent must carry the gene.
                   We prefer to upgrade the one with a disease field or first available. */
                const target = (gf && gm)
                    ? (gf.disease ? gf : gm.disease ? gm : gf)
                    : (gf || gm);
                if (target) {
                    const r = `"${person.name||person.role}" ناقل — أحد والديه يجب أن يكون ناقلاً`;
                    if (upgradeStatus(target, 'carrier', r)) madeChange = true;
                }
            }
        });
    }

    return corrections;
}

/* ════════════════════════════════════════════
   CONSISTENCY CHECK — detects impossible scenarios
   Returns array of { severity, message } issues
   ════════════════════════════════════════════ */
function detectInconsistencies() {
    const issues = [];
    const childRoles = ['أنا','الأخ','الأخت','الابن','البنت'];

    members.forEach(child => {
        if (!childRoles.includes(child.role)) return;
        const father = child.father_id ? byId(child.father_id) : null;
        const mother = child.mother_id ? byId(child.mother_id) : null;
        if (!father || !mother) return;

        const dis = child.disease || father.disease || mother.disease || '';
        const xLinked = ['عمى الألوان','هيموفيليا','نزيف الدم'];
        if (xLinked.some(d => dis.includes(d))) return;

        if (!isAutosRecPossible(father.status, mother.status, child.status)) {
            const fLabel = {normal:'سليم', carrier:'ناقل', affected:'مصاب'}[father.status];
            const mLabel = {normal:'سليمة', carrier:'ناقلة', affected:'مصابة'}[mother.status];
            const cLabel = {normal:'سليم', carrier:'ناقل', affected:'مصاب'}[child.status];
            issues.push({
                severity: 'error',
                message: `"${child.name||child.role}" ${cLabel} — لكن أبوه ${fLabel} وأمه ${mLabel}. مستحيل وراثياً (جسمي متنحٍّ).`
            });
        }
    });

    return issues;
}

/* ════════════════════════════════════════════
   FULL CONSISTENCY CHECK + AUTO-CORRECT
   ════════════════════════════════════════════ */
function runConsistencyCheck(silent = false) {
    /* 1. Detect before */
    const before = detectInconsistencies();

    /* 2. Auto-correct upward */
    const corrections = inferUpward();

    /* 3. Re-run downward propagation to fix children whose parent statuses changed */
    if (corrections.length > 0) {
        const childRoles = ['أنا','الأخ','الأخت','الابن','البنت'];
        const correctedIds = new Set(corrections.map(c => c.id));
        correctedIds.forEach(pid => {
            members.forEach(m => {
                if ((m.father_id === pid || m.mother_id === pid) && childRoles.includes(m.role)) {
                    if (m.father_id && m.mother_id) {
                        const inferred = inferChildStatus(m.father_id, m.mother_id, m.disease);
                        m.status = inferred.status;
                        if (!m.disease && inferred.disease) m.disease = inferred.disease;
                    }
                }
            });
        });
    }

    /* 4. Detect after */
    const after = detectInconsistencies();

    /* 5. Mark corrected nodes */
    _correctedIds = new Set(corrections.map(c => c.id));

    /* 6. Save + render */
    save();
    render();

    /* 7. Show report */
    showConsistencyReport(before, after, corrections, silent);
}

/* Tracks which nodes were corrected for visual highlight */
let _correctedIds = new Set();

function showConsistencyReport(before, after, corrections, silent) {
    const banner = document.getElementById('consistencyBanner');
    if (!banner) return;

    if (corrections.length === 0 && before.length === 0) {
        if (silent) { banner.style.display = 'none'; return; }
        banner.style.display = 'block';
        banner.innerHTML = `
          <div class="consistency-banner ok">
            <div class="consistency-banner-head">
              <div class="consistency-banner-title">✅ الشجرة متوافقة جينياً</div>
              <button onclick="this.closest('.consistency-banner').parentElement.style.display='none'" style="background:none;border:none;cursor:pointer;font-size:1.1rem;color:inherit;">✕</button>
            </div>
            <div class="consistency-banner-body">لا توجد تناقضات في قواعد التوارث الجسمي المتنحي (ثلاسيميا وما شابهها). ✔️</div>
          </div>`;
        return;
    }

    const statusAr = {normal:'سليم', carrier:'ناقل', affected:'مصاب'};

    let corrHtml = corrections.map(c =>
        `<li>🔧 <strong>${esc(c.name)}</strong>: ${statusAr[c.oldStatus]} → <strong>${statusAr[c.newStatus]}</strong> — ${esc(c.reason)}</li>`
    ).join('');

    let remainHtml = after.map(i =>
        `<li>⚠️ ${esc(i.message)}</li>`
    ).join('');

    const cls = after.length > 0 ? 'warn' : (corrections.length > 0 ? 'warn' : 'ok');
    const title = corrections.length > 0
        ? `🔬 تم تصحيح ${corrections.length} حالة تلقائياً`
        : '🔬 نتيجة فحص التوارث';

    banner.style.display = 'block';
    banner.innerHTML = `
      <div class="consistency-banner ${cls}">
        <div class="consistency-banner-head">
          <div class="consistency-banner-title">${title}</div>
          <button onclick="this.closest('.consistency-banner').parentElement.style.display='none'" style="background:none;border:none;cursor:pointer;font-size:1.1rem;color:inherit;">✕</button>
        </div>
        <div class="consistency-banner-body">
          ${corrHtml ? `<strong>التصحيحات التلقائية:</strong><ul>${corrHtml}</ul>` : ''}
          ${remainHtml ? `<strong style="color:#b91c1b;">تناقضات متبقية:</strong><ul>${remainHtml}</ul>` : ''}
          ${!remainHtml && corrHtml ? `<div style="margin-top:.4rem;">✅ الشجرة متوافقة جينياً الآن.</div>` : ''}
        </div>
      </div>`;
}

/* ── icon by gender ── */
function icon(g){ return g==='female'?'👩':'👨'; }

/* ════════════════════════════════════════════
   LAYOUT ENGINE
   Assigns x,y to every node using a true
   hierarchical layout:
     1. Find roots (no parents in dataset)
     2. BFS down, assign generations
     3. Within each generation assign x
        so children appear centred under parents
   ════════════════════════════════════════════ */

const NODE_W  = 140;   // node width  (px)
const NODE_H  = 140;   // node height (px)
const H_GAP   = 30;    // horizontal gap between siblings
const V_GAP   = 90;    // vertical gap between generations

/* Role → fixed generation tier (overrides BFS depth) */
const ROLE_GEN = {
    'الجد':0, 'الجدة':0,
    'الأب':1, 'الأم':1,
    'أنا':2,  'الأخ':2, 'الأخت':2,
    'الابن':3,'البنت':3
};

function buildLayout(){
    if(members.length===0) return {};

    /* 1 - build child/parent maps */
    const childrenOf = {};
    const parentsOf  = {};
    members.forEach(m=>{ childrenOf[m.id]=[]; parentsOf[m.id]=[]; });
    members.forEach(m=>{
        if(m.father_id && childrenOf[m.father_id]) childrenOf[m.father_id].push(m.id);
        if(m.mother_id && childrenOf[m.mother_id]) childrenOf[m.mother_id].push(m.id);
        if(m.father_id) parentsOf[m.id].push(m.father_id);
        if(m.mother_id) parentsOf[m.id].push(m.mother_id);
    });

    /* 2 - assign generation: role-based first, BFS fallback for unknown roles */
    const genOf = {};

    /* seed known-role members */
    members.forEach(m=>{
        if(ROLE_GEN[m.role] !== undefined) genOf[m.id] = ROLE_GEN[m.role];
    });

    /* BFS from roots for any member without a fixed role tier */
    const roots = members.filter(m=>parentsOf[m.id].length===0).map(m=>m.id);
    if(roots.length===0) roots.push(members[0].id);
    const queue = roots.map(r=>({id:r, gen: genOf[r] ?? 0}));
    while(queue.length){
        const {id, gen} = queue.shift();
        if(genOf[id] === undefined) genOf[id] = gen;
        childrenOf[id].forEach(cid=>{
            if(genOf[cid] === undefined){
                genOf[cid] = genOf[id] + 1;
                queue.push({id:cid, gen:genOf[cid]});
            }
        });
    }
    /* final fallback */
    members.forEach(m=>{ if(genOf[m.id]===undefined) genOf[m.id]=0; });

    /* 2 - group by generation */
    const maxGen = Math.max(...Object.values(genOf));
    const gens   = Array.from({length:maxGen+1},()=>[]);
    members.forEach(m=>gens[genOf[m.id]].push(m.id));

    /* 3 - Couple detection: two people who share a child */
    /* We'll place couples side-by-side with a small bracket */
    const coupleKey = (a,b) => [Math.min(a,b),Math.max(a,b)].join('-');
    const couples   = new Set();
    const coupleOf  = {};    // id -> partner id (if any)

    members.forEach(m=>{
        if(m.father_id && m.mother_id){
            const ck = coupleKey(m.father_id,m.mother_id);
            if(!couples.has(ck)){
                couples.add(ck);
                coupleOf[m.father_id]=m.mother_id;
                coupleOf[m.mother_id]=m.father_id;
            }
        }
    });

    /* 4 - Assign x positions per generation
           Couples share an x-slot next to each other */
    const pos = {};    // id -> {x,y,gen}
    const placed = new Set();

    gens.forEach((genIds, g)=>{
        const y = 40 + g*(NODE_H + V_GAP);
        let slots = []; // ordered list of ids for this row

        genIds.forEach(id=>{
            if(placed.has(id)) return;
            const partner = coupleOf[id];
            if(partner && genIds.includes(partner) && !placed.has(partner)){
                /* decide order: male left */
                const me = byId(id), pt = byId(partner);
                if(me && pt){
                    const leftId  = me.gender==='male' ? id : partner;
                    const rightId = me.gender==='male' ? partner : id;
                    slots.push(leftId, rightId);
                    placed.add(id); placed.add(partner);
                }
            } else {
                slots.push(id);
                placed.add(id);
            }
        });

        /* total width of this row */
        const rowW = slots.length*(NODE_W) + (slots.length-1)*H_GAP;
        let cx = rowW/2;   // will be recentred after we know canvas width

        slots.forEach((id,i)=>{
            pos[id] = { x: i*(NODE_W+H_GAP), y, gen:g };
        });

        /* store slot count so we can find canvas width */
        gens[g]._slots = slots;
    });

    /* 5 - Centre children under parents */
    /* Bottom-up: for each non-root gen, shift subtrees */
    for(let g=1;g<=maxGen;g++){
        gens[g]._slots?.forEach((id)=>{
            const m = byId(id);
            if(!m) return;
            const kids = childrenOf[id];
            if(kids.length===0) return;
            /* centre this parent over its children */
            const kxs = kids.map(k=>pos[k]?.x ?? 0);
            if(kxs.length===0) return;
            const midChild = (Math.min(...kxs)+Math.max(...kxs))/2;
            /* shift = midChild - centre of parent (130/2=65) */
        });
    }

    /* 6 - Fix overlaps: for each gen, ensure nodes don't overlap */
    gens.forEach((genIds,g)=>{
        const slots = gens[g]._slots || genIds;
        let cursor = 20;
        slots.forEach(id=>{
            if(pos[id]){
                if(pos[id].x < cursor) pos[id].x = cursor;
                cursor = pos[id].x + NODE_W + H_GAP;
            }
        });
    });

    /* 7 - Centre child subtrees under their parents (top-down pass) */
    for(let g=1;g<=maxGen;g++){
        const slots = gens[g]._slots||[];
        /* group siblings (same parent pair) */
        const groups = {};
        slots.forEach(id=>{
            const m=byId(id); if(!m) return;
            const key = `${m.father_id||0}-${m.mother_id||0}`;
            if(!groups[key]) groups[key]=[];
            groups[key].push(id);
        });
        Object.values(groups).forEach(group=>{
            /* find parents */
            const m0=byId(group[0]);
            if(!m0) return;
            const fpos = pos[m0.father_id];
            const mpos = pos[m0.mother_id];
            if(!fpos && !mpos) return;
            const parentMidX = fpos && mpos
                ? (fpos.x + mpos.x + NODE_W) / 2 - NODE_W/2
                : fpos ? fpos.x : mpos.x;
            const groupW = group.length*(NODE_W) + (group.length-1)*H_GAP;
            const startX = parentMidX - groupW/2;
            group.forEach((id,i)=>{
                if(pos[id]) pos[id].x = Math.max(10, startX + i*(NODE_W+H_GAP));
            });
        });
        /* re-fix overlaps after shift */
        let cursor=20;
        slots.forEach(id=>{
            if(pos[id]){
                if(pos[id].x<cursor) pos[id].x=cursor;
                cursor=pos[id].x+NODE_W+H_GAP;
            }
        });
    }

    return { pos, childrenOf, coupleOf, genOf };
}

/* ════════════════════════════════════════════
   RENDER
   ════════════════════════════════════════════ */
function render(){
    const canvas = document.getElementById('pedigreeCanvas');
    const svgEl  = document.getElementById('pedigreeSvg');
    const scroll = document.getElementById('pedigreeScroll');

    /* remove old nodes */
    canvas.querySelectorAll('.pg-node').forEach(n=>n.remove());
    svgEl.innerHTML='';

    /* members list */
    renderMemberChips();

    if(members.length===0){
        canvas.style.width ='100%';
        canvas.style.height='520px';
        canvas.innerHTML=`<svg id="pedigreeSvg"></svg>
            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;gap:.8rem;color:#94a3b8;">
                <div style="font-size:4rem;">🌱</div>
                <div style="font-size:1rem;font-weight:700;color:#475569;">الشجرة فارغة</div>
                <div style="font-size:.85rem;">اضغط "➕ إضافة فرد" للبدء، أو "🌱 شجرة افتراضية"</div>
            </div>`;
        return;
    }

    const { pos, childrenOf, coupleOf } = buildLayout();

    /* canvas size */
    const maxX = Math.max(...Object.values(pos).map(p=>p.x)) + NODE_W + 40;
    const maxY = Math.max(...Object.values(pos).map(p=>p.y)) + NODE_H + 40;
    canvas.style.width  = Math.max(maxX,scroll.clientWidth)+'px';
    canvas.style.height = Math.max(maxY,520)+'px';

    /* fix SVG */
    svgEl.setAttribute('width', canvas.style.width);
    svgEl.setAttribute('height',canvas.style.height);

    /* draw nodes */
    const statusLabel = {normal:'سليم', carrier:'ناقل للجين', affected:'مصاب'};
    members.forEach(m=>{
        const p = pos[m.id];
        if(!p) return;
        const isCorrected = _correctedIds.has(m.id);
        const node = document.createElement('div');
        node.className='pg-node' + (isCorrected ? ' corrected' : '');
        node.id='node_'+m.id;
        node.style.left=p.x+'px';
        node.style.top =p.y+'px';
        node.innerHTML=`
          <div class="pg-card">
            ${isCorrected ? `<span class="correction-badge">✏️ تم التصحيح</span>` : ''}
            <span class="pg-icon">${icon(m.gender)}</span>
            <div class="pg-name">${esc(m.name||m.role||'مجهول')}</div>
            <div class="pg-role" style="font-size:.7rem;color:#94a3b8;margin-top:.1rem;">${esc(m.role||'')}</div>
            ${m.disease?`<div class="pg-disease">${esc(m.disease)}</div>`:''}
            <div style="font-size:.68rem;color:${{normal:'#15803d',carrier:'#b45309',affected:'#b91c1c'}[m.status||'normal']};font-weight:600;margin-top:.15rem;">${statusLabel[m.status||'normal']}</div>
            <div class="pg-status s-${m.status||'normal'}"></div>
          </div>`;
        node.addEventListener('click',()=>openEditModal(m.id));
        canvas.appendChild(node);
    });

    /* draw SVG connectors after DOM paint */
    requestAnimationFrame(()=>drawConnectors(svgEl, pos, childrenOf, coupleOf));
}

/* ─── SVG Connectors ─── */
function drawConnectors(svgEl, pos, childrenOf, coupleOf){
    const canvasRect = document.getElementById('pedigreeCanvas').getBoundingClientRect();
    let paths='';
    const lc='#c4b5fd', lw=2;

    const cx = id => pos[id] ? pos[id].x + NODE_W/2 : null;
    const cy = id => pos[id] ? pos[id].y : null;
    const cy_bot = id => pos[id] ? pos[id].y + NODE_H : null;

    /* couple horizontal line */
    const drawnCouples = new Set();
    members.forEach(m=>{
        const pt = coupleOf[m.id];
        if(!pt) return;
        const ck = [Math.min(m.id,pt),Math.max(m.id,pt)].join('-');
        if(drawnCouples.has(ck)) return;
        drawnCouples.add(ck);
        const x1=pos[m.id]?.x+NODE_W, y1=pos[m.id]?.y+NODE_H/2;
        const x2=pos[pt]?.x,          y2=pos[pt]?.y+NODE_H/2;
        if(x1&&x2)
            paths+=`<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}"
                         stroke="${lc}" stroke-width="3" stroke-dasharray="none"/>`;
    });

    /* parent -> child connectors */
    members.forEach(child=>{
        const cp = pos[child.id]; if(!cp) return;
        const childMidX = cp.x + NODE_W/2;
        const childTopY = cp.y;

        /* find the "junction" point between parents */
        let jx=null, jy=null;

        if(child.father_id && child.mother_id && pos[child.father_id] && pos[child.mother_id]){
            const fx = pos[child.father_id].x + NODE_W/2;
            const fy = pos[child.father_id].y + NODE_H;
            const mx = pos[child.mother_id].x + NODE_W/2;
            const my = pos[child.mother_id].y + NODE_H;
            jx = (fx+mx)/2;
            jy = (fy+my)/2 + V_GAP/2;

            /* vertical down from father mid bottom to junction */
            paths+=`<line x1="${fx}" y1="${fy}" x2="${fx}" y2="${jy}" stroke="${lc}" stroke-width="${lw}"/>`;
            paths+=`<line x1="${mx}" y1="${my}" x2="${mx}" y2="${jy}" stroke="${lc}" stroke-width="${lw}"/>`;
            /* horizontal bar */
            paths+=`<line x1="${Math.min(fx,mx)}" y1="${jy}" x2="${Math.max(fx,mx)}" y2="${jy}" stroke="${lc}" stroke-width="${lw}"/>`;

        } else if(child.father_id && pos[child.father_id]){
            jx = pos[child.father_id].x + NODE_W/2;
            jy = pos[child.father_id].y + NODE_H + V_GAP/2;
            paths+=`<line x1="${jx}" y1="${pos[child.father_id].y+NODE_H}" x2="${jx}" y2="${jy}" stroke="${lc}" stroke-width="${lw}"/>`;

        } else if(child.mother_id && pos[child.mother_id]){
            jx = pos[child.mother_id].x + NODE_W/2;
            jy = pos[child.mother_id].y + NODE_H + V_GAP/2;
            paths+=`<line x1="${jx}" y1="${pos[child.mother_id].y+NODE_H}" x2="${jx}" y2="${jy}" stroke="${lc}" stroke-width="${lw}"/>`;
        }

        if(jx!==null){
            /* horizontal from junction to child */
            paths+=`<line x1="${jx}" y1="${jy}" x2="${childMidX}" y2="${jy}" stroke="${lc}" stroke-width="${lw}"/>`;
            /* vertical down to child */
            paths+=`<line x1="${childMidX}" y1="${jy}" x2="${childMidX}" y2="${childTopY}" stroke="${lc}" stroke-width="${lw}"/>`;
        }
    });

    svgEl.innerHTML=paths;
}

/* ════════════════════════════════════════════
   MODAL
   ════════════════════════════════════════════ */
/* Returns all ancestor IDs of a given node (to prevent circular parent selection) */
function getDescendants(id){
    const desc = new Set();
    const queue = [id];
    while(queue.length){
        const cur = queue.shift();
        members.forEach(m=>{
            if((m.father_id===cur || m.mother_id===cur) && !desc.has(m.id)){
                desc.add(m.id);
                queue.push(m.id);
            }
        });
    }
    return desc;
}

function populateParentSelects(excludeId=null){
    /* Exclude self + all descendants (can't set child as parent) */
    const forbidden = excludeId ? getDescendants(excludeId) : new Set();
    if(excludeId) forbidden.add(excludeId);

    const males   = members.filter(m => m.gender==='male'   && !forbidden.has(m.id));
    const females = members.filter(m => m.gender==='female' && !forbidden.has(m.id));

    const fSel = document.getElementById('fFather');
    const mSel = document.getElementById('fMother');

    fSel.innerHTML='<option value="">— غير محدد —</option>';
    mSel.innerHTML='<option value="">— غير محدد —</option>';

    males.forEach(m=>{
        const label = m.name ? `${m.name}  (${m.role||'ذكر'})` : `(بدون اسم — ${m.role||'ذكر'})`;
        fSel.innerHTML+=`<option value="${m.id}">${esc(label)}</option>`;
    });
    females.forEach(m=>{
        const label = m.name ? `${m.name}  (${m.role||'أنثى'})` : `(بدون اسم — ${m.role||'أنثى'})`;
        mSel.innerHTML+=`<option value="${m.id}">${esc(label)}</option>`;
    });
}

/* ── Update inheritance hint when parents change ── */
function updateInheritanceHint(){
    const childRoles = ['أنا','الأخ','الأخت','الابن','البنت'];
    const role     = document.getElementById('fRole').value;
    const fatherId = parseInt(document.getElementById('fFather').value)||null;
    const motherId = parseInt(document.getElementById('fMother').value)||null;
    const disease  = document.getElementById('fDisease').value.trim();
    const hint     = document.getElementById('inheritanceHint');
    const hintText = document.getElementById('inheritanceText');

    if (!childRoles.includes(role) || !fatherId || !motherId) {
        hint.style.display = 'none'; return;
    }
    const inferred = inferChildStatus(fatherId, motherId, disease);
    const statusLabel = {normal:'سليم 🟢', carrier:'ناقل للجين 🟡', affected:'مصاب 🔴'}[inferred.status] || '';
    hintText.textContent = `بناءً على حالة الوالدين → ${statusLabel}${inferred.disease ? ' (' + inferred.disease + ')' : ''}`;
    hint.style.display = 'flex';
}

/* Auto-set gender when role changes */
document.addEventListener('DOMContentLoaded',()=>{
    const femaleRoles = ['الجدة','الأم','الأخت','البنت'];
    document.getElementById('fRole')?.addEventListener('change', function(){
        document.getElementById('fGender').value = femaleRoles.includes(this.value) ? 'female' : 'male';
        updateInheritanceHint();
    });
    document.getElementById('fFather')?.addEventListener('change', updateInheritanceHint);
    document.getElementById('fMother')?.addEventListener('change', updateInheritanceHint);
    document.getElementById('fDisease')?.addEventListener('input', updateInheritanceHint);
    /* Also sync gender → role direction */
    document.getElementById('fGender')?.addEventListener('change', function(){
        const role = document.getElementById('fRole').value;
        const isFemaleRole = femaleRoles.includes(role);
        const isMaleRole   = !isFemaleRole;
        if(this.value==='female' && isMaleRole){
            /* suggest nearest female equivalent */
            const map={'الجد':'الجدة','الأب':'الأم','الأخ':'الأخت','الابن':'البنت'};
            const suggested = map[role];
            if(suggested) document.getElementById('fRole').value=suggested;
        } else if(this.value==='male' && isFemaleRole){
            const map={'الجدة':'الجد','الأم':'الأب','الأخت':'الأخ','البنت':'الابن'};
            const suggested = map[role];
            if(suggested) document.getElementById('fRole').value=suggested;
        }
    });
});

/* helper: read radio value */
function getStatus(){ return document.querySelector('input[name="fStatus"]:checked')?.value || 'normal'; }
function setStatus(v){ const r=document.querySelector(`input[name="fStatus"][value="${v}"]`); if(r) r.checked=true; }

/* helper: show/hide noMembersHint */
function refreshParentHint(excludeId=null){
    const othersExist = members.some(m=>m.id!==excludeId);
    document.getElementById('noMembersHint').style.display  = othersExist ? 'none'  : 'block';
    document.getElementById('parentSelectsWrapper').style.display = othersExist ? 'block' : 'none';
}

function openAddModal(){
    editingId=null;
    document.getElementById('modalTitle').textContent='إضافة فرد جديد';
    document.getElementById('fName').value='';
    document.getElementById('fRole').value='الأب';
    document.getElementById('fGender').value='male';
    setStatus('normal');
    document.getElementById('fDisease').value='';
    document.getElementById('btnDelete').style.display='none';
    populateParentSelects();
    refreshParentHint();
    document.getElementById('fFather').value='';
    document.getElementById('fMother').value='';
    document.getElementById('inheritanceHint').style.display='none';
    document.getElementById('personModal').classList.add('open');
}

function openEditModal(id){
    const m=byId(id); if(!m) return;
    editingId=id;
    document.getElementById('modalTitle').textContent='تعديل: '+(m.name||m.role||'فرد');
    document.getElementById('fName').value=m.name||'';
    document.getElementById('fRole').value=m.role||'الأب';
    document.getElementById('fGender').value=m.gender||'male';
    setStatus(m.status||'normal');
    document.getElementById('fDisease').value=m.disease||'';
    document.getElementById('btnDelete').style.display='inline-block';
    populateParentSelects(id);
    refreshParentHint(id);
    document.getElementById('fFather').value=m.father_id||'';
    document.getElementById('fMother').value=m.mother_id||'';
    updateInheritanceHint();
    document.getElementById('personModal').classList.add('open');
}

function closeModal(){
    document.getElementById('personModal').classList.remove('open');
    editingId=null;
}

function savePerson(){
    const name     = document.getElementById('fName').value.trim();
    const role     = document.getElementById('fRole').value;
    const gender   = document.getElementById('fGender').value;
    const fatherId = parseInt(document.getElementById('fFather').value)||null;
    const motherId = parseInt(document.getElementById('fMother').value)||null;
    let status     = getStatus();
    let disease    = document.getElementById('fDisease').value.trim();

    /* auto-infer status from parents if both are set */
    const childRoles = ['أنا','الأخ','الأخت','الابن','البنت'];
    if (fatherId && motherId && childRoles.includes(role)) {
        const inferred = inferChildStatus(fatherId, motherId, disease);
        status  = inferred.status;
        if (!disease) disease = inferred.disease;
    }

    if(editingId){
        const m=byId(editingId);
        if(m) Object.assign(m,{name,role,gender,father_id:fatherId,mother_id:motherId,status,disease});
    } else {
        members.push({id:uid(),name,role,gender,father_id:fatherId,mother_id:motherId,status,disease});
    }

    /* re-infer all children of the edited person */
    if (editingId) propagateInheritance(editingId);

    _correctedIds = new Set();
    save(); closeModal(); render();
}

/* propagate inheritance changes down the tree — always overwrite */
function propagateInheritance(changedId) {
    const childRoles = ['أنا','الأخ','الأخت','الابن','البنت'];
    members.forEach(m => {
        if ((m.father_id === changedId || m.mother_id === changedId) && childRoles.includes(m.role)) {
            if (m.father_id && m.mother_id) {
                const inferred = inferChildStatus(m.father_id, m.mother_id, m.disease);
                m.status  = inferred.status;
                m.disease = inferred.disease || m.disease;
                /* if both parents now normal, clear disease */
                const f = byId(m.father_id), mo = byId(m.mother_id);
                if (f && mo && f.status === 'normal' && mo.status === 'normal') {
                    m.status  = 'normal';
                    m.disease = '';
                }
                propagateInheritance(m.id);
            }
        }
    });
}

function deletePerson(){
    if(!editingId) return;
    if(!confirm('حذف هذا الشخص؟')) return;
    /* clear parent refs */
    members=members.filter(m=>m.id!==editingId);
    members.forEach(m=>{
        if(m.father_id===editingId) m.father_id=null;
        if(m.mother_id===editingId) m.mother_id=null;
    });
    save(); closeModal(); render();
}

/* ════════════════════════════════════════════
   MEMBER CHIPS LIST
   ════════════════════════════════════════════ */
function renderMemberChips(){
    const listEl=document.getElementById('membersList');
    const chips =document.getElementById('memberChips');
    if(members.length===0){ listEl.style.display='none'; return; }
    listEl.style.display='block';
    chips.innerHTML=members.map(m=>{
        const label = m.name ? `${m.name} — ${m.role||''}` : (m.role||'بدون اسم');
        const dotColor = m.status==='affected'?'#ef4444':m.status==='carrier'?'#f59e0b':'#22c55e';
        return `<span class="member-chip" onclick="openEditModal(${m.id})">
            ${icon(m.gender)} ${esc(label)}
            <span style="color:${dotColor};font-size:.9rem;">●</span>
        </span>`;
    }).join('');
}

/* ════════════════════════════════════════════
   DEFAULT TREE (demo seed)
   ════════════════════════════════════════════ */
function buildDefaultTree(){
    if(members.length>0 && !confirm('سيتم استبدال البيانات الحالية. هل تريد المتابعة؟')) return;
    members=[];

    /* Grandparents — father side (start normal; consistency check will upgrade if needed) */
    const gf1={id:101,name:'الجد محمد',role:'الجد', gender:'male',  father_id:null,mother_id:null,status:'normal',  disease:''};
    const gm1={id:102,name:'الجدة فاطمة',role:'الجدة',gender:'female',father_id:null,mother_id:null,status:'normal', disease:''};
    /* Grandparents — mother side */
    const gf2={id:103,name:'الجد خالد',role:'الجد', gender:'male',  father_id:null,mother_id:null,status:'normal',  disease:''};
    const gm2={id:104,name:'الجدة مريم',role:'الجدة',gender:'female',father_id:null,mother_id:null,status:'normal',  disease:''};
    /* Parents — intentionally left as normal to demonstrate auto-correction */
    const dad={id:201,name:'الأب',role:'الأب',gender:'male',  father_id:101,mother_id:102,status:'normal',disease:''};
    const mom={id:202,name:'الأم',role:'الأم',gender:'female',father_id:103,mother_id:104,status:'normal',disease:''};
    /* Children — both affected (genetically inconsistent with two normal parents) */
    const me  ={id:301,name:'أنا',  role:'أنا',  gender:'male',  father_id:201,mother_id:202,status:'affected',disease:'ثلاسيميا'};
    const sis ={id:302,name:'الأخت',role:'الأخت',gender:'female',father_id:201,mother_id:202,status:'affected',disease:'ثلاسيميا'};

    members=[gf1,gm1,gf2,gm2,dad,mom,me,sis];
    /* Auto-run consistency check to demonstrate upward correction */
    save(); render();
    setTimeout(() => runConsistencyCheck(false), 400);
}

/* ════════════════════════════════════════════
   UTILITIES
   ════════════════════════════════════════════ */
function clearAll(){
    if(!confirm('مسح جميع البيانات؟')) return;
    members=[]; _correctedIds = new Set();
    const banner = document.getElementById('consistencyBanner');
    if (banner) banner.style.display = 'none';
    save(); render();
}


/* ════════════════════════════════════════════
   RECALC ALL — re-run inheritance on every child
   ════════════════════════════════════════════ */
function recalcAll(){
    const childRoles = ['أنا','الأخ','الأخت','الابن','البنت'];
    let changed = 0;
    members.forEach(m => {
        if (!childRoles.includes(m.role)) return;
        if (!m.father_id || !m.mother_id) return;
        const inferred = inferChildStatus(m.father_id, m.mother_id, m.disease);
        if (m.status !== inferred.status) {
            m.status = inferred.status;
            if (!m.disease && inferred.disease) m.disease = inferred.disease;
            changed++;
        }
    });
    _correctedIds = new Set();
    save(); render();
    /* Check for remaining inconsistencies after downward recalc */
    const issues = detectInconsistencies();
    if (issues.length > 0) {
        const banner = document.getElementById('consistencyBanner');
        if (banner) {
            banner.style.display = 'block';
            const html = issues.map(i => `<li>⚠️ ${esc(i.message)}</li>`).join('');
            banner.innerHTML = `
              <div class="consistency-banner error">
                <div class="consistency-banner-head">
                  <div class="consistency-banner-title">⚠️ تناقضات جينية — يُنصح بتشغيل 🔬 فحص التوارث</div>
                  <button onclick="this.closest('.consistency-banner').parentElement.style.display='none'" style="background:none;border:none;cursor:pointer;font-size:1.1rem;color:inherit;">✕</button>
                </div>
                <div class="consistency-banner-body"><ul>${html}</ul></div>
              </div>`;
        }
    } else {
        if (changed > 0) {
            const banner = document.getElementById('consistencyBanner');
            if (banner) {
                banner.style.display = 'block';
                banner.innerHTML = `<div class="consistency-banner ok"><div class="consistency-banner-title">✅ تم تحديث ${changed} فرد — الشجرة متوافقة جينياً</div></div>`;
            }
        }
    }
}

/* ── init ── */
load().then(() => {
    render();
    /* Run a silent consistency check on load to flag any existing issues */
    const issues = detectInconsistencies();
    if (issues.length > 0) {
        /* Show banner with issues but don't auto-correct on load — user must press button */
        const banner = document.getElementById('consistencyBanner');
        if (banner) {
            banner.style.display = 'block';
            const html = issues.map(i => `<li>⚠️ ${esc(i.message)}</li>`).join('');
            banner.innerHTML = `
              <div class="consistency-banner error">
                <div class="consistency-banner-head">
                  <div class="consistency-banner-title">⚠️ تم اكتشاف تناقضات جينية في الشجرة</div>
                  <button onclick="this.closest('.consistency-banner').parentElement.style.display='none'" style="background:none;border:none;cursor:pointer;font-size:1.1rem;color:inherit;">✕</button>
                </div>
                <div class="consistency-banner-body">
                  <ul>${html}</ul>
                  <div style="margin-top:.5rem;">اضغط <strong>🔬 فحص التوارث</strong> لتصحيح هذه التناقضات تلقائياً.</div>
                </div>
              </div>`;
        }
    }
});
</script>
</body>
</html>
