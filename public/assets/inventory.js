'use strict';

const byId = id => document.getElementById(id);
const form = byId('product-form');
const submitButton = byId('submit');
const cancelButton = byId('cancel');
const order = byId('sort-order');
const fields = [...form.querySelectorAll('input[type="text"]')];
const money = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
const count = new Intl.NumberFormat('en-US');
const localDate = new Intl.DateTimeFormat('en-US', {
    year: 'numeric', month: 'short', day: 'numeric'
});
const localTime = new Intl.DateTimeFormat('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit' });

let inventory = initialInventory;
let editingId = null;
let noticeTimeout;

byId('today').textContent = localDate.format(new Date());

function render() {
    const { products, total_quantity, total_value } = inventory;
    const value = money.format(total_value);
    byId('total-value').textContent = value;
    document.querySelector('.overview').classList.toggle('large-numbers', value.length > 11 || total_quantity > 9999999);
    byId('product-count').textContent = count.format(products.length);
    byId('unit-count').textContent = count.format(total_quantity);
    byId('grand-total').textContent = value;
    byId('empty').hidden = products.length !== 0;

    const descending = order.value === 'desc';
    byId('date-heading').setAttribute('aria-sort', descending ? 'descending' : 'ascending');
    const fragment = document.createDocumentFragment();
    for (const product of descending ? products : [...products].reverse()) {
        const row = byId('row-template').content.firstElementChild.cloneNode(true);
        row.classList.toggle('editing', product.id === editingId);
        row.querySelector('.name').textContent = product.product_name;
        row.querySelector('.quantity').textContent = count.format(product.quantity_in_stock);
        row.querySelector('.price').textContent = money.format(product.price_per_item);
        row.querySelector('.total').textContent = money.format(product.total_value);

        const submitted = new Date(product.submitted_at);
        const time = row.querySelector('time');
        time.dateTime = product.submitted_at;
        time.textContent = localDate.format(submitted) + ' · ' + localTime.format(submitted);

        const edit = row.querySelector('.edit');
        edit.setAttribute('aria-label', 'Edit ' + product.product_name);
        edit.addEventListener('click', () => setForm(product));
        fragment.append(row);
    }
    byId('rows').replaceChildren(fragment);
}

function clearError(field) {
    field.classList.remove('is-invalid');
    field.removeAttribute('aria-invalid');
    byId(field.getAttribute('aria-describedby')).textContent = '';
}

function setForm(product = null) {
    editingId = product?.id ?? null;
    byId('form-title').textContent = product ? 'Edit product' : 'Product details';
    submitButton.querySelector('span').textContent = product ? 'Save changes' : 'Add product';
    submitButton.querySelector('use').setAttribute('href', product ? '#check' : '#plus');
    cancelButton.hidden = !product;
    byId('form-error').hidden = true;
    for (const field of fields) {
        field.value = product ? product[field.name] : '';
        clearError(field);
    }
    render();
    fields[0].focus();
    if (product) fields[0].select();
}

function showValidation(errors) {
    for (const field of fields) {
        const message = errors[field.name]?.[0];
        if (!message) continue;
        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
        byId(field.getAttribute('aria-describedby')).textContent = message;
    }
    form.querySelector('.is-invalid')?.focus();
}

function notify(message) {
    clearTimeout(noticeTimeout);
    byId('notice').textContent = message;
    noticeTimeout = setTimeout(() => { byId('notice').textContent = ''; }, 2600);
}

function setBusy(busy) {
    form.setAttribute('aria-busy', String(busy));
    submitButton.disabled = cancelButton.disabled = order.disabled = busy;
    fields.forEach(field => { field.readOnly = busy; });
    document.querySelectorAll('.edit').forEach(button => { button.disabled = busy; });
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submitButton.disabled) return;

    const updating = editingId !== null;
    const url = updating ? form.action + '/' + editingId : form.action;
    fields.forEach(clearError);
    byId('form-error').hidden = true;
    setBusy(true);

    try {
        const response = await fetch(url, {
            method: updating ? 'PATCH' : 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(Object.fromEntries(new FormData(form)))
        });
        if (response.status === 422) {
            showValidation((await response.json()).errors);
            return;
        }
        if (!response.ok) {
            const messages = {
                404: 'This product is no longer available. Refresh the page to see the current inventory.',
                419: 'Your session expired. Refresh the page and try again.'
            };
            throw new Error(messages[response.status] || 'Could not save the product. Please try again.');
        }
        inventory = await response.json();
        setForm();
        notify(updating ? 'Product updated' : 'Product added');
    } catch (error) {
        byId('form-error').textContent = error instanceof TypeError || error instanceof SyntaxError
            ? 'Unable to confirm the save. Check your connection and refresh the page.'
            : error.message;
        byId('form-error').hidden = false;
    } finally {
        setBusy(false);
    }
});

fields.forEach(field => field.addEventListener('input', () => clearError(field)));
cancelButton.addEventListener('click', () => setForm());
order.addEventListener('change', render);
render();
