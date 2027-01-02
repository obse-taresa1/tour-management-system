import {api, collection, clearCsrf} from './api.js';
import {h, field, btn, link, tag, heading, empty, details, money, dateTime, openDialog,
  closeDialog, notify, people, namesFrom, formObject} from './tourist-common.js';
import {servicesPage, bindServices} from './tourist-services.js';

const page = document.querySelector('#page');
const account = document.querySelector('#account-actions');
const nav = document.querySelector('#site-nav');
const menu = document.querySelector('#menu-button');
let user = null, generation = 0, bookingRows = [], externalRows = [];
const customer = () => user?.role === 'customer';
const go = route => { if (location.hash === '#' + route) render(); else location.hash = route; };
function closeMenu() { nav.classList.remove('open'); menu.setAttribute('aria-expanded','false'); }
menu.onclick = () => { const open = nav.classList.toggle('open'); menu.setAttribute('aria-expanded',String(open)); };
nav.addEventListener('click',closeMenu);
async function refreshUser() {
  try { user = (await api('auth/me')).user; }
  catch (e) { if (e.status === 401) user = null; else throw e; }
}
function shell(route) {
  account.innerHTML = customer() ? link('Dashboard','dashboard','small') + link('History','history','small') + btn('Sign out','logout','','small') :
    user ? btn('Sign out','logout','','small') : btn('Sign in','login','','small') + btn('Register','register','','primary small');
  nav.querySelectorAll('a').forEach(a => {
    const selected = a.hash === '#' + route || (route === 'destination' && a.hash === '#destinations') ||
      (route === 'tour' && a.hash === '#tours') || (['hotels','restaurants','taxi'].includes(route) && a.hash === '#services');
    if (selected) a.setAttribute('aria-current','page'); else a.removeAttribute('aria-current');
  });
}
function authForm(register = false) {
  const content = (register ? field('Full name','full_name','',{max:160,autocomplete:'name'}) : '') +
    field('Email','email','',{type:'email',autocomplete:'email'}) +
    field('Password','password','',{type:'password',autocomplete:register ? 'new-password' : 'current-password'}) +
    (register ? field('Confirm password','password_confirmation','',{type:'password',autocomplete:'new-password'}) +
      '<small>Use 12 to 72 bytes for your password.</small>' : '');
  openDialog(register ? 'Create a customer account' : 'Customer sign in',content,async fd => {
    const data = formObject(fd);
    if (register) await api('auth/register',{method:'POST',body:{...data,role:'customer'}});
    const result = await api('auth/login',{method:'POST',body:{email:data.email,password:data.password}});
    user = result.user; closeDialog(); shell(currentRoute().route);
    notify(customer() ? 'Signed in successfully.' : 'This website is for customer accounts.');
    await render();
  },register ? 'Create account' : 'Sign in');
  const form = document.querySelector('#tourist-dialog form');
  form.insertAdjacentHTML('beforeend',btn(register ? 'Already registered? Sign in' : 'Create an account',register ? 'login' : 'register','','small'));
}
function requireCustomer() {
  if (customer()) return true;
  if (user) notify('Sign out of the staff account to use customer features.');
  else authForm();
  return false;
}
function cardArt(i) { return '<div class="card-art tone-' + (i % 3) + '" role="img" aria-label="Illustrated landscape"></div>'; }
function placeCards(rows) {
  return rows.length ? '<div class="cards">' + rows.map((r,i) => '<article class="card">' + cardArt(i) +
    '<div class="card-body"><span class="eyebrow">' + h(r.city + ' · ' + r.country) + '</span><h3>' + h(r.name) +
    '</h3><p>' + h(r.description) + '</p><div class="actions">' + link('Explore destination','destination/' + r.id,'small') +
    '</div></div></article>').join('') + '</div>' : empty('No destinations found.');
}
function tourCards(rows) {
  return rows.length ? '<div class="cards">' + rows.map((r,i) => '<article class="card">' + cardArt(i + 1) +
    '<div class="card-body"><span class="eyebrow">Tour package</span><h3>' + h(r.title) + '</h3><p>' + h(r.description) +
    '</p><strong>' + h(money(r.price_per_person,r.currency)) + ' / person</strong><span class="muted">' +
    h(r.duration_minutes) + ' minutes</span><div class="actions">' + link('View schedules','tour/' + r.id,'small') +
    '</div></div></article>').join('') + '</div>' : empty('No tour packages available.');
}
function section(title, html, route = '', label = 'View all') {
  return '<section class="section"><div class="section-head"><h2>' + h(title) + '</h2>' +
    (route ? link(label,route,'small') : '') + '</div>' + html + '</section>';
}
function searchForm(q = '') {
  return '<form id="destination-search" class="toolbar"><input name="q" aria-label="Search destinations" placeholder="Search by destination, city or country" value="' +
    h(q) + '"><button class="btn primary">Search</button></form>';
}
async function home() {
  const [places,tours] = await Promise.all([api('places',{query:{limit:6}}),api('packages',{query:{limit:3}})]);
  return '<section class="hero"><div class="hero-copy"><div class="eyebrow">Waypoint travel explorer</div>' +
    '<h1>Find your next journey.</h1><p>Discover destinations, explore guided tours and arrange the details of your trip in one place.</p>' +
    '<div class="actions">' + link('Explore destinations','destinations','gold') + link('Browse tours','tours','small') +
    '</div></div><div class="hero-art" role="img" aria-label="Illustrated mountain landscape"></div></section>' +
    section('Discover destinations',placeCards(places.places),'destinations') +
    section('Explore tour packages',tourCards(tours.packages),'tours');
}
async function destinations(q) {
  const {rows,truncated} = await collection('places','places',q ? {search:q} : {});
  return heading('Destinations','Browse places by name, city or country.') + searchForm(q) + placeCards(rows) +
    (truncated ? '<p class="muted">Showing the first 2,000 results. Refine your search.</p>' : '');
}
async function destination(id) {
  const [place,packages] = await Promise.all([api('places/' + id),collection('packages','packages')]);
  const r = place.record;
  return heading(r.name,r.city + ', ' + r.country,'Destination') +
    '<div class="panel"><p>' + h(r.description) + '</p></div>' +
    section('Associated tour packages',tourCards(packages.rows.filter(p => (p.place_ids || []).map(Number).includes(Number(id)))));
}
async function tour(id) {
  const [p,schedules] = await Promise.all([api('packages/' + id),collection('schedules','schedules',{package_id:id})]);
  const r = p.record;
  return heading(r.title,r.description,'Tour package') + '<div class="panel"><strong>' +
    h(money(r.price_per_person,r.currency)) + ' / person</strong><p>' + h(r.duration_minutes) + ' minutes</p></div>' +
    section('Available schedules',schedules.rows.length ? '<div class="list">' + schedules.rows.map(s =>
      '<article class="panel list-row"><div><strong>' + h(dateTime(s.starts_at)) + '</strong><p>' + h(s.departure_info) +
      ' · ' + h(s.available_seats) + ' seats available</p></div>' + btn('Book tour','book',s.id,'primary') + '</article>').join('') +
      '</div>' : empty('No upcoming open schedules for this package.'));
}
async function tours() {
  const {rows,truncated} = await collection('packages','packages');
  return heading('Tour packages','Explore package details, prices and upcoming departures.') + tourCards(rows) +
    (truncated ? '<p>Showing the first 2,000 packages.</p>' : '');
}
async function bookForm(scheduleId, packageId = null, names = []) {
  if (!requireCustomer()) return;
  const s = (await api('schedules/' + scheduleId)).record;
  const p = (await api('packages/' + (packageId || s.package_id))).record;
  openDialog('Book ' + p.title,'<p>' + h(dateTime(s.starts_at)) + ' · ' + h(money(p.price_per_person,p.currency)) +
    ' per person · ' + h(s.available_seats) + ' seats available</p>' + people(names),async fd => {
      await api('bookings',{method:'POST',body:{package_id:Number(p.id),schedule_id:Number(s.id),participants:namesFrom(fd)}});
      notify('Booking request submitted.'); go('history');
    },'Submit booking');
}
function upcoming(r) {
  const start = r.schedule?.starts_at;
  return Boolean(start && new Date(start.replace(' ','T') + 'Z').getTime() > Date.now());
}
async function history() {
  if (!customer()) return signInPage();
  const [t,e,config] = await Promise.all([collection('bookings','bookings'),collection('external/history','requests'),api('external/services')]);
  bookingRows = t.rows; externalRows = e.rows;
  const tours = t.rows.length ? '<div class="list">' + t.rows.map(r =>
    '<article class="panel list-row"><div><strong>' + h(r.schedule?.package_title || 'Tour booking') + ' Â· #' + h(r.id) + '</strong> ' + tag(r.status) +
    '<p>Schedule #' + h(r.schedule_id) + ' · ' + h(money(r.price_per_person,r.currency)) + ' / person</p></div>' +
    '<div class="actions">' + btn('Details','booking-detail',r.id,'small') +
    (['pending','confirmed'].includes(r.status) && upcoming(r) ? btn('Cancel','cancel',r.id,'danger small') : '') +
    (['cancelled','rejected'].includes(r.status) && upcoming(r) && r.schedule?.status === 'open' && Number(r.schedule?.package_active) ? btn('Rebook','rebook',r.id,'small') : '') +
    (r.status === 'pending' && upcoming(r) ? btn('Edit participants','edit-people',r.id,'small') : '') + '</div></article>').join('') +
    '</div>' : empty('No tour bookings yet.');
  const services = e.rows.length ? '<div class="list">' + e.rows.map(r =>
    '<article class="panel list-row"><div><strong>' + h(r.service) + ' · ' + h(r.reference_id) + '</strong> ' +
    tag(r.status_snapshot) + (r.mode === 'mock' ? ' ' + tag('Simulated',true) : '') +
    '<p>Last recorded status · ' + h(dateTime(r.updated_at)) + '</p></div>' +
    (r.mode === config.mode ? btn('Refresh status','external-status',r.id,'small') : '<span class="muted">Refresh unavailable in current mode</span>') + '</article>').join('') + '</div>' : empty('No external service requests yet.');
  return heading('Booking history','View your tour bookings and external service requests.') +
    section('Tour bookings',tours) + section('Hotel, restaurant and taxi requests',services);
}
function signInPage() {
  return heading('Customer workspace','Sign in to view your bookings and travel requests.') +
    (user ? '<div class="notice">A staff account is signed in. Sign out to use the customer workspace.</div>' :
      '<div class="actions">' + btn('Sign in','login','','primary') + btn('Register','register') + '</div>');
}
async function dashboard() {
  if (!customer()) return signInPage();
  const [t,e] = await Promise.all([collection('bookings','bookings'),collection('external/history','requests')]);
  return heading('Welcome, ' + user.full_name,'Your travel activity at a glance.','Customer dashboard') +
    '<div class="cards"><div class="panel"><div class="eyebrow">Tour bookings</div><h2>' + h(t.rows.length) +
    '</h2></div><div class="panel"><div class="eyebrow">External requests</div><h2>' + h(e.rows.length) +
    '</h2></div></div><div class="section actions">' + link('View history','history','primary') +
    link('Explore tours','tours') + link('Travel services','services') + '</div>';
}
function currentRoute() {
  const [path = 'home',query = ''] = (location.hash.slice(1) || 'home').split('?');
  const [route,id] = path.split('/');
  return {route,id,query:new URLSearchParams(query)};
}
async function render() {
  const seq = ++generation, {route,id,query} = currentRoute();
  shell(route); closeMenu(); page.innerHTML = '<p class="loading">Loading…</p>';
  try {
    let html;
    if (route === 'home') html = await home();
    else if (route === 'destinations') html = await destinations(query.get('q') || '');
    else if (route === 'destination' && /^\d+$/.test(id || '')) html = await destination(id);
    else if (route === 'tours') html = await tours();
    else if (route === 'tour' && /^\d+$/.test(id || '')) html = await tour(id);
    else if (route === 'history') html = await history();
    else if (route === 'dashboard') html = await dashboard();
    else if (['services','hotels','restaurants','taxi'].includes(route)) html = await servicesPage(route,user);
    else html = heading('Page not found','Choose a page from the navigation.') + link('Home','home');
    if (seq !== generation) return;
    page.innerHTML = html;
    if (['services','hotels','restaurants','taxi'].includes(route)) bindServices(page,route,{user,requireCustomer,notify,go});
  } catch (e) {
    if (seq === generation) page.innerHTML = '<div class="error" role="alert">' + h(e.message) + '</div>' + btn('Try again','retry');
  }
}
document.addEventListener('submit',event => {
  if (event.target.id === 'destination-search') {
    event.preventDefault(); const q = new FormData(event.target).get('q').trim();
    go('destinations' + (q ? '?q=' + encodeURIComponent(q) : ''));
  }
});
document.addEventListener('click',async event => {
  const el = event.target.closest('[data-action]'); if (!el) return;
  const action = el.dataset.action, id = el.dataset.id;
  try {
    if (action === 'login' || action === 'register') return authForm(action === 'register');
    if (action === 'retry') return render();
    if (action === 'logout') {
      await api('auth/logout',{method:'POST'}); clearCsrf(); user = null; closeDialog(); go('home'); notify('Signed out.'); return;
    }
    if (action === 'book') return await bookForm(id);
    if (['booking-detail','cancel','rebook','edit-people'].includes(action)) {
      if (!requireCustomer()) return;
      const r = bookingRows.find(x => String(x.id) === id); if (!r) throw new Error('Booking not found.');
      if (action === 'booking-detail') return openDialog('Booking #' + r.id,details({
        Status:r.status,Package:r.schedule?.package_title,Departure:dateTime(r.schedule?.starts_at),Schedule:r.schedule_id,Price:money(r.price_per_person,r.currency),
        Participants:(r.participants || []).map(p => p.full_name).join(', ')
      }));
      if (action === 'cancel') return openDialog('Cancel booking','<p>Cancel booking #' + h(r.id) + ' if departure has not started?</p>',async () => {
        await api('bookings/' + r.id + '/status',{method:'PATCH',body:{status:'cancelled'}});
        notify('Booking cancelled.'); await render();
      },'Confirm cancellation');
      if (action === 'rebook') return await bookForm(r.schedule_id,null,(r.participants || []).map(p => p.full_name));
      return openDialog('Edit participants',people((r.participants || []).map(p => p.full_name)),async fd => {
        await api('bookings/' + r.id + '/participants',{method:'PUT',body:{participants:namesFrom(fd)}});
        notify('Participants updated.'); await render();
      },'Save participants');
    }
    if (action === 'external-status') {
      const r = externalRows.find(x => String(x.id) === id); if (!r) throw new Error('Request not found.');
      const result = await api('external/' + r.service + '/status',{query:{id:r.reference_id}});
      notify((result.mode === 'mock' ? 'Simulated status: ' : 'Status: ') + result.result.reservation.status);
      return render();
    }
  } catch (e) { notify(e.message); }
});
window.addEventListener('hashchange',render);
try { await refreshUser(); } catch (e) { notify(e.message); }
await render();
