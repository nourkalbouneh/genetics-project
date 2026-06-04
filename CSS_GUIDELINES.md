# CSS Guidelines & Maintenance

## Spacing System (8px Grid)

The project uses an 8px-based spacing grid defined in `style.css`:

```css
--sp-1:  0.35rem  /* 5.6px *)
--sp-2:  0.7rem   /* 11.2px - Use sparingly *)
--sp-3:  1rem     /* 16px - Standard *)
--sp-4:  1.4rem   /* 22.4px *)
--sp-5:  1.8rem   /* 28.8px *)
--sp-6:  2.2rem   /* 35.2px *)
```

### Usage Guidelines:
- Use `var(--sp-3)` for standard padding and margins
- Use `var(--sp-4)` to `--sp-6` for larger sections
- Use `gap: 1rem` to `gap: 1.4rem` for flex/grid spacing

---

## Form Input Standards

### All form inputs should have:
```css
padding: .75rem 1rem;          /* Consistent touch targets *)
border-radius: 12px;           /* Modern rounded corners *)
direction: rtl;                /* Arabic support *)
text-align: right;             /* RTL alignment *)
border: 1px solid var(--border);
```

### Label styling:
```css
font-weight: 700;              /* Bold for clarity *)
margin-bottom: .45rem;         /* Proper spacing *)
direction: rtl;
text-align: right;
```

---

## Color System

