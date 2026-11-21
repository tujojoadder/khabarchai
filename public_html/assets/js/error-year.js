(function () { document.querySelectorAll('[data-error-year]').forEach(function (node) { node.textContent = String(new Date().getFullYear()); }); })();
