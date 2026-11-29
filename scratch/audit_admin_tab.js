const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const start = html.indexOf('id="tab-admin"');
const end = html.indexOf('<!-- /tab-admin -->');

console.log('tab-admin range:', start, 'to', end, 'length:', end - start);
const content = html.slice(start, end);

// Let's check sections
const sections = [
    'Mando Central SOC Online',
    'admin-kpi-grid',
    'adminSubTab-metrics',
    'adminSubTab-rules',
    'adminSubTab-mailboxes',
    'adminSubTab-scanner',
    'adminSubTab-logs',
    'adminTrafficChart',
    'adminRulesTable',
    'adminUsersTableBody',
    'adminScanTarget',
    'adminLogConsole'
];

sections.forEach(s => {
    console.log(s + ':', content.includes(s) ? 'FOUND' : 'MISSING');
});
