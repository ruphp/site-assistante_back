const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium,firefox}=require(process.env.PLAYWRIGHT_MODULE||'playwright-core');
const root=path.resolve(__dirname,'../..'),vendor=process.env.QA_VENDOR_ROOT||path.join(root,'vendor');
const fixtures=process.env.QA_FIXTURES_DIR||process.cwd();
const live=process.env.QA_LIVE_ADMIN_CSS==='1';
const pages=JSON.parse(fs.readFileSync(fixtures+'/admin-compact-forms-view.json','utf8').replace(/^\uFEFF/,''));
(async()=>{
 const ff=process.env.QA_BROWSER==='firefox',browser=await(ff?firefox:chromium).launch({executablePath:ff?'C:/Users/perms/.codex/worktrees/catalog-product/shopsbox/backend/var/firefox-1495-qa/firefox/firefox.exe':'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 try{for(const width of process.env.QA_WIDTHS?JSON.parse(process.env.QA_WIDTHS):ff?[390,1440]:[320,390,1440,2560]){
  const context=await browser.newContext({viewport:{width,height:900}}),page=await context.newPage();await context.routeWebSocket('**/*',ws=>ws.close());
  const hashes=new Set();page.on('response',async response=>{if(response.url().startsWith('https://sitewidget.ru/css/admin.css'))hashes.add(require('node:crypto').createHash('sha256').update(await response.body()).digest('hex'));});
  await context.route('**/*',route=>{
   const url=new URL(route.request().url());
   if(live&&url.origin==='https://sitewidget.ru'&&url.pathname==='/css/admin.css')return route.continue();
   if(url.origin!=='https://admin.test'||route.request().method()!=='GET')return route.abort();
   const files={'/uikit.css':vendor+'/ruwmapps/yii2_uikit3/uikit/css/uikit.min.css','/uikit.js':vendor+'/ruwmapps/yii2_uikit3/uikit/js/uikit.min.js','/icons.js':vendor+'/ruwmapps/yii2_uikit3/uikit/js/uikit-icons.min.js','/jquery.js':vendor+'/bower-asset/jquery/dist/jquery.min.js'};
   const file=files[url.pathname]||(url.pathname.startsWith('/css/')?root+'/web'+url.pathname:null);
   if(file&&fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.css')?'text/css':'application/javascript',body:fs.readFileSync(file)});
   let html=pages[url.pathname+(url.searchParams.has('section')?'?section='+url.searchParams.get('section'):'')];if(!html)return route.fulfill({status:404,body:'Unknown fixture'});
   html=html.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi,'').replace('</head>','<link rel="stylesheet" href="/uikit.css"><link rel="stylesheet" href="/css/site.css"><link rel="stylesheet" href="/css/admin.css"><script src="/jquery.js"></script><script src="/uikit.js"></script><script src="/icons.js"></script></head>');
   if(live)html=html.replaceAll('href="/css/admin.css','href="https://sitewidget.ru/css/admin.css');
   return route.fulfill({contentType:'text/html; charset=utf-8',body:html});
  });
  for(const path of Object.keys(pages)){
   await page.goto('https://admin.test'+path);await page.locator('.sw-admin-main').waitFor();
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,`${width} overflow ${path}`);
   const tooWide=await page.locator('.sw-admin-main form').evaluateAll(forms=>forms.filter(form=>form.getBoundingClientRect().width>(form.classList.contains('sw-instruction-form')?1041:881)).length);assert.equal(tooWide,0,`${width} form width ${path}`);
   if(width>=1100){
    assert.equal(Math.round((await page.locator('.sw-admin-sidebar').boundingBox()).width),272);
    const sizes=await page.locator('.sw-admin-sidebar a').evaluateAll(links=>links.map(link=>{const original=link.getAttribute('aria-current');link.removeAttribute('aria-current');const plain=link.getBoundingClientRect().height;link.setAttribute('aria-current','page');const active=link.getBoundingClientRect().height;if(original===null)link.removeAttribute('aria-current');else link.setAttribute('aria-current',original);return {text:link.textContent.trim(),plain,active};}));
    assert.deepEqual(sizes.filter(size=>Math.abs(size.plain-size.active)>1),[],`active wrapping ${path}`);
    const quick=sizes.find(size=>size.text==='Быстрые обращения');assert.ok(quick&&quick.active<=39,'Quick entries should fit one line');
    if(path==='/manager/instructions/create')assert.ok((await page.locator('[data-editor-view]').boundingBox()).width>=(await page.locator('[name="InstructionArticle[title]"]').boundingBox()).width);
   }
   if(['/manager/profile','/manager/onboarding/create','/manager/support/entry-points','/manager/instructions/create'].includes(path))await page.screenshot({path:fixtures+'/compact-'+path.split('/').pop()+'-'+width+(ff?'-ff':'')+'.png',fullPage:true});
  }
  if(live)assert.deepEqual([...hashes],['dc56759397c5c9a3499ec08e112aae257c194b5dc9dd80bd149dfd9d6c3e1d1c']);
  console.log('PASS',ff?'Firefox':'Chrome',width,Object.keys(pages).length,'actual Yii pages; compact forms/no overflow/stable menu wrapping/editor width',live?'LIVE HTTPS CSS verified':'');await context.close();
 }}finally{await browser.close()}
})().catch(error=>{console.error(error);process.exit(1)});
