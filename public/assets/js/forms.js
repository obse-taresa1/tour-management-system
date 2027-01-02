import {api, collection, ensureCsrf, clearCsrf} from './api.js';
import {h, field, button, repeatNames, nameRow, utc, dateLabel} from './ui.js';
import {details, roleName} from './views.js';

const dialog = document.querySelector('#dialog');
let submitAction = null;
export function modal(title, body, onSubmit = null, submitLabel = 'Save') {
  if (dialog.open) dialog.close();
  dialog.innerHTML = '<div class="dialog-head"><h2 id="dialog-title">' + h(title) + '</h2>' +
    '<button type="button" class="icon-button" data-action="close-dialog" aria-label="Close dialog">×</button></div>' +
    '<div class="dialog-body"><form id="modal-form" class="form-grid">' + body +
    '<p class="form-error" role="alert" hidden></p><div class="dialog-actions">' +
    '<button type="button" class="button" data-action="close-dialog">' + (onSubmit ? 'Cancel':'Close') + '</button>' +
    (onSubmit ? '<button class="button primary" type="submit">' + h(submitLabel) + '</button>' : '') + '</div></form></div>';
  submitAction = onSubmit;
  dialog.showModal();
}
export function closeModal() { if (dialog.open) dialog.close(); submitAction = null; }
dialog.addEventListener('close', () => { if (!dialog.open) submitAction = null; });
dialog.addEventListener('submit', async event => {
  event.preventDefault();
  if (!submitAction) return;
  const form = event.target, submit = form.querySelector('[type=submit]'), error = form.querySelector('.form-error');
  error.hidden = true; submit.disabled = true;
  try {
    const result = await submitAction(new FormData(form), form);
    if (result !== false) closeModal();
  } catch (err) { error.textContent = err.message || 'Something went wrong.'; error.hidden = false; }
  finally { submit.disabled = false; }
});
dialog.addEventListener('click', event => {
  const action = event.target.closest('[data-action]')?.dataset.action;
  if (action === 'add-name') {
    const list = dialog.querySelector('#names-list');
    if (list && list.children.length < 1000) {
      list.insertAdjacentHTML('beforeend', nameRow());
      list.lastElementChild.querySelector('input').focus();
    }
  }
  if (action === 'remove-name') {
    const row = event.target.closest('.repeat-row');
    if (row.parentElement.children.length > 1) row.remove();
  }
  if (action === 'close-dialog') closeModal();
});
dialog.addEventListener('change', event => {
  if (event.target.name === 'role') toggleGuideDetails(event.target.value);
});
function toggleGuideDetails(role) {
  const block = dialog.querySelector('[data-application-fields], [data-guide-details]');
  if (!block) return;
  block.hidden = role !== 'tour_guide';
  block.querySelectorAll('input,textarea').forEach(input => {
    input.required = !block.hidden; input.disabled = block.hidden;
  });
}
function applicationFields(r = {}) {
  return field('Phone number','phone_number',r.phone_number,{max:40,type:'tel'}) +
    field('Address','address',r.address,{max:500}) +
    field('Guide qualifications','qualifications',r.qualifications,{type:'textarea',max:2000}) +
    field('Years of experience','experience_years',r.experience_years ?? '',{type:'number',min:0,max:80}) +
    field('Languages spoken','languages_spoken',r.languages_spoken,{max:1000,hint:'Separate languages with commas.'}) +
    field('Professional biography','professional_details',r.professional_details,{type:'textarea',max:10000});
}
const guideDetails = () => '<div data-guide-details hidden>' +
  field('Professional details','professional_details','',{type:'textarea',required:false,max:10000}) + '</div>';
