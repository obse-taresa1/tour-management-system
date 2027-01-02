import {h, field} from './ui.js';
export {h, field};
export const btn = (label, action, id = '', style = '') =>
  '<button type="button" class="btn ' + h(style) + '" data-action="' + h(action) + '" data-id="' + h(id) + '">' + h(label) + '</button>';
export const link = (label, route, style = '') => '<a class="btn ' + h(style) + '" href="#' + h(route) + '">' + h(label) + '</a>';
export const tag = (value, mock = false) => '<span class="tag ' + (mock ? 'mock' : h(value)) + '">' + h(value) + '</span>';
export const heading = (title, text, eyebrow = 'Travel explorer') => '<div class="page-heading"><div class="eyebrow">' + h(eyebrow) +
  '</div><h1>' + h(title) + '</h1><p>' + h(text) + '</p></div>';
export const empty = text => '<div class="empty">' + h(text) + '</div>';
export const details = obj => '<dl class="details">' + Object.entries(obj).filter(([,v]) => v != null && v !== '').map(([k,v]) =>
  '<dt>' + h(k) + '</dt><dd>' + h(v) + '</dd>').join('') + '</dl>';
export const money = (price, currency) => price == null ? 'Price unavailable' : String(price) + ' ' + String(currency || '');
export const dateTime = value => {
  if (!value) return '—';
  const d = new Date(value.includes('T') ? value : value.replace(' ','T') + 'Z');
  return Number.isNaN(d.getTime()) ? value : d.toLocaleString(undefined,{dateStyle:'medium',timeStyle:'short',timeZone:'UTC'}) + ' UTC';
};
let timer, generation = 0;
export function notify(message) {
  const n = document.querySelector('#notice'); n.textContent = message;
  clearTimeout(timer); timer = setTimeout(() => { n.textContent = ''; },4500);
}
const dialog = document.querySelector('#tourist-dialog');
export function closeDialog() { generation++; if (dialog.open) dialog.close(); }
export function openDialog(title, content, submit = null, label = 'Save') {
  const version = ++generation;
  if (dialog.open) dialog.close();
  dialog.innerHTML = '<div class="dialog-head"><h2 id="dialog-title">' + h(title) + '</h2>' +
    '<button type="button" class="btn small" data-dialog-close aria-label="Close dialog">Close</button></div>' +
    '<form class="form-grid">' + content + '<p class="error" role="alert" hidden></p>' +
    (submit ? '<button class="btn primary" type="submit">' + h(label) + '</button>' : '') + '</form>';
  dialog.querySelector('[data-dialog-close]').onclick = closeDialog;
  dialog.querySelector('form').onsubmit = async event => {
    event.preventDefault();
    if (!submit) return;
    const form = event.currentTarget, error = form.querySelector('.error'), button = form.querySelector('[type=submit]');
    error.hidden = true; button.disabled = true;
    try { await submit(new FormData(form), form); if (generation === version) closeDialog(); }
    catch (e) { if (generation === version) { error.textContent = e.message; error.hidden = false; } }
    finally { button.disabled = false; }
  };
  dialog.showModal();
}
dialog.addEventListener('click', event => {
  if (event.target.closest('[data-add-person]')) {
    const list = dialog.querySelector('[data-people]');
    if (list && list.children.length < 100) list.insertAdjacentHTML('beforeend', personRow(''));
  }
  const remove = event.target.closest('[data-remove-person]');
  if (remove && dialog.querySelector('[data-people]').children.length > 1) remove.closest('.participant-row').remove();
});
function personRow(name) {
  return '<div class="participant-row"><input name="participant" required maxlength="160" aria-label="Participant full name" value="' +
    h(name) + '"><button type="button" class="btn small" data-remove-person>Remove</button></div>';
}
export function people(names = ['']) {
  return '<div><strong>Participants</strong><div data-people>' + (names.length ? names : ['']).map(personRow).join('') +
    '</div><button type="button" class="btn small" data-add-person>Add participant</button></div>';
}
export const namesFrom = fd => fd.getAll('participant').map(full_name => ({full_name:String(full_name).trim()}));
export const formObject = fd => Object.fromEntries(fd.entries());
