const checkout = document.querySelector('#checkout');
const searchBox = document.querySelector('#findDrug');
const results = document.querySelector('#matches');
const options = Array.from(lines.querySelector('select').options).slice(1);
const notes = document.querySelector('#notes');
let active = 0;
function closeResults(){
    results.hidden = true;
    searchBox.setAttribute('aria-expanded','false');
    searchBox.removeAttribute('aria-activedescendant');
}
function highlight(){
    for(const button of results.children){
        button.setAttribute('aria-selected',button === results.children[active]);
    }
    const current = results.children[active];
    if(current){
        searchBox.setAttribute('aria-activedescendant', current.id);
        current.scrollIntoView({block:'nearest'});
    }
}
function choose(option){
    let row = Array.from(lines.children).find(line => line.querySelector('select').value === option.value);
    if(row){
        row.querySelectorAll('input')[1].stepUp();
    } else {
        row = Array.from(lines.children).find(line => {
            const [name,qty,price] = line.querySelectorAll('input');
            return !name.value && !price.value && qty.value === '1';
        });
        if(!row && !add.disabled) row = add.onclick();
        if(!row){
            searchBox.setCustomValidity('No free lines. Complete or remove a line first.');
            searchBox.reportValidity();
            return;
        }
        const picker = row.querySelector('select');
        picker.value = option.value;
        picker.dispatchEvent(new Event('change',{bubbles:true}));
    }
    searchBox.setCustomValidity('');
    searchBox.value = '';
    closeResults();
    updateBill();
    const qty = row.querySelectorAll('input')[1];
    qty.focus();
    qty.select();
}
searchBox.oninput = () => {
    searchBox.setCustomValidity('');
    const terms = searchBox.value.trim().toLowerCase().split(/\s+/);
    results.replaceChildren();
    active = 0;
    for(const option of options){
        if(!terms.every(word => option.text.toLowerCase().includes(word))) continue;
        const button = document.createElement('button');
        button.type = 'button';
        button.id = 'match-' + option.value;
        button.setAttribute('role','option');
        button.textContent = option.text + ' · ' + money.format(option.dataset.price / 100);
        button.onclick = () => choose(option);
        results.append(button);
        if(results.children.length === 20) break;
    }
    if(!results.children.length) results.textContent = 'No matching stock. Check the spelling or receive a batch.';
    results.hidden = false;
    searchBox.setAttribute('aria-expanded','true');
    highlight();
};
searchBox.onkeydown = event => {
    if(!['ArrowDown','ArrowUp','Enter','Escape'].includes(event.key)) return;
    event.preventDefault();
    if(event.key === 'Escape'){
        searchBox.value = '';
        searchBox.setCustomValidity('');
        return closeResults();
    }
    if(results.hidden) searchBox.oninput();
    const count = results.children.length;
    if(!count) return;
    if(event.key === 'Enter') results.children[active].click();
    else {
        active = (active + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
        highlight();
    }
};
document.addEventListener('click',event => {
    if(!event.target.closest('.quick')) closeResults();
});
function findMedicine(){
    searchBox.focus();
    searchBox.select();
}
document.querySelector('#walkShortcut').onclick = () => {
    if(customer.value && !walkIn.checked && !confirm('Skip this customer name for this sale?')) return;
    walkIn.checked = true;
    syncCustomer();
    findMedicine();
};
document.querySelector('#payShortcut').onclick = () => {
    const method = checkout.querySelector('.methods input:checked') || checkout.querySelector('.methods input');
    method.focus();
    if(method.checked && method.value === 'Cash') checkout.elements.cash.focus();
};
notes.onclick = event => {
    const note = event.target.dataset.note;
    if(!note) return;
    checkout.elements.cash.value = note === 'Exact' ? (notes.dataset.total / 100).toFixed(2) : note;
    updateBill();
};
document.addEventListener('keydown',event => {
    if(event.ctrlKey || event.altKey || event.metaKey || event.isComposing) return;
    const key = event.key;
    const shortcuts = {F2:'payShortcut',F4:'walkShortcut'};
    if(['F2','F3','F4','F8'].includes(key)){
        event.preventDefault();
        if(event.repeat) return;
        if(key === 'F3') findMedicine();
        else if(key === 'F8') checkout.requestSubmit(checkout.querySelector(event.shiftKey ? '[name=print_bill]' : '.bill button[type=submit]'));
        else document.getElementById(shortcuts[key]).click();
        return;
    }
    if(event.target === customer && key === 'Enter'){
        event.preventDefault();
        if(customer.reportValidity()) findMedicine();
    }
    if(key === 'Enter' && event.target.matches('input') && event.target !== searchBox){
        event.preventDefault();
        if(event.target === checkout.elements.cash){
            checkout.querySelector('.bill button[type=submit]').focus();
        }
    }
    const row = event.target.closest('.drug');
    if(!row || event.target !== row.querySelectorAll('input')[1]) return;
    if(['+','-','Enter'].includes(key)){
        event.preventDefault();
        if(key === 'Enter') return findMedicine();
        if(key === '+') event.target.stepUp();
        else event.target.stepDown();
        updateBill();
    }
});
checkout.addEventListener('submit',event => {
    if(searchBox.value.trim()){
        event.preventDefault();
        searchBox.setCustomValidity('Choose a matching batch or clear this search before saving.');
        searchBox.reportValidity();
        return;
    }
    if(checkout.dataset.busy) event.preventDefault();
    checkout.dataset.busy = '1';
});
window.addEventListener('pageshow',()=>delete checkout.dataset.busy);


