// Run against an isolated, seeded local server in mock mode.
const assert = require('node:assert/strict');
if (process.env.TOUR_TEST_DISPOSABLE !== '1' || !process.env.PLAYWRIGHT_MODULE || !process.env.TOUR_TEST_URL)
  throw new Error('Disposable browser environment required.');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE);
const base = process.env.TOUR_TEST_URL.replace(/\/$/,'') + '/tourist.html';
let browser;
async function run() {
  browser = await chromium.launch({executablePath:process.env.TOUR_BROWSER_PATH,headless:true,args:['--no-sandbox']});
  const context = await browser.newContext({viewport:{width:1440,height:900}});
  const page = await context.newPage(), errors = [];
  page.on('pageerror',e => errors.push(e.message));
  const dialog = page.locator('#tourist-dialog');
  const email = 'browser-tourist@example.test', password = 'Test-only-password-274';
  async function submit() { await dialog.locator('[type=submit]').click(); await dialog.waitFor({state:'hidden'}); }
  async function fill(data) { for (const [k,v] of Object.entries(data)) await dialog.locator('[name="' + k + '"]').fill(v); }
  async function go(route, heading) {
    await page.goto(base + '#' + route);
    if (heading) await page.getByRole('heading',{name:heading,exact:true}).first().waitFor();
  }
  await page.goto(base);
  await page.getByRole('heading',{name:'Find your next journey.'}).waitFor();
  await page.getByRole('button',{name:'Register',exact:true}).click();
  await fill({full_name:'Browser Tourist',email,password,password_confirmation:password}); await submit();
  await page.getByRole('button',{name:'Sign out'}).waitFor();
  await page.getByRole('link',{name:'Destinations',exact:true}).click();
  await page.getByRole('textbox',{name:'Search destinations'}).fill('Museum');
  await page.getByRole('button',{name:'Search',exact:true}).click();
  await page.getByRole('link',{name:'Explore destination'}).first().click();
  await page.getByRole('heading',{name:'Test Museum'}).waitFor();
  await page.getByRole('link',{name:'View schedules'}).first().click();
  await page.getByRole('heading',{name:'Museum Walk'}).waitFor();
  await page.getByRole('button',{name:'Book tour'}).first().click();
  await dialog.locator('[name=participant]').first().fill('First Tourist');
  await dialog.getByRole('button',{name:'Add participant'}).click();
  await dialog.locator('[name=participant]').nth(1).fill('Second Tourist'); await submit();
  await page.getByRole('heading',{name:'Booking history'}).waitFor();
  await page.getByRole('button',{name:'Details',exact:true}).click();
  await dialog.getByText('First Tourist, Second Tourist').waitFor();
  await dialog.getByRole('button',{name:'Close dialog'}).click();
  await page.getByRole('button',{name:'Cancel',exact:true}).click(); await submit();
  await page.getByRole('button',{name:'Rebook'}).click(); await submit();
  await page.getByRole('button',{name:'Cancel',exact:true}).waitFor();
  await go('hotels','Hotels');
  await page.locator('[name=location]').fill('Addis Ababa');
  await page.getByRole('button',{name:'Search hotels'}).click();
  await page.getByRole('button',{name:'Details',exact:true}).click();
  await dialog.getByRole('button',{name:'Request'}).click();
  await fill({check_in:'2030-01-01',check_out:'2030-01-02',guests:'2'});
  await dialog.getByRole('button',{name:'Check availability'}).click();
  await dialog.getByText('Simulated · Available',{exact:false}).waitFor(); await submit();
  await page.getByRole('heading',{name:'Booking history'}).waitFor();
  await go('restaurants','Restaurants');
  await page.locator('[name=location]').fill('Addis Ababa');
  await page.getByRole('button',{name:'Search restaurants'}).click();
  await page.getByRole('button',{name:'Request',exact:true}).click();
  await fill({date:'2030-01-01',time:'12:30',party_size:'2'}); await submit();
  await go('taxi','Taxi services');
  await page.locator('#service-search [name=pickup]').fill('Airport');
  await page.locator('#service-search [name=destination]').fill('Museum');
  await page.getByRole('button',{name:'Search taxi services'}).click();
  await page.getByRole('button',{name:'Request',exact:true}).click();
  await fill({pickup:'Airport',destination:'Museum',passengers:'2'}); await submit();
  await page.getByRole('heading',{name:'Booking history'}).waitFor();
  assert.equal(await page.getByRole('button',{name:'Refresh status'}).count(),3);
  await page.getByRole('button',{name:'Refresh status'}).first().click();
  await page.getByRole('status').getByText('Simulated status:',{exact:false}).waitFor();
  await page.getByRole('button',{name:'Sign out'}).click();
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await fill({email,password}); await submit();
  await go('history','Booking history');
  assert.equal(await page.getByRole('button',{name:'Refresh status'}).count(),3);
  await page.setViewportSize({width:390,height:844});
  await page.getByRole('button',{name:'Menu'}).click();
  await page.getByRole('link',{name:'Destinations',exact:true}).click();
  await page.getByRole('heading',{name:'Destinations'}).waitFor();
  assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),true);
  await page.getByRole('button',{name:'Sign out'}).click();
  await page.getByRole('button',{name:'Sign in',exact:true}).waitFor();
  assert.deepEqual(errors,[]);
  console.log('Tourist Chrome desktop and mobile workflows passed.');
}
run().catch(e => { console.error(e.message); process.exitCode=1; }).finally(async () => { if (browser) await browser.close(); });
