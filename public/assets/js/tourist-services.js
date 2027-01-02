import {api} from './api.js';
import {h, field, btn, link, tag, heading, empty, details, money, openDialog, formObject} from './tourist-common.js';

const services = {hotels:{key:'hotel',label:'Hotels'}, restaurants:{key:'restaurant',label:'Restaurants'}, taxi:{key:'taxi',label:'Taxi services'}};
const cards = () => '<div class="cards">' + Object.entries(services).map(([route,s]) =>
  '<article class="panel"><div class="eyebrow">Travel service</div><h2>' + h(s.label) + '</h2><p>' +
  h(route === 'hotels' ? 'Search stays and check room availability.' : route === 'restaurants' ?
    'Find restaurants and request seats.' : 'Plan a pickup and request a ride.') + '</p><div class="actions">' +
  link('Explore ' + s.label.toLowerCase(),route,'small') + '</div></article>').join('') + '</div>';
const modeBanner = mode => mode === 'mock' ? '<div class="notice mock"><strong>Development mock mode.</strong> Results and reservations are simulated.</div>' :
  mode === 'disabled' ? '<div class="notice">External services are currently unavailable.</div>' :
  '<div class="notice">Provider integration mode. Availability depends on the configured provider.</div>';
const tripFields = () => field('Pickup','pickup','',{max:200}) + field('Destination','destination','',{max:200}) +
  field('Passengers','passengers','1',{type:'number',min:1,max:100});
export async function servicesPage(route,user) {
  const config = user?.role === 'customer' ? await api('external/services') : null;
  if (route === 'services') return heading('Travel services','Arrange stays, meals and local transport.') +
    (config ? modeBanner(config.mode) : '') + cards() +
    '<section class="section panel"><h2>Travel tickets</h2><p>The travel-agency provider is awaiting confirmation.</p></section>';
  const s = services[route];
  if (!s) return '';
  const top = heading(s.label,'Search, check availability and submit a request.') + (config ? modeBanner(config.mode) : '');
  if (!config) return top + '<div class="panel"><p>Sign in with a customer account to use this service.</p>' +
    btn('Sign in','login','','primary') + '</div>';
  if (config.mode === 'disabled') return top;
  return top + '<div id="service-area" class="panel"><form id="service-search" class="form-grid">' +
    (route === 'taxi' ? tripFields() : field('Location','location','',{max:200})) +
    '<button class="btn primary" type="submit">Search ' + h(s.label.toLowerCase()) + '</button></form>' +
    '<div id="service-results" aria-live="polite"></div></div>';
}
function reservationFields(key,id) {
  if (key === 'hotel') return field('Check-in','check_in','',{type:'date'}) +
    field('Check-out','check_out','',{type:'date'}) + field('Guests','guests','1',{type:'number',min:1,max:100});
  if (key === 'restaurant') return field('Date','date','',{type:'date'}) + field('Time','time','',{type:'time'}) +
    field('Party size','party_size','1',{type:'number',min:1,max:100});
  return tripFields();
}
function reserveForm(key,id,ctx) {
  const base = key === 'taxi' ? '' : '<input type="hidden" name="id" value="' + h(id) + '">';
  const fields = base + reservationFields(key,id) + '<p class="muted">Check availability before submitting when offered.</p>' +
    '<button type="button" class="btn small" data-check-availability>Check availability</button><div data-availability aria-live="polite"></div>';
  openDialog(key === 'taxi' ? 'Request a taxi' : 'Request a ' + (key === 'hotel' ? 'room' : 'table'),fields,async fd => {
    const input = formObject(fd);
    const response = await api('external/' + key + '/reserve',{method:'POST',body:input});
    ctx.notify((response.mode === 'mock' ? 'Simulated request: ' : 'Request: ') + response.result.reservation.status);
    ctx.go('history');
  },'Submit request');
  const dialog = document.querySelector('#tourist-dialog');
  dialog.querySelector('[data-check-availability]').onclick = async event => {
    const button = event.currentTarget, form = button.closest('form'), out = form.querySelector('[data-availability]');
    if (!form.reportValidity()) return;
    button.disabled = true;
    try {
      const response = await api('external/' + key + '/availability',{query:formObject(new FormData(form))});
      const a = response.result.availability;
      out.textContent = (response.mode === 'mock' ? 'Simulated · ' : '') +
        (a.available ? 'Available' : 'Unavailable') + ' · ' + a.description +
        (a.price ? ' · ' + money(a.price,a.currency) : '');
    } catch (e) { out.textContent = e.message; }
    finally { button.disabled = false; }
  };
}
export function bindServices(page,route,ctx) {
  const area = page.querySelector('#service-area'); if (!area) return;
  const key = services[route].key, form = area.querySelector('form'), results = area.querySelector('#service-results');
  form.onsubmit = async event => {
    event.preventDefault(); const button = form.querySelector('[type=submit]'); button.disabled = true;
    try {
      const response = await api('external/' + key + '/search',{query:formObject(new FormData(form))});
      const items = response.result.items;
      results.innerHTML = items.length ? '<div class="section"><h2>Search results</h2><div class="cards">' +
        items.map(item => '<article class="card"><div class="card-body">' +
          (response.mode === 'mock' ? tag('Simulated',true) : '') + '<h3>' + h(item.name) + '</h3><p>' +
          h(item.description) + '</p>' + (item.price ? '<strong>' + h(money(item.price,item.currency)) + '</strong>' : '') +
          '<div class="actions">' + (key !== 'taxi' ? btn('Details','service-detail',item.id,'small') : '') +
          btn('Request','service-reserve',item.id,'primary small') + '</div></div></article>').join('') + '</div></div>' :
        empty('No matching services found.');
    } catch (e) { results.innerHTML = '<p class="error" role="alert">' + h(e.message) + '</p>'; }
    finally { button.disabled = false; }
  };
  area.onclick = async event => {
    const el = event.target.closest('[data-action]'); if (!el) return;
    try {
      if (el.dataset.action === 'service-detail') {
        const response = await api('external/' + key + '/details',{query:{id:el.dataset.id}});
        const item = response.result.item;
        openDialog(item.name, '<p>' + h(item.description) + '</p>' +
          (item.price ? '<p>' + h(money(item.price,item.currency)) + '</p>' : '') +
          '<button type="button" class="btn primary" data-service-request>Request</button>');
        document.querySelector('[data-service-request]').onclick = () => reserveForm(key,item.id,ctx);
      }
      if (el.dataset.action === 'service-reserve') reserveForm(key,el.dataset.id,ctx);
    } catch (e) { ctx.notify(e.message); }
  };
}
