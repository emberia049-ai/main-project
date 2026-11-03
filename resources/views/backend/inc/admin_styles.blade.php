<style>
/* ==========================================================================
   BIGHOUZ INDUSTRIAL PRECISION — ADMIN COCKPIT DESIGN SYSTEM
   Standard: Hallmark / High-Density E-Commerce Telemetry
   ========================================================================== */

:root {
    --bh-admin-navy: #081B33;
    --bh-admin-navy-dark: #051224;
    --bh-admin-navy-light: #0d2749;
    --bh-admin-berry: #b81768;
    --bh-admin-berry-hover: #820d44;
    --bh-admin-berry-soft: rgba(184, 23, 104, 0.08);
    --bh-admin-berry-glow: rgba(184, 23, 104, 0.16);
    --bh-admin-slate-50: #F8FAFC;
    --bh-admin-slate-100: #F1F5F9;
    --bh-admin-slate-200: #E2E8F0;
    --bh-admin-slate-300: #CBD5E1;
    --bh-admin-slate-400: #94A3B8;
    --bh-admin-slate-500: #64748B;
    --bh-admin-slate-600: #475569;
    --bh-admin-slate-700: #334155;
    --bh-admin-slate-800: #1E293B;
    --bh-admin-slate-900: #0F172A;

    --bh-admin-success: #059669;
    --bh-admin-success-soft: #ECFDF5;
    --bh-admin-warning: #D97706;
    --bh-admin-warning-soft: #FFFBEB;
    --bh-admin-info: #0284C7;
    --bh-admin-info-soft: #F0F9FF;
    --bh-admin-danger: #DC2626;
    --bh-admin-danger-soft: #FEF2F2;

    --bh-admin-card-shadow: 0 1px 3px 0 rgba(8, 27, 51, 0.04), 0 1px 2px -1px rgba(8, 27, 51, 0.02);
    --bh-admin-card-hover: 0 10px 20px -5px rgba(8, 27, 51, 0.06), 0 6px 8px -4px rgba(8, 27, 51, 0.03);
}

/* Base Canvas */
body {
    background-color: var(--bh-admin-slate-50) !important;
    color: var(--bh-admin-slate-800);
    font-family: 'Public Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
}

.aiz-content-wrapper,
.aiz-main-content {
    background-color: var(--bh-admin-slate-50) !important;
}

/* ==========================================================================
   1. TOPBAR STYLING
   ========================================================================== */

.aiz-topbar {
    background: #FFFFFF !important;
    border-bottom: 1px solid var(--bh-admin-slate-200) !important;
    box-shadow: 0 1px 3px 0 rgba(8, 27, 51, 0.03) !important;
    height: 64px !important;
}

.bh-topbar-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--bh-admin-slate-200);
    background: var(--bh-admin-slate-50);
    color: var(--bh-admin-slate-600) !important;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none !important;
    transition: all 0.15s ease;
}

.bh-topbar-pill:hover {
    background: #FFFFFF;
    border-color: var(--bh-admin-slate-300);
    color: var(--bh-admin-navy) !important;
    box-shadow: 0 1px 2px rgba(8, 27, 51, 0.04);
}

.bh-topbar-pill svg {
    color: var(--bh-admin-slate-500);
    transition: color 0.15s ease;
}

.bh-topbar-pill:hover svg {
    color: var(--bh-admin-berry);
}

/* Navigation Tabs in Topbar */
.aiz-topbar-menu {
    position: relative;
    color: var(--bh-admin-slate-600) !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    padding: 0 16px !important;
    height: 64px;
    display: inline-flex !important;
    align-items: center;
    text-decoration: none !important;
    transition: color 0.15s ease;
}

.aiz-topbar-menu:hover {
    color: var(--bh-admin-navy) !important;
}

.aiz-topbar-menu.active {
    color: var(--bh-admin-berry) !important;
    font-weight: 700 !important;
}

.aiz-topbar-menu.active::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 12px;
    right: 12px;
    height: 3px;
    background: var(--bh-admin-berry);
    border-radius: 3px 3px 0 0;
}

