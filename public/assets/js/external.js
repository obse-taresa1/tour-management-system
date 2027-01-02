import {api} from './api.js';
import {h, field} from './ui.js';

const labels = {hotel:'Hotels', restaurant:'Restaurants', taxi:'Taxi services'};
const fields = {
  location:['Location','text'], id:['Provider ID','text'], check_in:['Check-in','date'],
  check_out:['Check-out','date'], guests:['Guests','number'], date:['Date','date'],
  time:['Time','time'], party_size:['Party size','number'], pickup:['Pickup','text'],
  destination:['Destination','text'], passengers:['Passengers','number']
};
const operations = {
  hotel:{search:['location'], details:['id'], availability:['id','check_in','check_out','guests'],
    reserve:['id','check_in','check_out','guests'], status:['id']},
  restaurant:{search:['location'], details:['id'], availability:['id','date','time','party_size'],
    reserve:['id','date','time','party_size'], status:['id']},
  taxi:{search:['pickup','destination','passengers'], availability:['pickup','destination','passengers'],
    reserve:['pickup','destination','passengers'], status:['id']}
};

export async function externalView(container) {
  const config = await api('external/services');
  const mode = config.mode;
  container.innerHTML = '<div class="page-heading"><div><div class="eyebrow">Tourist workspace</div>' +
    '<h1 class="page-title">External services</h1><p>Search services and submit requests.</p></div></div>' +
    '<section class="panel"><p class="hint">' + (mode === 'mock' ?
      'Development mock mode. All results and requests are simulated.' : mode === 'real' ?
      'Provider integration mode. Availability depends on configured contracts.' :
      'External services are not configured.') + '</p>' +
    (mode === 'disabled' ? '' : '<div class="form-grid">' +
      field('Service','service','hotel',{choices:Object.entries(labels)}) +
      '<div id="external-form"></div></div><div id="external-result" aria-live="polite"></div>') + '</section>';
  if (mode === 'disabled') return;
  const service = container.querySelector('[name=service]');
  const target = container.querySelector('#external-form');
  const result = container.querySelector('#external-result');
  function form() {
    const list = Object.keys(operations[service.value]);
    target.innerHTML = field('Operation','operation',list[0],{choices:list.map(x => [x,x])}) +
      '<form id="service-request" class="form-grid"></form>';
    const op = target.querySelector('[name=operation]');
    const body = target.querySelector('form');
    function inputs() {
      body.innerHTML = operations[service.value][op.value].map(k => {
        const [label,type] = fields[k];
        return field(label,k,'',{type,...(type === 'number' ? {min:1,max:100} : {})});
      }).join('') + '<button type="submit" class="button primary">Run request</button>';
      result.textContent = '';
    }
    op.addEventListener('change',inputs);
    body.addEventListener('submit',async event => {
      event.preventDefault();
      const button = body.querySelector('button'); button.disabled = true;
      const input = Object.fromEntries(new FormData(body));
      const kind = service.value, action = op.value;
      try {
        const response = action === 'reserve'
          ? await api('external/' + kind + '/' + action,{method:'POST',body:input})
          : await api('external/' + kind + '/' + action,{query:input});
        result.innerHTML = '<h2>' + (response.mode === 'mock' ? 'Mock result' : 'Service result') +
          '</h2><pre class="service-result">' + h(JSON.stringify(response.result,null,2)) + '</pre>';
      } catch (error) { result.textContent = error.message; }
      finally { button.disabled = false; }
    });
    inputs();
  }
  service.addEventListener('change',form); form();
}
