const fs = require('fs');

let html = fs.readFileSync('index.html', 'utf8');

const adminStyles = `
        /* ==========================================================================
           ESTILOS MAESTROS: PANEL DE ADMINISTRADOR & CENTRO DE MANDO SOC
           ========================================================================== */
        .admin-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .admin-kpi-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            letter-spacing: 0.04em;
        }

        .admin-kpi-badge.positive {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .admin-kpi-badge.danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .admin-kpi-badge.safe {
            background: rgba(2, 132, 199, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(2, 132, 199, 0.3);
        }

        .admin-tabs-nav {
            display: flex;
            gap: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 1.5rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }

        .admin-tab-btn {
            background: transparent;
            border: 1px solid transparent;
            color: var(--text-muted);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .admin-tab-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .admin-tab-btn.active {
            color: #38bdf8;
            background: rgba(2, 132, 199, 0.12);
            border-color: rgba(56, 189, 248, 0.35);
            box-shadow: 0 0 15px rgba(2, 132, 199, 0.15);
        }

        .admin-subview {
            display: none;
            animation: fadeInAdmin 0.25s ease-out forwards;
        }

        .admin-subview.active {
            display: block;
        }

        @keyframes fadeInAdmin {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .admin-analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 992px) {
            .admin-analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        .admin-chart-wrapper {
            position: relative;
            width: 100%;
            height: 240px;
            margin-top: 1rem;
        }

        .admin-svg-chart {
            width: 100%;
            height: 100%;
            overflow: visible;
        }

        .admin-chart-tooltip {
            position: absolute;
            background: rgba(13, 20, 36, 0.95);
            border: 1px solid rgba(56, 189, 248, 0.4);
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            pointer-events: none;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.6);
            display: none;
            z-index: 20;
            white-space: nowrap;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            text-align: left;
        }

        .admin-table th {
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.03);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.72rem;
        }

        .admin-table td {
            padding: 12px 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            color: var(--text-light, #e2e8f0);
            vertical-align: middle;
        }

        .admin-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .admin-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.03em;
        }

        .admin-status-pill.active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .admin-status-pill.inactive {
            background: rgba(148, 163, 184, 0.12);
            color: #94a3b8;
            border: 1px solid rgba(148, 163, 184, 0.25);
        }

        .admin-status-pill.danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .admin-scanner-box {
            background: rgba(13, 20, 36, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .admin-scan-metric {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .admin-scan-metric .label {
            font-size: 0.72rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
        }

        .admin-scan-metric .val {
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffffff;
            font-family: var(--font-mono, monospace);
        }

        .admin-terminal-log {
            background: #050811;
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 10px;
            padding: 1rem;
            font-family: 'Consolas', 'Fira Code', monospace;
            font-size: 0.78rem;
            line-height: 1.6;
            max-height: 420px;
            overflow-y: auto;
            color: #94a3b8;
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.7);
        }

        .admin-terminal-log .log-line {
            display: flex;
            gap: 12px;
            padding: 3px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.02);
        }

        .admin-terminal-log .log-time {
            color: #64748b;
            flex-shrink: 0;
        }

        .admin-terminal-log .log-type-alert { color: #f87171; font-weight: 700; }
        .admin-terminal-log .log-type-block { color: #fb923c; font-weight: 700; }
        .admin-terminal-log .log-type-allow { color: #34d399; font-weight: 700; }
        .admin-terminal-log .log-type-info { color: #38bdf8; font-weight: 700; }
`;

// Insert into <style> before </style>
const styleEndIdx = html.indexOf('</style>');
if (styleEndIdx !== -1) {
    html = html.substring(0, styleEndIdx) + '\n' + adminStyles + '\n' + html.substring(styleEndIdx);
    fs.writeFileSync('index.html', html, 'utf8');
    console.log('✅ Injected comprehensive admin styles into index.html');
} else {
    console.error('❌ Could not find </style>');
}