/* Elevated Add New Button */
.bh-btn-add-new {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: 8px;
    background: linear-gradient(135deg, #b81768 0%, #820d44 100%) !important;
    color: #FFFFFF !important;
    font-size: 12.5px;
    font-weight: 650;
    border: none;
    box-shadow: 0 2px 6px rgba(184, 23, 104, 0.25);
    transition: all 0.18s ease;
    text-decoration: none !important;
}

.bh-btn-add-new:hover {
    background: linear-gradient(135deg, #c71b73 0%, #940f4e 100%) !important;
    box-shadow: 0 4px 12px rgba(184, 23, 104, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

.bh-btn-add-new svg,
.bh-btn-add-new i {
    color: #FFFFFF !important;
    font-size: 15px;
}

/* Profile Badge */
.bh-profile-badge {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 4px 8px;
    border-radius: 8px;
    transition: background 0.15s ease;
}

.bh-profile-badge:hover {
    background: var(--bh-admin-slate-100);
}

.bh-role-chip {
    display: inline-block;
    padding: 1px 7px;
    border-radius: 4px;
    background: var(--bh-admin-berry-soft);
    color: var(--bh-admin-berry);
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

/* ==========================================================================
   2. SIDENAV STYLING
   ========================================================================== */

.aiz-sidebar {
    background: var(--bh-admin-navy) !important;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
}

.aiz-side-nav-logo-wrap {
    height: 64px !important;
    display: flex;
    align-items: center;
    padding: 0 20px !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: var(--bh-admin-navy-dark);
}

.bh-sidenav-search-wrap {
    position: relative;
    padding: 12px 16px 8px;
}

.bh-sidenav-search-input {
    width: 100%;
    height: 36px;
    padding: 6px 36px 6px 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.06) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    color: #FFFFFF !important;
    font-size: 12.5px;
    transition: all 0.2s ease;
}

.bh-sidenav-search-input:focus {
    background: rgba(255, 255, 255, 0.1) !important;
    border-color: var(--bh-admin-berry) !important;
    outline: none;
    box-shadow: 0 0 0 3px var(--bh-admin-berry-glow);
}

.bh-sidenav-search-input::placeholder {
    color: rgba(255, 255, 255, 0.45);
}

.bh-sidenav-kbd {
    position: absolute;
    right: 26px;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.6);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-family: monospace;
    pointer-events: none;
}

/* Sidenav Section Dividers */
.bh-nav-section-title {
    padding: 18px 20px 6px;
    font-size: 10.5px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: rgba(255, 255, 255, 0.4);
}

/* Sidenav Links */
.aiz-side-nav-link {
    color: #94A3B8 !important;
    padding: 9px 20px !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    border-radius: 0 !important;
    border-left: 3.5px solid transparent;
    transition: all 0.15s ease !important;
}

.aiz-side-nav-link:hover {
    background: rgba(255, 255, 255, 0.04) !important;
    color: #FFFFFF !important;
}

.aiz-side-nav-item.mm-active > .aiz-side-nav-link,
.aiz-side-nav-link.active {
    background: rgba(184, 23, 104, 0.14) !important;
    color: #FFFFFF !important;
    font-weight: 650 !important;
    border-left-color: var(--bh-admin-berry) !important;
}

.aiz-side-nav-icon svg {
    fill: #64748B;
    transition: fill 0.15s ease;
}

.aiz-side-nav-link:hover .aiz-side-nav-icon svg,
.aiz-side-nav-link.active .aiz-side-nav-icon svg {
    fill: #FFFFFF !important;
}

/* Live Badge Counters */
.bh-badge-counter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 10px;
    font-size: 10.5px;
    font-weight: 750;
    line-height: 1;
}

.bh-badge-counter--pending {
    background: #DC2626;
    color: #FFFFFF;
    box-shadow: 0 0 8px rgba(220, 38, 38, 0.4);
}

.bh-badge-counter--amber {
    background: #D97706;
    color: #FFFFFF;
}

/* ==========================================================================
   3. DASHBOARD CARDS & COCKPIT GRID
   ========================================================================== */

.bh-kpi-card {
    background: #FFFFFF;
    border: 1px solid var(--bh-admin-slate-200);
    border-radius: 12px;
    padding: 20px 22px;
    box-shadow: var(--bh-admin-card-shadow);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.bh-kpi-card:hover {
    border-color: var(--bh-admin-slate-300);
    box-shadow: var(--bh-admin-card-hover);
    transform: translateY(-2px);
}

.bh-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: transparent;
    transition: background 0.2s ease;
}

.bh-kpi-card--berry::before { background: var(--bh-admin-berry); }
.bh-kpi-card--navy::before { background: var(--bh-admin-navy); }
.bh-kpi-card--info::before { background: var(--bh-admin-info); }
.bh-kpi-card--success::before { background: var(--bh-admin-success); }

.bh-kpi-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 12px;
}

.bh-kpi-label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--bh-admin-slate-500);
    margin-bottom: 4px;
}

.bh-kpi-val {
    font-size: 26px;
    font-weight: 800;
    color: var(--bh-admin-navy);
    line-height: 1.15;
    letter-spacing: -0.02em;
    margin-bottom: 0;
}

