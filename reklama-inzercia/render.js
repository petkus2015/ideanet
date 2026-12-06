const {chromium}=require('playwright');(async()=>{const b=await chromium.launch();
for(const [cls,w,h,name] of [['r45',1080,1350,'relife-inzercia-geo-aeo-4x5'],['r916',1080,1920,'relife-inzercia-geo-aeo-9x16'],['r45g',1080,1350,'relife-inzercia-geo-aeo-4x5-graf'],['r11',1080,1080,'relife-inzercia-geo-aeo-1x1']]){
 const p=await b.newPage({viewport:{width:w,height:h}});await p.goto('file://'+__dirname+'/reklama.html');
 await p.evaluate(c=>document.body.className=c,cls);await p.evaluate(()=>drawChart());await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
 const m=await p.evaluate(()=>{const a=document.querySelector('.ad'),cs=getComputedStyle(a);let top=1e9,bot=0,l=1e9,rg=0;a.querySelectorAll('.logo,.kick,h1,.sub,.chat,ul,.gchart,.fine').forEach(e=>{const r=e.getBoundingClientRect();if(!r.width)return;top=Math.min(top,r.top);bot=Math.max(bot,r.bottom);l=Math.min(l,r.left);rg=Math.max(rg,r.right)});return {top:Math.round(top),bottomFree:Math.round(innerHeight-bot),left:Math.round(l),rightFree:Math.round(innerWidth-rg)}});console.log(name,JSON.stringify(m));
 await p.screenshot({path:__dirname+'/'+name+'.png',clip:{x:0,y:0,width:w,height:h}});}
await b.close()})();
