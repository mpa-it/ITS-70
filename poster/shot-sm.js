const {chromium}=require('playwright');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1280,height:1600},deviceScaleFactor:1});
await p.goto('file:///home/user/ITS-70/poster/poster-sitemanager.html');await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(1500);
await p.screenshot({path:'/home/user/ITS-70/poster/poster-sitemanager.png'});await b.close()})();
