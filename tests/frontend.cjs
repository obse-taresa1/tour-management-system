// Optional browser integration test. Run only against the disposable Phase 9 environment.
const assert = require('node:assert/strict');
if (process.env.TOUR_TEST_DISPOSABLE !== '1' || !process.env.PLAYWRIGHT_MODULE || !process.env.TOUR_TEST_URL)
  throw new Error('Set the disposable test guard, PLAYWRIGHT_MODULE and TOUR_TEST_URL.');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE);
const base = process.env.TOUR_TEST_URL;
const password = process.env.TOUR_UI_TEST_PASSWORD;
if (!password) throw new Error('A temporary test password is required.');
const errors = [];
let browser;
async function run() {
  browser = await chromium.launch({executablePath:process.env.TOUR_BROWSER_PATH,headless:true,args:['--no-sandbox']});
  async function page() {
    const context = await browser.newContext({viewport:{width:1440,height:900}});
    const p = await context.newPage();
    p.on('pageerror', e => errors.push(e.message));
    p.on('console', m => { if (m.type() === 'error') console.error('Browser console:',m.text()); });
    p.on('requestfailed', r => console.error('Request failed:',new URL(r.url()).pathname,r.failure()?.errorText));
    await p.goto(base);
    try { await p.getByRole('heading',{name:'Discover your next tour'}).waitFor({timeout:12000}); }
    catch (e) { console.error('Initial page:',(await p.locator('body').innerText()).slice(0,700),'Errors:',errors.join(' | ')); throw e; }
    return p;
  }
  const dialog = p => p.locator('#dialog');
  async function fill(p, data) {
    for (const [name,value] of Object.entries(data)) {
      const input = dialog(p).locator('[name="' + name + '"]');
      if (await input.evaluate(el => el.tagName === 'SELECT')) await input.selectOption({label:value});
      else await input.fill(value);
    }
  }
  async function submit(p) {
    await dialog(p).locator('[type=submit]').click();
    await dialog(p).waitFor({state:'hidden'});
  }
  async function register(p,email,name,role='Customer') {
    await p.getByRole('button',{name:'Create account'}).click();
    await fill(p,{full_name:name,email,password,password_confirmation:password,role});
    if (role === 'Tour guide') await fill(p,{phone_number:'+251911123456',address:'Addis Ababa',
      qualifications:'Licensed guide',experience_years:'3',languages_spoken:'English',professional_details:'City guide and historian'});
    await dialog(p).locator('[type=submit]').click();
    await dialog(p).getByRole('heading',{name:'Sign in'}).waitFor();
  }
  async function login(p,email) {
    if (!(await dialog(p).isVisible())) await p.getByRole('button',{name:'Sign in'}).click();
    await fill(p,{email,password}); await submit(p);
    await p.getByRole('button',{name:'Sign out'}).waitFor();
  }
  async function go(p, label, heading=label) {
    await p.locator('#navigation').getByRole('link',{name:label,exact:true}).click();
    await p.getByRole('heading',{name:heading,exact:true}).waitFor();
  }
  async function create(p,label,fields) {
    await p.getByRole('button',{name:'Create ' + label,exact:true}).click();
    await fill(p,fields); await submit(p);
  }
  const admin = await page();
  await login(admin,'ui-admin@example.test');
  const guide = await page();
  await register(guide,'ui-guide@example.test','UI Guide','Tour guide');
  await login(guide,'ui-guide@example.test');
  await guide.getByRole('heading',{name:'My guide application'}).waitFor();
  await go(admin,'Guide applications');
  await admin.getByRole('button',{name:'Review application'}).click();
  await fill(admin,{status:'rejected',remarks:'Please confirm your qualifications.'}); await submit(admin);
  await guide.getByRole('button',{name:'Refresh status'}).click();
  await guide.getByText('Please confirm your qualifications.').waitFor();
  await guide.getByRole('button',{name:'Edit application'}).click();
  await fill(guide,{qualifications:'Licensed city guide'}); await submit(guide);
  await admin.getByRole('button',{name:'Review application'}).click();
  await fill(admin,{status:'approved'}); await submit(admin);
  await guide.getByRole('button',{name:'Refresh status'}).click();
  await go(guide,'Tour plans');
  await create(guide,'tour plan',{title:'Guide city walk',description:'A guided city walk'});
  const customer = await page();
  await register(customer,'ui-customer@example.test','UI Customer');
  await login(customer,'ui-customer@example.test');
  if (process.env.EXTERNAL_MODE === 'mock') {
    await go(customer,'External services');
    await customer.getByText('Development mock mode.',{exact:false}).waitFor();
    await customer.locator('#service-request [name=location]').fill('City');
    await customer.getByRole('button',{name:'Run request'}).click();
    await customer.getByRole('heading',{name:'Mock result'}).waitFor();
    await customer.getByText('Mock Hotel',{exact:false}).first().waitFor();
  }
  const manager = await page();
  await register(manager,'ui-manager@example.test','UI Manager');
  await go(admin,'User management');
  const managerRow = admin.locator('tr').filter({hasText:'ui-manager@example.test'});
  await managerRow.getByRole('button',{name:'Role',exact:true}).click();
  await fill(admin,{role:'Manager'}); await submit(admin);
  await login(manager,'ui-manager@example.test');
  await manager.getByRole('heading',{name:'Workspace overview'}).waitFor();
  await manager.getByText('Reserved participants',{exact:true}).waitFor();
  assert.equal(await manager.getByRole('link',{name:'Guide applications'}).count(),0);
  await go(manager,'Destinations');
  await create(manager,'place',{name:'City Museum',city:'Addis Ababa',country:'Ethiopia',description:'<img src=x onerror=alert(1)> Museum'});
  assert.equal(await manager.locator('#list-results img').count(),0);
  await go(manager,'Tour plans');
  await create(manager,'tour plan',{guide_id:'UI Guide',title:'Managed city walk',description:'A city tour'});
  await go(manager,'Tour packages');
  await manager.getByRole('button',{name:'Create package'}).click();
  await fill(manager,{plan_id:'Managed city walk',title:'City package',description:'Museum visit',price_per_person:'25.50',currency:'USD',duration_minutes:'120'});
  await dialog(manager).getByLabel('City Museum').check();
  await submit(manager);
  await go(manager,'Schedules');
  const future = new Date(Date.now()+7*86400000).toISOString().slice(0,16);
  const end = new Date(Date.now()+7*86400000+7200000).toISOString().slice(0,16);
  await create(manager,'schedule',{package_id:'City package',starts_at:future,ends_at:end,departure_info:'Museum entrance',return_info:'Museum entrance',capacity:'5'});
  await manager.locator('#list-results tr').filter({hasText:'City package'}).getByRole('button',{name:'Assign',exact:true}).click();
  await fill(manager,{guide_id:'UI Guide'}); await submit(manager);
  await go(customer,'Tour packages');
  await customer.locator('article').filter({hasText:'City package'}).getByRole('button',{name:'Book',exact:true}).click();
  const departure = dialog(customer).locator('[name=schedule_id]');
  await departure.selectOption({index:1});
  await fill(customer,{participant:'First Tourist'});
  await dialog(customer).getByRole('button',{name:'Add participant'}).click();
  await dialog(customer).locator('[name=participant]').nth(1).fill('Second Tourist');
  await submit(customer);
  await go(customer,'Bookings');
  await customer.locator('tr').filter({hasText:'First Tourist'}).waitFor();
  await go(manager,'Bookings');
  await manager.locator('tr').filter({hasText:'First Tourist'}).getByRole('button',{name:'Confirm',exact:true}).click();
  await submit(manager);
  await manager.locator('tr').filter({hasText:'Confirmed'}).waitFor();
  await go(guide,'Assigned tours');
  await guide.locator('tr').filter({hasText:'City package'}).getByRole('button',{name:'Participants'}).click();
  await dialog(guide).getByText('First Tourist').waitFor();
  await dialog(guide).getByRole('button',{name:'Close',exact:true}).click();
  await go(admin,'Guide applications');
  await admin.getByRole('button',{name:'Review application'}).click();
  await fill(admin,{status:'suspended',remarks:'Review required.'}); await submit(admin);
  await go(manager,'Dashboard','Plan the next departure');
  await manager.getByText('Guide assignments need attention',{exact:true}).waitFor();
  await go(manager,'Schedules');
  await manager.locator('tr').filter({hasText:'City package'}).getByText('Suspended').waitFor();
  await guide.reload();
  await guide.getByRole('heading',{name:'My guide application'}).waitFor();
  await go(admin,'Guide applications');
  await admin.getByRole('button',{name:'Review application'}).click();
  await fill(admin,{status:'approved'}); await submit(admin);
  await guide.getByRole('button',{name:'Refresh status'}).click();
  await go(customer,'My profile');
  await customer.getByRole('button',{name:'Edit profile'}).click();
  await fill(customer,{full_name:'Updated Customer'}); await submit(customer);
  await customer.getByText('Updated Customer').first().waitFor();
  await customer.setViewportSize({width:390,height:844});
  await customer.getByRole('button',{name:'Open navigation'}).click();
  await go(customer,'Bookings');
  assert.equal(await customer.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth),true);
  await customer.getByRole('button',{name:'Sign out'}).click();
  await customer.getByRole('heading',{name:'Discover your next tour'}).waitFor();
  assert.deepEqual(errors,[]);
  console.log('Guide verification and role browser workflows passed for Admin, Manager, Guide and Customer, including mobile navigation.');
}
run().catch(e => { console.error(e.message); process.exitCode=1; }).finally(async () => { if (browser) await browser.close(); });