const roles = ['customer','tour_guide','manager','admin'].map(r => [r,roleName(r)]);
const values = fd => Object.fromEntries(fd.entries());
const participants = fd => fd.getAll('participant').map(n => ({full_name:String(n).trim()}));
const choices = (rows, label) => [['','Select…'], ...rows.map(r => [r.id,r[label] || '#' + r.id])];
const num = (fd,key) => Number(fd.get(key));
export function authForm(mode, done, switchMode) {
  const register = mode === 'register';
  const body = (register ? field('Full name','full_name','',{max:160,autocomplete:'name'}) : '') +
    field('Email address','email','',{type:'email',max:254,autocomplete:'email'}) +
    field('Password','password','',{type:'password',autocomplete:register ? 'new-password':'current-password',
      hint:register ? 'Use 12–72 bytes.' : ''}) +
    (register ? field('Confirm password','password_confirmation','',{type:'password',autocomplete:'new-password'}) +
      field('Account type','role','customer',{choices:roles.slice(0,2)}) +
      '<div class="form-grid" data-application-fields hidden>' + applicationFields() + '</div>' : '') +
    '<div class="muted">' + (register ? 'Already registered? ':'New to Waypoint? ') +
    button(register ? 'Sign in':'Create account', register ? 'switch-login':'switch-register') + '</div>';
  modal(register ? 'Create account':'Sign in', body, async fd => {
    const data = values(fd);
    if (register && data.password !== data.password_confirmation) throw new Error('Passwords do not match.');
    if (register && data.role === 'tour_guide') data.experience_years = Number(data.experience_years);
    await ensureCsrf();
    if (register) {
      await api('auth/register',{method:'POST',body:data});
      switchMode('login', data.role === 'tour_guide' ? 'Application submitted. Sign in to view its status.' : 'Account created. Sign in to continue.');
      return false;
    }
    const result = await api('auth/login',{method:'POST',body:data});
    await done(result.user);
  }, register ? 'Create account':'Sign in');
  toggleGuideDetails('customer');
}
export function profileForm(user, done) {
  modal('Edit profile', field('Full name','full_name',user.full_name,{max:160}) +
    field('Email address','email',user.email,{type:'email',max:254}), async fd => {
    await api('auth/profile',{method:'PATCH',body:values(fd)}); await done();
  });
}
export function passwordForm(done) {
  modal('Change password', field('Current password','current_password','',{type:'password',autocomplete:'current-password'}) +
    field('New password','new_password','',{type:'password',autocomplete:'new-password',hint:'Use 12–72 bytes.'}),
    async fd => { await api('auth/password',{method:'PATCH',body:values(fd)}); await done(); }, 'Change password');
}
export function userRoleForm(user, done) {
  modal('Change role · ' + user.full_name, field('Role','role',user.role,{choices:roles}) + guideDetails(), async fd => {
    const data = values(fd);
    if (data.role !== 'tour_guide' || !data.professional_details?.trim()) delete data.professional_details;
    await api('users/' + user.id + '/role',{method:'PATCH',body:data}); await done();
  });
  toggleGuideDetails(user.role);
}
export function confirmAction(title, text, action, label = 'Confirm') {
  modal(title, '<p>' + h(text) + '</p>', action, label);
}
export async function resourceForm(kind, record, done, user) {
  const r = record || {}, editing = Boolean(record);
  let body = '';
  if (kind === 'places') {
    body = field('Place name','name',r.name,{max:160}) +
      '<div class="two-col">' + field('City','city',r.city,{max:120}) + field('Country','country',r.country,{max:120}) + '</div>' +
      field('Description','description',r.description,{type:'textarea',max:10000}) +
      field('Image URL (optional)','image_url',r.image_url,{type:'url',required:false});
  } else if (kind === 'tours') {
    let owner = '';
    if (!editing && ['admin','manager'].includes(user?.role)) {
      const guides = await collection('guides','guides');
      owner = field('Owning guide','guide_id','',{choices:choices(guides.rows.filter(g => Number(g.is_active) && g.verification_status === 'approved'), 'full_name')});
    }
    body = owner + field('Title','title',r.title,{max:200}) + field('Description','description',r.description,{type:'textarea',max:10000});
  } else if (kind === 'packages') {
    const [plans, places] = await Promise.all([collection('tours','tours'), collection('places','places')]);
    body = field('Tour plan','plan_id',r.plan_id || '',{choices:choices(plans.rows,'title')}) +
      field('Package title','title',r.title,{max:200}) +
      field('Description','description',r.description,{type:'textarea',max:10000}) +
      '<div class="two-col">' + field('Price per person','price_per_person',r.price_per_person || '',
        {hint:'Decimal amount, e.g. 25.50'}) + field('Currency','currency',r.currency || 'USD',{max:3}) + '</div>' +
      field('Duration (minutes)','duration_minutes',r.duration_minutes || '',{type:'number',min:1,max:1000000}) +
      '<label class="check"><input type="checkbox" name="is_active"' + (r.is_active !== false ? ' checked':'') + '> Active package</label>' +
      '<div class="field"><strong>Included places</strong><div class="checks">' + places.rows.map(p =>
        '<label class="check"><input type="checkbox" name="place_id" value="' + h(p.id) + '"' +
        ((r.place_ids || []).map(Number).includes(Number(p.id)) ? ' checked':'') + '> ' + h(p.name) + '</label>').join('') +
      '</div><small class="hint">Select at least one place.</small></div>';
  } else if (kind === 'schedules') {
    const packages = await collection('management/packages','packages');
    body = field('Package','package_id',r.package_id || '',{choices:choices(packages.rows,'title'),
      hint:editing ? 'The package cannot be changed after creation.' : ''}) +
      '<div class="two-col">' + field('Starts at (UTC)','starts_at',utc(r.starts_at),{type:'datetime-local'}) +
      field('Ends at (UTC)','ends_at',utc(r.ends_at),{type:'datetime-local'}) + '</div>' +
      field('Departure location','departure_info',r.departure_info,{max:255}) +
      field('Return location','return_info',r.return_info,{max:255}) +
      field('Capacity','capacity',r.capacity || '',{type:'number',min:1,max:1000000}) +
      field('Status','status',r.status || 'open',{choices:['open','closed','cancelled'].map(v => [v,v])});
  }
  modal((editing ? 'Edit ':'Create ') + ({places:'place',tours:'tour plan',packages:'package',schedules:'schedule'}[kind]), body,
    async fd => {
      const data = values(fd);
      if (kind === 'tours' && data.guide_id) data.guide_id = Number(data.guide_id);
      if (kind === 'places') data.image_url = data.image_url || null;
      if (kind === 'packages') {
        data.plan_id = num(fd,'plan_id'); data.duration_minutes = num(fd,'duration_minutes');
        data.currency = data.currency.toUpperCase(); data.is_active = fd.has('is_active');
        data.place_ids = fd.getAll('place_id').map(Number); delete data.place_id;
        if (!data.place_ids.length) throw new Error('Select at least one place.');
      }
      if (kind === 'schedules') {
        data.package_id = num(fd,'package_id'); data.capacity = num(fd,'capacity');
        for (const key of ['starts_at','ends_at']) data[key] = data[key].length === 16 ? data[key] + ':00Z' : data[key] + 'Z';
      }
      await api(kind + (editing ? '/' + r.id : ''),{method:editing ? 'PUT':'POST',body:data});
      await done();
    }, editing ? 'Save changes':'Create');
}
export async function bookingForm(packageId, done, scheduleId = null) {
  const [pkg, schedules] = await Promise.all([
    api('packages/' + packageId), collection('schedules','schedules',{package_id:packageId})
  ]);
  const available = schedules.rows.filter(s => Number(s.available_seats) > 0);
  if (!available.length) { modal('No available departures','<p>There are no open departures with available seats for this package.</p>'); return; }
  modal('Book · ' + pkg.record.title,
    field('Departure','schedule_id',scheduleId || '',{choices:[['','Select a departure…'], ...available.map(s =>
      [s.id,dateLabel(s.starts_at) + ' · ' + s.available_seats + ' seats'])]}) + repeatNames(),
    async fd => {
      await api('bookings',{method:'POST',body:{package_id:Number(packageId),schedule_id:num(fd,'schedule_id'),participants:participants(fd)}});
      await done();
    }, 'Submit booking');
}
export function peopleForm(booking, done) {
  modal('Edit participants · #' + booking.id, repeatNames((booking.participants || []).map(p => p.full_name).concat(
    booking.participants?.length ? [] : [''])), async fd => {
    await api('bookings/' + booking.id + '/participants',{method:'PUT',body:{participants:participants(fd)}}); await done();
  });
}
export async function assignmentForm(scheduleId, remove, done) {
  const guides = remove ? (await api('management/schedules/' + scheduleId)).record.guides :
    (await collection('guides','guides',{available_for_schedule_id:scheduleId})).rows;
  modal((remove ? 'Remove guide from ':'Assign guide to ') + 'schedule #' + scheduleId,
    (guides.length ? '' : '<p>No ' + (remove ? 'assigned guides' : 'approved, active guides available for this schedule') + '.</p>') +
    field('Guide','guide_id','',{choices:[['','Select a guide…'], ...guides.map(g =>
      [g.id,g.full_name + (remove ? ' · ' + g.verification_status : '')])]}),
    async fd => {
      const id = num(fd,'guide_id');
      if (remove) await api('schedules/' + scheduleId + '/guides/' + id,{method:'DELETE'});
      else await api('schedules/' + scheduleId + '/guides',{method:'POST',body:{guide_id:id}});
      await done();
    }, remove ? 'Remove assignment':'Assign guide');
}
export function showDetails(title, record) { modal(title, details(record)); }
export async function showParticipants(id) {
  const result = await api('schedules/' + id + '/participants');
  const rows = result.participants;
  modal('Participants · schedule #' + id, rows.length ?
    '<div class="repeat-list">' + rows.map(p => '<div class="panel"><strong>' + h(p.full_name) + '</strong><div class="hint">Booking #' +
      h(p.booking_id) + '</div></div>').join('') + '</div>' : '<p>No reserved participants for this departure.</p>');
}
export {clearCsrf};

