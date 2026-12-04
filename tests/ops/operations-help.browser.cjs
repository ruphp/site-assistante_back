const {chromium}=require(process.env.SITEWIDGET_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),assert=require('node:assert/strict'),crypto=require('node:crypto');
const bundle=fs.readFileSync(process.env.HELP_SDK_BUNDLE);
assert.equal(crypto.createHash('sha256').update(bundle).digest('hex'),'a24ac6dea56325de1280d1c4b704d818c957575497da94f0f898a0266820735a','Use the unchanged deployed SDK');
const fixtureRoot=path.join(__dirname,'../Fixtures/HelpOperations');
const catalogs=fs.readdirSync(fixtureRoot).filter(n=>n.endsWith('.json')).map(name=>JSON.parse(fs.readFileSync(path.join(fixtureRoot,name),'utf8')));
assert.equal(catalogs.length,4);
const screenshots=process.env.OPS_HELP_SCREENSHOTS||path.join(os.tmpdir(),'sitewidget-operations-help-screenshots');fs.mkdirSync(screenshots,{recursive:true});
let browser;
(async()=>{
 browser=await chromium.launch({headless:true});let totalSteps=0;
 for(const width of [320,390,1440])for(const catalog of catalogs){
  const page=await browser.newPage({viewport:{width,height:900}});const errors=[],requests=[];
  page.on('pageerror',error=>errors.push(error.message));
  await page.route('**/*',route=>{
   const url=new URL(route.request().url());requests.push(url.origin+url.pathname);
   if(url.pathname==='/assets/help.js')return route.fulfill({contentType:'application/javascript',body:bundle});
   if(url.pathname==='/owner/help/catalog')return route.fulfill({contentType:'application/json',body:JSON.stringify(catalog)});
   if(url.pathname===catalog.pathname){
    const targets=[...new Set(catalog.tours.flatMap(t=>t.steps.map(s=>JSON.parse(s.selector.slice(11,-1)))))];
    return route.fulfill({contentType:'text/html; charset=utf-8',headers:{'Content-Security-Policy':"default-src 'self';script-src 'self';connect-src 'self';style-src 'self' 'unsafe-inline';object-src 'none';base-uri 'none'"},body:'<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><h1>Проверка справки</h1>'+targets.map(name=>'<section data-help="'+name+'" style="margin:24px;padding:12px;border-bottom:1px solid #ddd">'+name+'</section>').join('')+'<script src="/assets/help.js"></script>'});
   }
   return route.abort();
  });
  await page.goto('https://help-fixture.test'+catalog.pathname);
  await page.evaluate(({pathname,allowedPaths})=>{window.help=window.SiteWidgetHelp.create({publicKey:14,pathname,allowedPaths,canStart:()=>true});},{pathname:catalog.pathname,allowedPaths:catalogs.map(c=>c.pathname)});
  assert.equal(await page.evaluate(id=>window.help.openArticle(id),catalog.articles[0].id),true);
  await page.getByText(catalog.articles[0].title,{exact:true}).first().waitFor();
  const tour=catalog.tours[0];assert.equal(await page.evaluate(id=>window.help.startTour(id),tour.id),true);
  for(let index=0;index<tour.steps.length;index++){
   const label=index===tour.steps.length-1?'Завершить':'Далее';const button=page.getByRole('button',{name:label,exact:true});await button.waitFor();
   const bounds=await page.locator('[data-sitewidget-onboarding-step]').boundingBox();assert(bounds&&bounds.x>=-1&&bounds.x+bounds.width<=width+1,'Tour must fit viewport');
   if(index===0)await page.screenshot({path:path.join(screenshots,catalog.pathname.split('/').pop()+'-'+width+'.png')});
   await button.click();totalSteps++;
  }
  assert.deepEqual(errors,[]);
  assert(requests.every(url=>url.startsWith('https://help-fixture.test/')),'No outside requests');
  await page.evaluate(()=>window.help.destroy());await page.close();
 }
 assert.equal(totalSteps,63);await browser.close();console.log('PASS: unchanged SDK; 12 article views; 12 informational tours;63steps;320/390/1440;CSP;viewport;no JS errors or external requests.');
})().catch(async error=>{console.error(error);if(browser)await browser.close();process.exitCode=1;});
