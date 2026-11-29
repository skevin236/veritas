const fs = require('fs');

const html = fs.readFileSync('index.html', 'utf8');

const requiredIds = [
    'tab-admin',
    'adminKpiTotalAudited',
    'adminKpiThreats',
    'adminKpiRules',
    'adminKpiUsers',
    'adminSubTab-metrics',
    'adminSubTab-rules',
    'adminSubTab-mailboxes',
    'adminSubTab-scanner',
    'adminSubTab-logs',
    'admin-subview-metrics',
    'adminTrafficChart',
    'admin-subview-rules',
    'adminRuleSearch',
    'adminRulesTable',
    'adminRulesTableBody',
    'admin-subview-mailboxes',
    'adminUsersTableBody',
    'admin-subview-scanner',
    'adminScanTarget',
    'adminScanResultBox',
    'admin-subview-logs',
    'adminLogConsole',
    'adminScansTableBody',
    'adminPortalModal',
    'adminPortalTitle',
    'adminPortalRole',
    'adminPortalUser',
    'adminPortalKey',
    'addUserModal',
    'addRuleModal',
    'sentinelMascot',
    'sentinelChatDrawer'
];

let missing = 0;
requiredIds.forEach(id => {
    if (!html.includes('id="' + id + '"')) {
        console.error('❌ MISSING ID:', id);
        missing++;
    }
});

if (missing === 0) {
    console.log('✅ ALL', requiredIds.length, 'REQUIRED DOM ELEMENTS ARE 100% PRESENT!');
} else {
    console.error('Total missing IDs:', missing);
}
