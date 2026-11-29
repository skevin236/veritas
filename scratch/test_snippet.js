const fs = require('fs');
const vm = require('vm');

let code = "selectEmail(interceptedEmails[0]);";
const hashNavSnippet = `
            // Soporte para apertura directa vía URL hash (#admin o ?tab=admin)
            const urlHash = (window.location.hash || '').replace('#', '').toLowerCase();
            const urlParams = new URLSearchParams(window.location.search);
            if (urlHash === 'admin' || urlHash === 'portal-interno' || urlParams.get('tab') === 'admin') {
                setTimeout(() => switchTab('admin'), 80);
            }
`;

const res = code.replace('selectEmail(interceptedEmails[0]);', 'selectEmail(interceptedEmails[0]);\n' + hashNavSnippet);
console.log('Result:');
console.log(res);

new vm.Script(res);
console.log('Valid!');
