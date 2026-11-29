const fs = require('fs');

const html = fs.readFileSync('index.html', 'utf8');

const cssClasses = [
    'admin-kpi-grid',
    'admin-kpi-badge',
    'admin-tabs-nav',
    'admin-tab-btn',
    'admin-subview',
    'admin-analytics-grid',
    'admin-chart-wrapper',
    'admin-chart-tooltip',
    'admin-table',
    'admin-status-pill',
    'admin-scanner-box',
    'admin-scan-metric',
    'admin-terminal-log'
];

cssClasses.forEach(cls => {
    const hasCss = html.includes('.' + cls);
    console.log('.' + cls + ':', hasCss ? 'PRESENT' : 'MISSING');
});