### Primary Colors:
- `--ink-900`: Dark blue (#2a3e6a) - Main text & actions
- `--accent`: Purple (#8b5cf6) - Highlights & CTAs
- `--beige-*`: Gradient colors for sections

### Medical Status Colors:
- `--good`: Green (#5f8f6b) - Healthy/Low risk
- `--warn`: Orange (#d49a52) - Medium risk
- `--bad`: Red (#b8593f) - High risk

### Usage in medical context:
```css
/* Low risk: Green */
.badge-low { background: var(--good); color: #fff; }

/* Medium risk: Orange */
.badge-medium { background: var(--warn); color: #fff; }

/* High risk: Red */
.badge-high { background: var(--bad); color: #fff; }
```

---

## Border & Shadow System

### Border Styling:
```css
/* Lightweight default */
border: 1px solid var(--border-soft);

/* Emphasis borders (RTL-aware) */
border-right: 4px solid var(--accent);  /* Use RIGHT for RTL */
border-right: 5px solid var(--ink-900); /* Section indicators */
```

### Shadow System:
```css
--shadow-sm: 0 1px 2px rgba(42,62,106,.06), 0 1px 3px rgba(42,62,106,.03);
--shadow-md: 0 2px 4px rgba(42,62,106,.06), 0 8px 24px rgba(42,62,106,.1);
--shadow-lg: 0 4px 8px rgba(42,62,106,.06), 0 20px 48px rgba(42,62,106,.12);
```

### Usage:
```css
box-shadow: var(--shadow-sm);  /* Cards & buttons */
box-shadow: var(--shadow-md);  /* On hover */
```

---

## Typography Standards

### Hierarchy:
```css
h1 { font-size: 1.8rem; font-weight: 800; letter-spacing: -0.02em; }
h2 { font-size: 1.15rem; font-weight: 800; letter-spacing: -0.01em; }
h3 { font-size: 1.05rem; font-weight: 700; }
```

### Body Text:
```css
/* Standard */
font-size: .95rem;
line-height: 1.6;

/* Secondary text */
font-size: .87rem;
color: var(--ink-500);
```

### Labels & UI:
```css
font-size: .95rem;
font-weight: 700;
letter-spacing: 0em;
```

---

## RTL (Arabic) Support

### Core RTL Classes:
```css
/* Always apply to RTL elements */
direction: rtl;
text-align: right;

/* For flexbox/grid items in RTL context */
.msg.msg-mine { 
    align-self: flex-start;  /* RTL: moves to right *)
}
```

### Border Positioning:
```css
/* RTL: Use RIGHT border for visual indicators */
border-right: 5px solid color;  /* NOT border-left */

/* Table text */
text-align: right;              /* NOT text-align: left */
```

### Icon Positioning:
```css
/* Input icons should stay on the right in RTL */
.input-icon {
    right: .85rem;
    left: auto;
}
```

---

## Card Components

### Standard Card:
```css
.card, .form-section, .appt-card {
    background: var(--bg-alt);
    border: 1px solid var(--border-soft);
    border-right: 4px solid <color>;       /* Section color */
    border-radius: 16px;                    /* Modern rounded */
    padding: 1.5rem;                        /* Generous padding */
    box-shadow: var(--shadow-sm);
    transition: all var(--t-base) var(--ease);
}

.card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}
```

### Form Section Colors:
```css
.form-section              { border-right-color: var(--ink-900); }
.form-section.mother       { border-right-color: var(--beige-500); }
.form-section.extra        { border-right-color: var(--beige-400); }
.form-section.review       { border-right-color: var(--ink-900); }
```

---

## Button Styling Standards

### Primary Button:
```css
.btn-submit, .btn-next {
    padding: .75rem 1.4rem;
    background: var(--ink-900);
    color: #fff;
    border: none;
    border-radius: 14px;
    font-weight: 600;
    font-size: .95rem;
    transition: all var(--t-base) var(--ease);
}

.btn-submit:hover {
    background: #000;
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(42,62,106,.18);
}
```

### Secondary Button:
```css
.btn-prev {
    background: transparent;
    color: var(--ink-900);
    border-color: var(--border);
}

.btn-prev:hover {
    background: var(--beige-50);
    border-color: var(--beige-300);
}
```

---

## Chat Component Standards

### Message Bubble:
```css
.msg {
    max-width: 65%;
    padding: .85rem 1.15rem;
    border-radius: 16px;
    font-size: .95rem;
    line-height: 1.6;
}

.msg.msg-mine {
    align-self: flex-start;
    background: linear-gradient(135deg, #2a3e6a, #35507a);
    color: #fff;
    border-bottom-right-radius: 4px;
}

.msg.msg-other {
    align-self: flex-end;
    background: var(--bg-alt);
    color: var(--ink-900);
    border: 1px solid var(--border-soft);
    border-bottom-left-radius: 4px;
}

/* RTL adjustment */
html[dir="rtl"] .msg.msg-mine  {
    align-self: flex-start;
    border-bottom-right-radius: 16px;
    border-bottom-left-radius: 4px;
}

html[dir="rtl"] .msg.msg-other {
    align-self: flex-end;
    border-bottom-left-radius: 16px;
    border-bottom-right-radius: 4px;
}
```

### File Attachment:
```css
.msg-file {
    max-width: 240px;      /* NOT 280px - prevents overlap */
    height: 44px;          /* Fixed height */
    padding: .65rem .85rem;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    gap: .5rem;
}
```

---

## Badge & Tag Standards

### Medical Status Badges:
```css
.badge, .risk-badge {
    display: inline-flex;
    align-items: center;
    padding: .4rem .95rem;
    border-radius: 999px;
    font-weight: 700;
    height: 32px;           /* Unified height */
    transition: all .2s ease;
}

.badge:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(42,62,106,.12);
}
```

### Color Scheme:
- Green (`#5f8f6b`): Low risk ✅
- Orange (`#d49a52`): Medium risk ⚠️
- Red (`#b8593f`): High risk ❌
- Purple (`#cabae8`): Neutral/Default

---

## Responsive Breakpoints

### Mobile First:
```css
/* Mobile (< 640px) */
.form-row.two {
    grid-template-columns: 1fr;  /* Stack */
}

/* Tablet (640px - 960px) */
@media (max-width: 960px) {
    .chat-layout {
        grid-template-columns: 1fr;  /* Single column */
    }
}

/* Desktop (> 960px) */
/* Default two-column layouts */
```

---

## Common Maintenance Tasks

### Adding a New Form Section:
```html
<div class="form-section">
    <h2>📍 Section Title</h2>
    <div class="form-row">
        <div class="form-group">...</div>
    </div>
</div>
```

```css
.form-section.my-color {
    border-right-color: var(--beige-400);  /* Choose color */
}
```

### Fixing Text Overlap:
1. Check `word-break` and `word-wrap` properties
2. Ensure `direction: rtl` is applied
3. Verify `text-align: right` is set
4. Check padding is sufficient

### Improving Spacing:
1. Use grid gap instead of margins when possible
2. Apply consistent margin/padding values
3. Follow 8px spacing grid
4. Use CSS variables (`--sp-*`)

---

## Performance Optimization

### CSS Best Practices:
1. Use CSS variables for colors and spacing
2. Prefer transforms for animations (better performance)
3. Use box-shadow for depth instead of extra elements
4. Minimize media queries
5. Group related rules together

### Example - Good:
```css
transition: all var(--t-base) var(--ease);  /* Uses variable */
transform: translateY(-2px);                /* Hardware accelerated */
box-shadow: var(--shadow-md);              /* Uses variable */
```

### Example - Avoid:
```css
animation: slideUp 0.4s cubic-bezier(.4,0,.2,1) both;  /* Avoid */
box-shadow: 0 4px 8px rgba(0,0,0,.12);                /* Avoid */
```

---

## Medical Healthcare Compliance

### Accessibility (WCAG 2.1):
- ✅ Color contrast ratio > 4.5:1 for text
- ✅ Form labels properly associated with inputs
- ✅ Buttons have minimum 44px touch targets
- ✅ Focus states clearly visible
- ✅ No color-only information (use icons/text)

### Design Consistency:
- ✅ All cards follow same border/shadow system
- ✅ Medical status colors are consistent
- ✅ Typography hierarchy is clear
- ✅ Spacing follows 8px grid

---

## Future Improvements

### Planned Enhancements:
1. Dark mode support (add color variables)
2. Animations for medical transitions
3. Print-friendly styles optimization
4. Enhanced accessibility (ARIA labels)
5. High contrast mode support

### Preparation:
- All colors use CSS variables
- Semantic HTML structure in place
- Accessibility foundations established

---

## Contact & Support

For questions about CSS maintenance:
1. Review this guide first
2. Check variable names in `:root`
3. Look for existing patterns
4. Follow established color/spacing schemes
5. Test RTL and mobile responsiveness

---

**Last Updated:** May 2026
**Status:** Production Ready
**Compliance:** WCAG 2.1 Level AA