.bh-kpi-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.bh-kpi-icon-box--berry { background: var(--bh-admin-berry-soft); color: var(--bh-admin-berry); }
.bh-kpi-icon-box--navy { background: rgba(8, 27, 51, 0.06); color: var(--bh-admin-navy); }
.bh-kpi-icon-box--info { background: var(--bh-admin-info-soft); color: var(--bh-admin-info); }
.bh-kpi-icon-box--success { background: var(--bh-admin-success-soft); color: var(--bh-admin-success); }

.bh-kpi-submetrics {
    padding-top: 12px;
    border-top: 1px solid var(--bh-admin-slate-100);
    margin-top: 14px;
    font-size: 12px;
    color: var(--bh-admin-slate-600);
}

/* Fulfillment Funnel Tracker */
.bh-funnel-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 10px;
    margin-top: 16px;
}

.bh-funnel-step {
    background: var(--bh-admin-slate-50);
    border: 1px solid var(--bh-admin-slate-200);
    border-radius: 8px;
    padding: 12px 14px;
    text-align: center;
    transition: all 0.15s ease;
    text-decoration: none !important;
}

.bh-funnel-step:hover {
    background: #FFFFFF;
    border-color: var(--bh-admin-slate-300);
    box-shadow: 0 2px 4px rgba(8, 27, 51, 0.04);
    transform: translateY(-1px);
}

.bh-funnel-step__count {
    font-size: 20px;
    font-weight: 800;
    color: var(--bh-admin-navy);
    line-height: 1.2;
}

.bh-funnel-step__label {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--bh-admin-slate-500);
    margin-top: 2px;
}

.bh-funnel-step--highlight {
    background: #FEF2F2;
    border-color: #FECACA;
}

.bh-funnel-step--highlight .bh-funnel-step__count {
    color: #DC2626;
}

/* Card Container with Modern Header */
.bh-panel {
    background: #FFFFFF;
    border: 1px solid var(--bh-admin-slate-200);
    border-radius: 12px;
    box-shadow: var(--bh-admin-card-shadow);
    margin-bottom: 24px;
    overflow: hidden;
}

.bh-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid var(--bh-admin-slate-100);
}

.bh-panel-title {
    font-size: 15px;
    font-weight: 750;
    color: var(--bh-admin-navy);
    margin-bottom: 2px;
}

.bh-panel-subtitle {
    font-size: 12px;
    color: var(--bh-admin-slate-500);
    margin-bottom: 0;
}

.bh-panel-body {
    padding: 22px;
}

/* Graceful Empty State (Hallmark Standard) */
.bh-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 42px 20px;
    min-height: 260px;
}

.bh-empty-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--bh-admin-slate-100);
    color: var(--bh-admin-slate-400);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
}

.bh-empty-icon svg {
    width: 28px;
    height: 28px;
    stroke: currentColor;
    stroke-width: 1.6;
}

.bh-empty-title {
    font-size: 14.5px;
    font-weight: 700;
    color: var(--bh-admin-navy);
    margin-bottom: 4px;
}

.bh-empty-desc {
    font-size: 12px;
    color: var(--bh-admin-slate-500);
    max-width: 320px;
    line-height: 1.45;
    margin-bottom: 16px;
}

.bh-empty-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    background: var(--bh-admin-slate-100);
    color: var(--bh-admin-navy);
    border: 1px solid var(--bh-admin-slate-200);
    text-decoration: none !important;
    transition: all 0.15s ease;
}

.bh-empty-btn:hover {
    background: #FFFFFF;
    border-color: var(--bh-admin-slate-300);
    color: var(--bh-admin-berry);
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.05);
}

/* High-density Leaderboard Items */
.bh-leader-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid var(--bh-admin-slate-100);
    margin-bottom: 8px;
    background: #FFFFFF;
    transition: all 0.15s ease;
}

.bh-leader-item:hover {
    background: var(--bh-admin-slate-50);
    border-color: var(--bh-admin-slate-200);
}

.bh-leader-thumb {
    width: 40px;
    height: 40px;
    border-radius: 6px;
    overflow: hidden;
    background: var(--bh-admin-slate-100);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1px solid var(--bh-admin-slate-200);
}

.bh-leader-name {
    font-size: 13px;
    font-weight: 600;
    color: var(--bh-admin-navy);
    margin-bottom: 2px;
}

.bh-leader-val {
    font-size: 13px;
    font-weight: 750;
    color: var(--bh-admin-berry);
}

/* Custom Scrollbar */
.c-scrollbar-light::-webkit-scrollbar {
    width: 5px;
    height: 5px;
}
.c-scrollbar-light::-webkit-scrollbar-track {
    background: var(--bh-admin-slate-50);
}
.c-scrollbar-light::-webkit-scrollbar-thumb {
    background: var(--bh-admin-slate-300);
    border-radius: 3px;
}
.c-scrollbar-light::-webkit-scrollbar-thumb:hover {
    background: var(--bh-admin-slate-400);
}
</style>
