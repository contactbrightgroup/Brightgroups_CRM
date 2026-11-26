document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
const addLine = document.querySelector('[data-add-line]');
addLine?.addEventListener('click', () => {
    const table = addLine.closest('fieldset').querySelector('tbody');
    const index = table.rows.length;
    if (index >= 50) return;
    const row = table.rows[0].cloneNode(true);
    for (const input of row.querySelectorAll('input')) {
        input.name = input.name.replace('[0]', '[' + index + ']');
        input.setAttribute('aria-label', input.getAttribute('aria-label').replace(/ 1$/, ' ' + (index + 1)));
        input.value = '';
    }
    table.append(row);
    row.querySelector('input').focus();
    addLine.disabled = table.rows.length >= 50;
});