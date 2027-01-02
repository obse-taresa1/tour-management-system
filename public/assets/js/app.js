import {api, collection, clearCsrf} from './api.js';
import {externalView} from './external.js';
import {h, icon, badge, button, titleCase} from './ui.js';
import {labels, roleName, staff, navigation, canEdit, heading, dashboard, managerDashboard, listView, details, applicationView} from './views.js';
import {modal, closeModal, authForm, profileForm, passwordForm, userRoleForm, confirmAction,
  resourceForm, bookingForm, peopleForm, assignmentForm, showDetails, showParticipants, applicationEdit, applicationReview} from './forms.js';

const content = document.querySelector('#content');
const nav = document.querySelector('#navigation');
const sidebar = document.querySelector('#sidebar');
const menu = document.querySelector('#menu-toggle');
let user = null, current = 'dashboard', rows = [], refs = {}, search = '', statusFilter = '', generation = 0, toastTimer;
const listPaths = {places:'places',tours:'tours',packages:'packages',schedules:'management/schedules',
  guides:'guides',bookings:'bookings',users:'users',assigned:'guides/me/schedules',applications:'guide-applications'};
let application = null;

function toast(message) {
  const el = document.querySelector('#toast'); el.textContent = message; el.classList.add('show');
  clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove('show'), 4500);
}
function toggleMenu(open) {
  sidebar.classList.toggle('open',open); menu.setAttribute('aria-expanded',String(open));
}
menu.addEventListener('click', () => toggleMenu(!sidebar.classList.contains('open')));
function shell() {
  const items = navigation(user);
  nav.innerHTML = items.map(k => '<a class="nav-link' + (current === k ? ' active':'') + '" href="#' + k +
    '"' + (current === k ? ' aria-current="page"':'') + '>' + icon(k) + h(labels[k]) + '</a>').join('');
  document.querySelector('#crumb').textContent = labels[current] || 'Dashboard';
  document.querySelector('#sidebar-bottom').innerHTML = '<div class="sidebar-note"><strong>Tour Management</strong>' +
    h(roleName(user?.role)) + ' workspace</div>';
  document.querySelector('#account').innerHTML = user ?
    '<span class="avatar" aria-hidden="true">' + h(user.full_name.slice(0,1).toUpperCase()) + '</span>' +
    '<span class="account-text"><strong>' + h(user.full_name) + '</strong><small>' + h(roleName(user.role)) + '</small></span>' +
    button('Sign out','logout') : button('Sign in','login') + button('Create account','register','', 'primary');
}
function resolveRoute() {
  const requested = location.hash.slice(1) || 'dashboard';
  if (user?.role === 'tour_guide' && user.verification_status !== 'approved') {
    current = requested === 'profile' ? 'profile' : 'application'; return;
  }
  current = navigation(user).includes(requested) ? requested : 'dashboard';
}
async function refreshUser() {
  try { user = (await api('auth/me')).user; }
  catch (error) { if (error.status === 401) user = null; else throw error; }
}
async function signedIn() {
  await refreshUser(); closeModal(); location.hash = '#dashboard'; await render(); toast('Signed in successfully.');
}
function auth(mode) {
  authForm(mode, signedIn, (next, message) => { auth(next); if (message) toast(message); });
}
async function loadList(kind) {
  let path = listPaths[kind];
  if (kind === 'tours' && user?.role === 'tour_guide') path = 'guides/me/tours';
  if (kind === 'packages' && staff(user)) path = 'management/packages';
  if (kind === 'assigned') return {rows:(await api(path)).schedules || [],truncated:false};
  return collection(path, kind === 'assigned' ? 'schedules' : kind);
}
async function dashboardMetrics() {
  const kinds = staff(user) ? (user.role === 'admin' ? ['users','guides','places','bookings'] : ['packages','schedules','guides','bookings']) :
    user?.role === 'tour_guide' ? ['assigned','tours'] :
    user?.role === 'customer' ? ['places','packages','bookings'] : ['places','packages','tours'];
  return Promise.all(kinds.map(async kind => {
    try {
      const path = kind === 'assigned' ? 'guides/me/schedules' : kind === 'tours' && user?.role === 'tour_guide' ?
        'guides/me/tours' : kind === 'packages' && staff(user) ? 'management/packages' : listPaths[kind];
      const data = await api(path, {query:kind === 'assigned' ? {} : {limit:100,offset:0}});
      const count = (data[kind === 'assigned' ? 'schedules' : kind] || []).length;
      return {kind,count:count === 100 && kind !== 'assigned' ? '100+' : count};
    }
    catch { return {kind,count:'—'}; }
  }));
}
async function render() {
  const id = ++generation;
  if (user?.role === 'tour_guide') {
    try {
      application = (await api('guide-application/me')).application;
      user.verification_status = application.verification_status;
    } catch (error) {
      user.verification_status = 'pending';
      application = null;
      if (id === generation) toast(error.message);
    }
    if (id !== generation) return;
  } else { application = null; }
  resolveRoute(); shell(); toggleMenu(false); search = ''; statusFilter = ''; rows = []; refs = {};
  content.innerHTML = '<p class="loading">Loading workspace…</p>';
  try {
    if (current === 'application') {
      content.innerHTML = application ? applicationView(application) :
        '<div class="error-box"><p>Unable to load the application.</p>' + button('Try again','application-refresh') + '</div>';
      return;
    }
    if (current === 'dashboard') {
      if (user?.role === 'manager') {
        const {overview} = await api('management/overview');
        if (id === generation) content.innerHTML = managerDashboard(overview);
        return;
      }
      const metrics = await dashboardMetrics();
      if (id !== generation) return;
      content.innerHTML = dashboard(user, metrics); return;
    }
    if (current === 'external') {
      const container = document.createElement('div');
      content.replaceChildren(container);
      await externalView(container);
      return;
    }
    if (current === 'profile') {
      const u = user;
      content.innerHTML = heading('profile') + '<section class="panel"><h2>Account details</h2>' +
        details({full_name:u.full_name,email:u.email,role:roleName(u.role),...(u.professional_details ? {professional_details:u.professional_details} : {})}) +
        '<div class="actions" style="margin-top:18px">' + button('Edit profile','profile-edit','','primary') +
        button('Change password','password') + '</div></section>'; return;
    }
    const kind = current;
    const result = await loadList(kind);
    if (id !== generation) return;
    rows = result.rows;
    if (kind === 'schedules' || kind === 'assigned') {
      try {
        const packages = await collection(staff(user) ? 'management/packages':'packages','packages');
        if (id !== generation) return;
        refs.packages = packages.rows;
      } catch { refs.packages = []; }
    }
    if (id !== generation) return;
    const create = canEdit(kind,user) ? '<button class="button primary" data-action="create">' + icon('plus') + ' Create ' +
      h({places:'place',tours:'tour plan',packages:'package',schedules:'schedule'}[kind]) + '</button>' : '';
    content.innerHTML = heading(kind,create) + '<div class="toolbar"><input id="list-search" type="search" placeholder="Search ' +
      h(labels[kind].toLowerCase()) + '…" aria-label="Search ' + h(labels[kind]) + '">' + (kind === 'applications' ? '<select id="application-filter" aria-label="Filter by status"><option value="">All statuses</option>' +
        ['pending','approved','rejected','suspended'].map(s => '<option value="' + s + '">' + titleCase(s) + '</option>').join('') + '</select>' : '') + '</div>' +
      (result.truncated ? '<p class="hint">Showing the first 2,000 records.</p>' : '') +
      '<div id="list-results"></div>';
    updateList();
  } catch (error) {
    if (id !== generation) return;
    content.innerHTML = '<div class="error-box"><h2>Unable to load workspace</h2><p>' + h(error.message) +
      '</p>' + button('Try again','retry') + '</div>';
  }
}
function updateList() {
  const target = document.querySelector('#list-results');
  if (target) target.innerHTML = listView(current, statusFilter ? rows.filter(r => r.verification_status === statusFilter) : rows,user,refs,search);
}
document.addEventListener('input', event => {
  if (event.target.id === 'list-search') { search = event.target.value; updateList(); }
});
document.addEventListener('change', event => {
  if (event.target.id === 'application-filter') { statusFilter = event.target.value; updateList(); }
});
function record(id) {
  const item = rows.find(r => String(r.id) === String(id));
  if (!item) throw new Error('Record is no longer available. Refresh the page.');
  return item;
}
async function done(message = 'Changes saved.') { closeModal(); await render(); toast(message); }
document.addEventListener('click', async event => {
  const link = event.target.closest('.nav-link');
  if (link) toggleMenu(false);
  const el = event.target.closest('[data-action]');
  if (!el) return;
  const action = el.dataset.action, id = el.dataset.id;
  if (['close-dialog','add-name','remove-name'].includes(action)) return;
  try {
    if (action === 'login' || action === 'switch-login') return auth('login');
    if (action === 'register' || action === 'switch-register') return auth('register');
    if (action === 'logout') {
      await api('auth/logout',{method:'POST'}); clearCsrf(); user = null;
      location.hash = '#dashboard'; await render(); toast('Signed out.'); return;
    }
    if (action === 'retry' || action === 'application-refresh') return await render();
    if (action === 'application-edit') return applicationEdit(application, () => done('Application submitted.'));
    if (action === 'review-application') {
      const result = await api('guide-applications/' + id);
      return applicationReview(result.application, () => done('Review recorded.'));
    }
    if (action === 'profile-edit') return profileForm(user, async () => { await refreshUser(); await done(); });
    if (action === 'password') return passwordForm(() => done('Password changed.'));
    if (action === 'create') return await resourceForm(current,null,() => done('Record created.'),user);
    const r = record(id);
    if (action === 'detail') {
      let item = {...r};
      if (current === 'packages' && item.place_ids) {
        try {
          const places = await collection('places','places');
          item.places = item.place_ids.map(pid => places.rows.find(p => Number(p.id) === Number(pid))?.name || '#' + pid);
        } catch { /* IDs remain available. */ }
      }
      return showDetails(labels[current] + ' · #' + id,item);
    }
    if (action === 'edit') return await resourceForm(current,r,() => done(),user);
    if (action === 'delete') return confirmAction('Delete record',
      'Delete this record? Referenced records may not be deleted.', async () => {
        await api(current + '/' + id,{method:'DELETE'}); await done('Record deleted.');
      },'Delete');
    if (action === 'book') return await bookingForm(id,() => done('Booking request submitted.'));
    if (action === 'book-schedule') return await bookingForm(r.package_id,() => done('Booking request submitted.'),id);
    if (action === 'edit-people') return peopleForm(r,() => done('Participants updated.'));
    if (action.startsWith('status-')) {
      const status = action.slice(7);
      return confirmAction('Update booking status','Change booking #' + id + ' to ' + status + '?',async () => {
        await api('bookings/' + id + '/status',{method:'PATCH',body:{status}}); await done('Booking updated.');
      },titleCase(status));
    }
    if (action === 'assign' || action === 'unassign') return await assignmentForm(id,action === 'unassign',() => done('Guide assignment updated.'));
    if (action === 'participants') return await showParticipants(id);
    if (action === 'user-role') return userRoleForm(r,() => done('Role updated.'));
    if (action === 'user-active') return confirmAction(r.is_active ? 'Deactivate account':'Activate account',
      'Change access for ' + r.full_name + '?',async () => {
        await api('users/' + id + '/status',{method:'PATCH',body:{is_active:!r.is_active}}); await done('Account status updated.');
      });
  } catch (error) { toast(error.message || 'Something went wrong.'); }
});
window.addEventListener('hashchange', render);
try { await refreshUser(); } catch (error) { toast(error.message); }
await render();
