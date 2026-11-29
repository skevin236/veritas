const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const start = html.indexOf('id="tab-admin"');
if (start === -1) {
    console.log('Error: id="tab-admin" not found');
    process.exit(1);
}

// Find next tab or section
const nextTab = html.indexOf('class="tab-content"', start + 20);
console.log('Start:', start, 'Next tab-content:', nextTab);
const tabContent = html.substring(start, nextTab !== -1 ? nextTab : start + 30000);
console.log('tab-admin length:', tabContent.length);

// Check key elements
const subviews = ['analytics', 'rules', 'users', 'scanner', 'logs'];
subviews.forEach(v => {
    const hasView = tabContent.includes('id="adminView-' + v + '"');
    console.log(`Sub-view ${v}: ${hasView ? 'PRESENT' : 'MISSING'}`);
});

const kpis = ['adminKpiTotalAudited', 'adminKpiThreats', 'adminKpiRules', 'adminKpiActiveUsers', 'adminKpiSLA', 'adminKpiAccuracy'];
kpis.forEach(k => {
    const hasKpi = tabContent.includes('id="' + k + '"');
    console.log(`KPI ${k}: ${hasKpi ? 'PRESENT' : 'MISSING'}`);
});
