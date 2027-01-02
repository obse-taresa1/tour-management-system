export const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, c => ({
  '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
}[c]));
export const h = escapeHtml;
const paths = {
  dashboard:'<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="3" y="14" width="8" height="7" rx="2"/><rect x="14" y="11" width="7" height="10" rx="2"/>',
  places:'<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
  tours:'<circle cx="12" cy="12" r="9"/><path d="m16 8-2 6-6 2 2-6Z"/>',
  packages:'<path d="m3 7 9-4 9 4-9 5Z M3 7v10l9 4 9-4V7 M12 12v9"/>',
  schedules:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-14 4h3m4 0h3"/>',
  guides:'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
  bookings:'<path d="M5 3h14v18l-3-2-4 2-4-2-3 2Z M8 8h8m-8 4h8"/>',
  users:'<circle cx="9" cy="8" r="3"/><path d="M2 20v-2a7 7 0 0 1 14 0v2m1-15a3 3 0 0 1 0 6m2 3a6 6 0 0 1 3 6"/>',
  profile:'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="9" r="3"/><path d="M5 19a8 8 0 0 1 14 0"/>',
  assigned:'<path d="M4 19c4-8 6 0 10-8s5-6 6-6"/><circle cx="4" cy="19" r="2"/><circle cx="20" cy="5" r="2"/>',
  participants:'<circle cx="8" cy="8" r="3"/><path d="M2 20a6 6 0 0 1 12 0m2-15a3 3 0 0 1 0 6m2 4a5 5 0 0 1 4 5"/>',
  plus:'<path d="M12 5v14M5 12h14"/>',
  arrow:'<path d="M4 12h15m-6-6 6 6-6 6"/>',
  close:'<path d="m6 6 12 12M18 6 6 18"/>',
  search:'<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>'
};
export const icon = name => '<svg viewBox="0 0 24 24" aria-hidden="true">' + (paths[name] || paths.dashboard) + '</svg>';
export const titleCase = value => String(value || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
export const badge = value => '<span class="badge ' + h(value) + '">' + h(titleCase(value)) + '</span>';
export const button = (label, action, id = '', style = 'small') =>
  '<button type="button" class="button ' + h(style) + '" data-action="' + h(action) + '" data-id="' + h(id) + '">' + h(label) + '</button>';
export function field(label, name, value = '', options = {}) {
  const {type = 'text', required = true, choices, hint = '', max, min, step, autocomplete} = options;
  const attrs = ' name="' + h(name) + '"' + (required ? ' required' : '') +
    (max != null ? (type === 'number' ? ' max="' : ' maxlength="') + h(max) + '"' : '') + (min != null ? ' min="' + h(min) + '"' : '') +
    (step != null ? ' step="' + h(step) + '"' : '') + (autocomplete ? ' autocomplete="' + h(autocomplete) + '"' : '');
  let control;
  if (choices) control = '<select' + attrs + '>' + choices.map(([key, text]) =>
    '<option value="' + h(key) + '"' + (String(key) === String(value) ? ' selected' : '') + '>' + h(text) + '</option>').join('') + '</select>';
  else if (type === 'textarea') control = '<textarea' + attrs + '>' + h(value) + '</textarea>';
  else control = '<input type="' + h(type) + '"' + attrs + ' value="' + h(value) + '">';
  return '<label>' + h(label) + control + (hint ? '<small>' + h(hint) + '</small>' : '') + '</label>';
}
export function repeatNames(names = ['']) {
  return '<div class="field"><strong>Participants</strong><div class="repeat-list" id="names-list">' +
    names.map(nameRow).join('') + '</div><div>' + button('Add participant', 'add-name') + '</div></div>';
}
export function nameRow(name = '') {
  return '<div class="repeat-row"><input name="participant" aria-label="Participant full name" required maxlength="160" value="' +
    h(name) + '">' + button('Remove', 'remove-name') + '</div>';
}
export const utc = value => value ? String(value).replace(' ', 'T').replace(/Z$/, '').slice(0,16) : '';
export function dateLabel(value) {
  if (!value) return '—';
  const iso = String(value).replace(' ', 'T').replace(/Z$/, '') + 'Z';
  const date = new Date(iso);
  return Number.isNaN(date.getTime()) ? String(value) :
    new Intl.DateTimeFormat(undefined, {dateStyle:'medium', timeStyle:'short', timeZone:'UTC'}).format(date) + ' UTC';
}