export function applicationEdit(application, done) {
  modal('Complete guide application', applicationFields(application), async fd => {
    const data = values(fd); data.experience_years = Number(data.experience_years);
    await api('guide-application/me',{method:'PUT',body:data}); await done();
  }, 'Submit application');
}
export function applicationReview(application, done) {
  const allowed = {pending:['approved','rejected'],approved:['suspended'],suspended:['approved']};
  const options = allowed[application.verification_status] || [];
  const history = (application.review_history || []).map(e =>
    '<p class="hint">' + h(e.previous_status + ' â†’ ' + e.new_status + ' Â· ' + e.reviewer_name + ' Â· ' + e.created_at) +
    (e.remarks ? '<br>' + h(e.remarks) : '') + '</p>').join('');
  const info = details({full_name:application.full_name,email:application.email,phone_number:application.phone_number,
    address:application.address,qualifications:application.qualifications,experience_years:application.experience_years,
    languages_spoken:application.languages_spoken,professional_biography:application.professional_details,
    status:application.verification_status,remarks:application.admin_remarks,reviewed_at:application.reviewed_at});
  modal('Guide application Â· ' + application.full_name, info + (history ? '<h3>Review history</h3>' + history : '') +
    (options.length ? field('Decision','status','',{choices:[['','Select a decisionâ€¦'],...options.map(s => [s,s]) ]}) +
      field('Remarks','remarks','',{type:'textarea',required:false,max:2000,hint:'Required for rejection or suspension.'}) : ''),
    options.length ? async fd => {
      await api('guide-applications/' + application.id,{method:'PATCH',body:values(fd)}); await done();
    } : null, 'Record decision');
}
