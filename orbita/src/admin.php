<?php
declare(strict_types=1);
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/import.php';
require_once __DIR__ . '/packages.php';
require_once __DIR__ . '/updater.php';
require_once __DIR__ . '/media.php';
require_once __DIR__ . '/menus.php';

function admin_route(array $seg): void {
    $a = $seg[1] ?? 'overview'; $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($a === 'login') { admin_login($post); return; }
    if (!user()) redirect('admin/login');
    if ($post) check_csrf();
    switch ($a) {
        case 'overview': if (can('system') && upd_due()) upd_check(); admin_dashboard(); break;
        case 'logout': session_destroy(); redirect('admin/login');
        case 'articles': case 'pages': admin_posts($a === 'pages' ? 'page' : 'article', $seg, $post); break;
        case 'media': require_perm('media'); admin_media($post); break;
        case 'categories': require_perm('media'); admin_categories($post); break;
        case 'menus': require_perm('system'); admin_menus($post); break;
        case 'plugins': require_perm('system'); admin_plugins($post); break;
        case 'update': require_perm('system'); admin_update($post); break;
        case 'themes': require_perm('system'); admin_themes($post); break;
        case 'import': require_perm('system'); admin_import($post); break;
        case 'media-list':
            if (!can('write') && !can('media')) { http_response_code(403); exit; }
            $m = []; foreach (rows('SELECT filename, original, alt FROM media ORDER BY id DESC LIMIT 500') as $r) $m[] = ['u' => url('uploads/' . $r['filename']), 'a' => $r['alt'] ?: $r['original'], 'f' => $r['filename']];
            header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
        case 'users': require_perm('system'); admin_users($post); break;
        case 'settings': require_perm('system'); admin_settings($post); break;
        case 'profile': admin_profile($post); break;
        default:
            if (isset($GLOBALS['orbita_admin_pages'][$a])) { require_perm('system'); $GLOBALS['orbita_admin_pages'][$a][1](); break; }
            http_response_code(404); admin_layout('Nenájdené', '', '<h1>Stránka neexistuje</h1>');
    }
}

function admin_login(bool $post): void {
    $err = '';
    if ($post) {
        check_csrf();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '?'; $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        q('DELETE FROM login_attempts WHERE ts < ?', [time() - 900]);
        if (val("SELECT COUNT(*) FROM login_attempts WHERE (ip=? OR email=?) AND email<>'[mcp]'", [$ip, $email]) >= 5) $err = 'Príliš veľa pokusov. Skúste to znova o 15 minút.';
        else {
            $u = row('SELECT * FROM users WHERE email=?', [$email]);
            $pw = (string)($_POST['password'] ?? '');
            $okPw = password_verify($pw, $u ? $u['password'] : hash_pw('neexistuje')); // rovnaký čas aj pre neexistujúci účet
            $good = $u && $okPw && (!$u['totp_secret'] || totp_ok($u['totp_secret'], (string)($_POST['code'] ?? ''), 'totp_last_' . $u['id']));
            if ($good) {
                if (password_needs_rehash($u['password'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) update('users', (int)$u['id'], ['password' => hash_pw($pw)]);
                session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id']; $_SESSION['seen'] = time();
                q("DELETE FROM login_attempts WHERE (ip=? OR email=?) AND email<>'[mcp]'", [$ip, $email]);
                update('users', (int)$u['id'], ['last_login' => now()]);
                $n = $_SESSION['next'] ?? null; unset($_SESSION['next']);
                redirect(is_string($n) && str_starts_with($n, 'mcp-oauth/authorize?') ? $n : 'admin'); // návrat do OAuth autorizácie konektora
            }
            insert('login_attempts', ['ip' => $ip, 'email' => $email, 'ts' => time()]);
            $err = 'Nesprávny e-mail, heslo alebo overovací kód.';
        }
    }
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
    $hudCss = <<<'CSS'
.hudbg{position:fixed;inset:0;overflow:hidden;pointer-events:none;z-index:0;background:radial-gradient(ellipse 70% 60% at 50% 50%,color-mix(in srgb,var(--acc) 9%,transparent) 0,transparent 70%)}
.orb{position:absolute;left:50%;top:50%;width:min(100vh,92vw);aspect-ratio:1;transform:translate(-50%,-50%)}
.orb canvas{position:absolute;inset:0;width:100%;height:100%}
.orb svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible;color:var(--acc)}
.orb .sat{filter:drop-shadow(0 0 6px currentColor)}
.orb text{font:500 11px ui-monospace,'JetBrains Mono',monospace;letter-spacing:.14em;fill:currentColor;opacity:.75}
@keyframes cmpspin{to{transform:rotate(360deg)}}
.hudt{position:fixed;z-index:1;font:500 11px ui-monospace,'JetBrains Mono',monospace;letter-spacing:.2em;text-transform:uppercase;color:var(--acc)}
.hudt .logo{display:flex;align-items:center;gap:12px;color:var(--fg);text-transform:uppercase}.hudt .logo span{font:600 15px/1 Barlow,Outfit,Inter,sans-serif;letter-spacing:.38em}.hudt .logo canvas{width:46px;height:46px;flex:none;margin:-8px 0}
.hudt.tl{left:28px;top:20px}.hudt.tr{right:28px;top:24px;text-align:right}
.hudt .clk{font:200 clamp(34px,4.6vw,58px)/1 Outfit,Inter,sans-serif;letter-spacing:.02em;color:var(--fg);text-transform:none}.hudt .clk i{font-style:normal;color:var(--acc);font-size:.62em}
.hudt .dt{color:var(--mut);margin-top:6px}.hudt .st{margin-top:10px;display:flex;gap:18px;justify-content:flex-end}.hudt .st+.dt{margin-top:8px}.hudt .st b{font-weight:500}.hudt .on::before{content:"";display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--acc);box-shadow:0 0 8px var(--acc);margin-right:8px;vertical-align:1px}
.hudb{position:fixed;left:50%;bottom:2.5vh;transform:translateX(-50%);z-index:1;text-align:center;pointer-events:none;width:max-content;max-width:90vw}
.hudb .hbig{font:200 clamp(38px,6.4vw,92px)/1 Outfit,Inter,sans-serif;letter-spacing:.28em;color:var(--fg);padding-left:.28em}.hudb .hbig em{font-style:normal;color:var(--acc)}
.hudb .sub{opacity:.8;font:500 11px ui-monospace,monospace;letter-spacing:.3em;text-transform:uppercase;color:var(--mut);margin-top:10px}.hudb .bar{height:2px;margin:12px auto 0;width:min(420px,70vw);background:linear-gradient(90deg,transparent,var(--acc),transparent);opacity:.7}
.hudp{position:fixed;right:24px;bottom:15vh;z-index:1;width:196px;font:12px/1.5 Inter,sans-serif;color:var(--txt);padding:14px 16px;pointer-events:none}
.hudp h4{margin:0 0 10px;font:500 11px ui-monospace,monospace;letter-spacing:.2em;text-transform:uppercase;color:var(--acc)}.hudp li{list-style:none;padding:5px 0;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;gap:10px}.hudp ul{margin:0;padding:0}.hudp li span.wn{color:#E5A03A}.hudp li span.gd{color:var(--acc)}.hudp li span{color:var(--mut);font:11px ui-monospace,monospace}
.brk,.lgbox{--bl:14px}.brk::before,.brk::after,.lgbox::before,.lgbox::after{content:"";position:absolute;width:var(--bl);height:var(--bl);border:1px solid var(--acc);opacity:.8}.brk::before,.lgbox::before{left:-1px;top:-1px;border-right:0;border-bottom:0}.brk::after,.lgbox::after{right:-1px;bottom:-1px;border-left:0;border-top:0}
.lgbox{position:relative;z-index:2;display:block;height:auto;width:min(330px,calc(100% - 28px));box-sizing:border-box;margin:0 auto;padding:22px 22px 20px;border:1px solid var(--line2);border-radius:6px;background:color-mix(in srgb,var(--panel) 82%,transparent);backdrop-filter:none;box-shadow:0 20px 60px rgba(0,0,0,.35)}html.lt .lgbox{box-shadow:0 20px 60px rgba(80,55,38,.14)}
.lgwrap{position:relative;z-index:2;min-height:100vh;display:flex;align-items:center;justify-content:center}
body.lgout .orb{transition:transform .85s cubic-bezier(.5,0,.9,.4),opacity .85s;transform:translate(-50%,-50%) scale(5)!important;opacity:0!important}body.lgout .lgbox,body.lgout .hudt,body.lgout .hudb,body.lgout .hudp{transition:opacity .45s,transform .85s;opacity:0;transform:scale(1.15)}body.lgout .hudbg{transition:opacity .85s .1s;opacity:0}body.lgout{background:var(--bg)}
@media(max-width:1100px){.hudp{display:none}}
@media(max-width:820px){.lgwrap{justify-content:center}.lgbox{margin:0 auto;background:color-mix(in srgb,var(--panel) 74%,transparent)}.orb{left:50%;width:130vw;opacity:.6}.hudb{left:50%;opacity:.7}.hudt.tl{left:14px;top:12px}.hudt .clk{font-size:30px}.hudt.tr{right:14px;top:14px}.hudt .st{gap:10px}}

CSS;
    $hud = '<div class="hudbg" aria-hidden="true"><div class="orb"><canvas id="orbc"></canvas></div></div>'
        . '<div class="hudt tl" aria-hidden="true"><div class="clk" id="clk">00:00<i>:00</i></div><div class="dt" id="dt"></div></div>'
        . '<div class="hudt tr" aria-hidden="true"><div class="logo"><canvas id="lgc" width="92" height="92" aria-hidden="true"></canvas><span>ORBITA</span></div></div>'
        . '<div class="hudp brk"><h4>Zabezpečenie</h4><ul><li>Heslá<span>' . (defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'bcrypt') . '</span></li><li>Formuláre<span>CSRF token</span></li><li>Prihlásenie<span>2FA · TOTP</span></li><li>Pokusy<span>5 / 15 min</span></li><li>Spojenie<span class="' . (empty($_SERVER['HTTPS']) ? 'wn' : 'gd') . '">' . (empty($_SERVER['HTTPS']) ? 'bez HTTPS' : 'HTTPS') . '</span></li></ul></div>'
        . '';
    $js = <<<'JS'
(function(){
var cv=document.getElementById('orbc');if(!cv)return;if(matchMedia('(prefers-reduced-motion:reduce)').matches){var sv=document.querySelector('.orb svg');if(sv&&sv.pauseAnimations)sv.pauseAnimations()}var ctx=cv.getContext('2d'),rm=matchMedia('(prefers-reduced-motion:reduce)').matches,lt=document.documentElement.classList.contains('lt');
var acc=(getComputedStyle(document.documentElement).getPropertyValue('--acc')||'#3CFFD0').trim(),c=[60,255,208];
if(/^#[0-9a-f]{6}$/i.test(acc))c=[parseInt(acc.slice(1,3),16),parseInt(acc.slice(3,5),16),parseInt(acc.slice(5,7),16)];
var W,H,dpr,px=0,py=0,tx=0,ty=0;function fit(){dpr=Math.min(devicePixelRatio||1,2);W=cv.clientWidth;H=cv.clientHeight;cv.width=W*dpr;cv.height=H*dpr;ctx.setTransform(dpr,0,0,dpr,0,0)}fit();addEventListener('resize',fit);
if(!rm)addEventListener('pointermove',function(e){tx=(e.clientX/innerWidth-.5)*.4;ty=(e.clientY/innerHeight-.5)*.25},{passive:true});
var PAL=[c,[120,225,255],[229,165,60],[255,255,255].map(function(v,k){return Math.round((v+c[k])/2)}),c],k0=lt?.7:1;
function pal(u){u=((u%1)+1)%1*4;var a=Math.floor(u),f=u-a,A=PAL[a],B=PAL[a+1];return A.map(function(v,k){return Math.round((v+(B[k]-v)*f)*k0)})}
var CS=[],NC=48,i,j;for(i=0;i<NC;i++)CS.push('rgb('+pal(i/NC)+')');
var NM=72,K=110,PH=[],TH=[],CT=[],ST=[];for(i=0;i<NM;i++)PH.push(i/NM*6.28318);for(j=0;j<K;j++){var th0=-1.48+2.96*j/(K-1);TH.push(th0);CT.push(Math.cos(th0));ST.push(Math.sin(th0))}
var T=0,last=0,cur=1,tgt=1,orb=document.querySelector('.orb'),cutP=0,cutT=0,cutA=0,cutAT=0,cutTm,IM=[],cy_=1,sy=0,cp=1,sp_=0,Rr=1,cx=0,cyy=0,F=3,O=[0,0,0];
function dsp(ph,th,t){var d=.05*Math.sin(3*ph+t*.0006+2.1*th)+.036*Math.sin(5*ph-t*.0008+3.3*th)+.026*Math.sin(9*ph+t*.0011-6*th),dc=th-cutP*1.25;
 if(cutA>.01)d+=cutA*Math.exp(-dc*dc*6)*(.045*Math.sin(13*ph+t*.0028)+.03);
 for(var q=0;q<IM.length;q++){var m=IM[q],age=t-m.t,dd=th-m.th;d+=.05*Math.exp(-age*.0012)*Math.sin(dd*12-age*.007)*Math.exp(-dd*dd*1.6)}return d}
function pt(ph,th,t,ct,st){var d=1+dsp(ph,th,t),pw=ph+.03*Math.sin(th*7+t*.0009+ph*2),x=ct*Math.cos(pw)*d,y=st*d,z=ct*Math.sin(pw)*d,x1=x*cy_+z*sy,z1=-x*sy+z*cy_,y2=y*cp-z1*sp_,z2=y*sp_+z1*cp,s=F/(F-z2);O[0]=cx+x1*Rr*s;O[1]=cyy+y2*Rr*s;O[2]=z2;return s}
function hit(el){var v=el.value||'',L=v.length,ch=v.charCodeAt(L-1)||0;cutT=Math.sin(L*.83+ch*.11)*.72;cutAT=1;IM.push({th:cutP*1.25,t:T});if(IM.length>6)IM.shift();clearTimeout(cutTm);cutTm=setTimeout(function(){cutAT=0},1500)}
function frame(tt){var dt=Math.min(64,tt-last);last=tt;cur+=(tgt-cur)*Math.min(1,dt*.0035);T+=dt*(.5+.4*cur);var t=T;
 if(orb)orb.style.opacity=(.72+.28*Math.min(cur,1)).toFixed(3);
 px+=(tx-px)*.04;py+=(ty-py)*.04;cutP+=(cutT-cutP)*Math.min(1,dt*.004);cutA+=(cutAT-cutA)*Math.min(1,dt*(cutAT>cutA?.006:.0016));
 while(IM.length&&t-IM[0].t>5000)IM.shift();
 ctx.clearRect(0,0,W,H);var yaw=t*.00022+px,pit=.4+.12*Math.sin(t*.00008)+py;cy_=Math.cos(yaw);sy=Math.sin(yaw);cp=Math.cos(pit);sp_=Math.sin(pit);cx=W/2;cyy=H/2;Rr=W*.3;
 ctx.globalCompositeOperation=lt?'source-over':'lighter';
 var cg=ctx.createRadialGradient(cx,cyy,Rr*.55,cx,cyy,Rr*1.15);cg.addColorStop(0,'rgba('+c+',0)');cg.addColorStop(.8,'rgba('+c+','+(lt?.07:.1)+')');cg.addColorStop(1,'rgba('+c+',0)');ctx.fillStyle=cg;ctx.fillRect(0,0,W,H);
 var base=Math.max(1,W/820*1.35),li=-1,sh=.15*Math.sin(t*.0002);
 for(i=0;i<NM;i++){var ph=PH[i];for(j=0;j<K;j++){var s=pt(ph,TH[j],t,CT[j],ST[j]),X=O[0],Y=O[1],rf=Math.hypot(X-cx,Y-cyy)/Rr,e=rf>1?1:rf,a=(.08+.92*e*e*e)*(.4+.6*(O[2]+1)/2)*(lt?1.15:.95);
  var ci=Math.floor((((Y-cyy)/(Rr*2.3)+.5+sh)%1+1)%1*NC);if(ci!==li){ctx.fillStyle=CS[ci];li=ci}
  ctx.globalAlpha=a>1?1:a;var z=base*s;ctx.fillRect(X-z/2,Y-z/2,z,z)}}
 if(cutA>.02){ctx.globalAlpha=1;var cl=cutP*1.25,cc=Math.cos(cl),ss=Math.sin(cl);ctx.beginPath();for(j=0;j<=120;j++){pt(j/120*6.28318,cl,t,cc,ss);j?ctx.lineTo(O[0],O[1]):ctx.moveTo(O[0],O[1])}ctx.closePath();ctx.fillStyle='rgba('+c+','+(.05*cutA).toFixed(3)+')';ctx.fill();ctx.strokeStyle='rgba('+c+','+(.6*cutA).toFixed(3)+')';ctx.lineWidth=1.3;ctx.stroke()}
 ctx.globalAlpha=1}
var calmT,fo=document.querySelector('.lgbox form');function calm(d){clearTimeout(calmT);calmT=setTimeout(function(){tgt=.45},d)}
function bump(){tgt=1;calm(2600)}calm(3200);
if(fo&&!rm){fo.addEventListener('input',function(e){if(e.target&&e.target.value!==undefined)hit(e.target)});fo.addEventListener('input',bump);fo.addEventListener('keydown',bump);fo.addEventListener('focusin',bump)}
var busy=false;
if(fo)fo.addEventListener('submit',function(ev){if(busy||!window.fetch)return;ev.preventDefault();busy=true;tgt=1;clearTimeout(calmT);var btn=fo.querySelector('button.btn');if(btn){btn.disabled=true;btn.dataset.t=btn.textContent;btn.textContent='Overujem…'}
fetch(location.href,{method:'POST',body:new URLSearchParams(new FormData(fo)),credentials:'same-origin',redirect:'follow'}).then(function(r){
 if(r.redirected&&!/login/.test(r.url)){try{if(/\/admin\/?(\?.*)?$/.test(r.url))sessionStorage.setItem('orbita-enter','1')}catch(e){}document.body.classList.add('lgout');tgt=1.6;setTimeout(function(){location.href=r.url},rm?0:820);return}
 return r.text().then(function(h){var d=new DOMParser().parseFromString(h,'text/html'),f=d.querySelector('.flash'),m=f?f.textContent:'Prihlásenie sa nepodarilo, skúste znova.';var box=fo.querySelector('.flash');if(!box){box=document.createElement('div');box.className='flash err';box.setAttribute('role','alert');fo.parentNode.insertBefore(box,fo)}box.textContent=m;busy=false;if(btn){btn.disabled=false;btn.textContent=btn.dataset.t}var tk=d.querySelector('input[name=_t]');if(tk&&fo._t)fo._t.value=tk.value;fo.password.value='';if(fo.code)fo.code.value='';fo.password.focus();bump()})
}).catch(function(){busy=false;if(btn){btn.disabled=false;btn.textContent=btn.dataset.t}fo.submit()})});
var t0=performance.now();function loop(t){if(!document.hidden)frame(t-t0);if(!rm)requestAnimationFrame(loop)}if(rm){tgt=cur=.8;frame(5000)}else requestAnimationFrame(loop);
var ck=document.getElementById('clk'),dt=document.getElementById('dt'),D=['NE','PO','UT','ST','ŠT','PI','SO'],M=['JAN','FEB','MAR','APR','MÁJ','JÚN','JÚL','AUG','SEP','OKT','NOV','DEC'];function z(n){return(n<10?'0':'')+n}
function tick(){var n=new Date();ck.innerHTML=z(n.getHours())+':'+z(n.getMinutes())+'<i>:'+z(n.getSeconds())+'</i>';dt.textContent=D[n.getDay()]+' · '+n.getDate()+'. '+M[n.getMonth()]+' '+n.getFullYear()}tick();setInterval(tick,1000)})();

(function(){var cv=document.getElementById('lgc');if(!cv)return;var x=cv.getContext('2d'),S=cv.width,h=S/2,lt=document.documentElement.classList.contains('lt'),rm=matchMedia('(prefers-reduced-motion:reduce)').matches,cs=getComputedStyle(document.documentElement),
ac=(cs.getPropertyValue('--acc')||'#3CFFD0').trim(),bg=(cs.getPropertyValue('--bg')||'#05060A').trim(),I=lt?[27,35,48]:[242,244,248],A=[60,255,208];if(/^#[0-9a-f]{6}$/i.test(ac))A=[parseInt(ac.slice(1,3),16),parseInt(ac.slice(3,5),16),parseInt(ac.slice(5,7),16)];
function ss(v){v=v<0?0:v>1?1:v;return v*v*(3-2*v)}function mix(a,b,m){return a.map(function(v,k){return Math.round(v+(b[k]-v)*m)}).join(',')}
function pr(a,tilt,yaw,roll){var X=Math.cos(a),Y=Math.sin(a),y1=Y*Math.cos(tilt),z1=Y*Math.sin(tilt),x2=X*Math.cos(yaw)+z1*Math.sin(yaw),z2=-X*Math.sin(yaw)+z1*Math.cos(yaw),cr=Math.cos(roll),sr=Math.sin(roll);return[h+(x2*cr-y1*sr)*h*.83,h+(x2*sr+y1*cr)*h*.83,z2]}
/* cyklus 20 s: ploché logo → 3D (planéta, naklonená dráha, obiehajúci satelit) → späť do plochého */
function draw(t){var P=20000,u=(t%P)/P,m=ss((u-.1)/.16)*(1-ss((u-.74)/.16)),tilt=m*(.95+.2*Math.sin(t*.00021)),yaw=m*.5*Math.sin(t*.00032),roll=-.38*m,R=h*(.12+.28*m),N=72,sa=-.7854+6.2832*3*ss((u-.1)/.8),k,p,q;
 x.clearRect(0,0,S,S);var lw=S*(1/16-(1/16-1/36)*m);
 function ring(front){for(k=0;k<N;k++){p=pr(k/N*6.2832,tilt,yaw,roll);q=pr((k+1)/N*6.2832,tilt,yaw,roll);if((p[2]+q[2]>=0)!==front)continue;x.strokeStyle='rgba('+I+','+(front?1-.15*m:.4+.6*(1-m))+')';x.lineWidth=lw;x.lineCap='round';x.beginPath();x.moveTo(p[0],p[1]);x.lineTo(q[0],q[1]);x.stroke()}}
 var st=pr(sa,tilt,yaw,roll);function sat(){var r=S/12*(1+.3*m*st[2]);x.save();x.shadowColor='rgba('+A+','+m+')';x.shadowBlur=S/6*m;x.fillStyle='rgb('+mix(I,A,m)+')';x.beginPath();x.arc(st[0],st[1],r,0,6.2832);if(m<.98){x.lineWidth=S/14*(1-m);x.strokeStyle=bg;x.stroke()}x.fill();x.restore()}
 ring(false);if(st[2]<0)sat();
 var g=x.createRadialGradient(h-R*.35*m,h-R*.4*m,R*.1,h,h,R);g.addColorStop(0,'rgb('+mix(I,lt?[70,84,104]:[255,255,255],m)+')');g.addColorStop(1,'rgb('+mix(I,lt?[20,28,40]:[196,204,216],m)+')');x.fillStyle=g;x.beginPath();x.arc(h,h,R,0,6.2832);x.fill();
 ring(true);if(st[2]>=0)sat()}
if(rm)draw(0);else(function l(t){draw(t);requestAnimationFrame(l)})(0)})();
JS;
    echo '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Prihlásenie – Orbita</title><style>' . css() . $hudCss . '</style><script>try{if(localStorage.getItem("orbita-theme")==="light")document.documentElement.classList.add("lt")}catch(e){}</script></head><body>' . $hud . '<div class="lgwrap"><main class="lgbox"><div class="mono">Orbita CMS</div><h1 style="margin:6px 0 16px;font-size:30px">Prihlásenie</h1>'
        . ($err ? '<div class="flash err" role="alert">' . e($err) . '</div>' : '')
        . '<form method="post">' . csrf_field() . '<div class="f"><label for="email">E-mail</label><input id="email" type="email" name="email" required autofocus autocomplete="username"></div><div class="f"><label for="pw">Heslo</label><input id="pw" type="password" name="password" required autocomplete="current-password"></div><div class="f"><label for="code">Overovací kód (ak máte zapnutý)</label><input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></div><button class="btn p">Prihlásiť sa →</button></form></main></div><script>' . $js . '</script></body></html>';
}

function dashboard_cache_card(): string {
    if (!can('system')) return '';
    if (function_exists('sc_status')) {
        $st = sc_status(); $c = sc_cfg(); $feat = count(array_filter(array_intersect_key($c, array_flip(['gzip', 'minify', 'lazy', 'lcp', 'defer', 'delay', 'yt', 'speculation', 'fonts', 'vitals']))));
        return '<div class="card" style="margin:16px 0;display:flex;gap:28px;align-items:center;flex-wrap:wrap"><div style="min-width:170px"><div class="mono">StarCache</div><h3 class="' . ($st['on'] ? 'ok' : 'mut') . '" style="margin:4px 0 0">' . ($st['on'] ? '● Cache zapnutá' : 'Cache vypnutá') . '</h3></div>'
            . '<div><div class="mono">Stránok v cache</div><div style="font-size:22px">' . $st['pages'] . '</div></div><div><div class="mono">Veľkosť</div><div style="font-size:22px">' . e($st['size_h']) . '</div></div><div><div class="mono">Optimalizácie</div><div style="font-size:22px">' . $feat . ' z 10</div></div>'
            . '<form method="post" action="' . e(url('admin/starcache')) . '" class="row" style="gap:8px;margin-left:auto">' . csrf_field() . '<input type="hidden" name="back" value="' . e(url('admin')) . '"><button class="btn" name="do" value="preload">Preload</button><button class="btn p" name="do" value="purge">Vymazať cache</button><a class="btn s" href="' . e(url('admin/starcache')) . '">Nastavenia</a></form></div>';
    }
    if (isset(plugins_available()['starcache']))
        return '<div class="card" style="margin:16px 0;display:flex;gap:16px;align-items:center;flex-wrap:wrap"><div><div class="mono">StarCache</div><h3 class="wr" style="margin:4px 0 0">Plugin je nainštalovaný, ale vypnutý</h3><p class="mut" style="margin:4px 0 0;font-size:14px">Zapnite ho a web bude rýchlejší.</p></div><form method="post" action="' . e(url('admin/plugins')) . '" style="margin-left:auto">' . csrf_field() . '<input type="hidden" name="slug" value="starcache"><button class="btn p" name="on" value="1">Zapnúť StarCache</button></form></div>';
    return '';
}

function admin_dashboard(): void {
    $n = fn(string $w) => (int)val("SELECT COUNT(*) FROM posts WHERE $w");
    $h = (int)date('G'); $greet = $h < 11 ? 'Dobré ráno' : ($h < 18 ? 'Dobrý deň' : 'Dobrý večer');
    $review = $n("type='article' AND status='review'");
    $recent = rows("SELECT id,title,status,updated_at FROM posts WHERE type='article' ORDER BY updated_at DESC LIMIT 6");
    $cards = [['Články', $n("type='article'"), 'publikovaných ' . $n("type='article' AND status='published'")], ['Stránky', $n("type='page'"), ''], ['Médiá', (int)val('SELECT COUNT(*) FROM media'), ''], ['Používatelia', (int)val('SELECT COUNT(*) FROM users'), '']];
    $o = '<div class="top"><div><div class="mono">Riadiace centrum · ' . e(setting('site_name')) . '</div><h1 style="margin-top:12px">' . $greet . ', ' . e(explode(' ', user()['name'])[0]) . '.</h1><p class="mut">' . ($review ? "$review čl. čaká na schválenie." : 'Nič nečaká na schválenie.') . '</p></div><a class="btn p" href="' . e(url('admin/articles/new')) . '">Nový článok +</a></div><div class="grid g4" style="margin-bottom:16px">';
    $kic = ['<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>', '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>', '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="m21 16-5-5-8 8"/>', '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>'];
    foreach ($cards as $ci => $c) $o .= '<div class="card kcard"><div class="kic"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $kic[$ci] . '</svg></div><div class="mono">' . e($c[0]) . '</div><div class="big">' . $c[1] . '</div><div class="mut" style="font-size:13px">' . e($c[2]) . '</div></div>';
    $o .= '</div>' . (!empty(config()['index_urls']) ? '<div class="card" id="prettyc" hidden style="margin-bottom:16px;display:none;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap"><div><b>Adresy majú v sebe index.php</b><div class="mut" style="font-size:13px">Váš hosting podporuje pekné adresy (napr. /aktivity-nadacie). Zapnite ich jedným kliknutím.</div></div><form method="post" action="' . e(url('admin/settings')) . '">' . csrf_field() . '<button class="btn p" name="prettyurls" value="1">Zapnúť pekné adresy</button></form></div><script>fetch(' . json_encode(base_path() . '/rewrite-check') . ',{cache:"no-store"}).then(function(r){return r.text()}).then(function(t){if(t.trim()==="orbita-ok"){var c=document.getElementById("prettyc");c.hidden=false;c.style.display="flex"}}).catch(function(){})</script>' : '') . dashboard_cache_card() . stats_card() . '<div class="grid g2"><div class="card"><h3 style="margin-bottom:10px">Nedávne články</h3><table>';
    foreach ($recent as $r) $o .= '<tr><td><a href="' . e(url('admin/articles/' . $r['id'])) . '">' . e($r['title']) . '</a><div class="mut" style="font-size:12px">' . e($r['updated_at']) . '</div></td><td style="text-align:right">' . status_tag($r['status']) . '</td></tr>';
    $o .= $recent ? '' : '<tr><td class="mut">Zatiaľ žiadne články. Napíšte prvý alebo importujte z WordPressu.</td></tr>';
    $cacheOn = function_exists('sc_status') ? sc_status()['on'] : setting('cache') === '1';
    $dbsize = '';
    if (config()['db']['driver'] === 'sqlite' && is_file(config()['db']['path'])) $dbsize = ' · ' . round(filesize(config()['db']['path']) / 1048576, 1) . ' MB';
    $o .= '</table></div><div class="card"><h3 style="margin-bottom:10px">Systém</h3><p>PHP ' . PHP_VERSION . '<br>Databáza: ' . e(config()['db']['driver']) . $dbsize . '<br>Cache stránok: <span class="' . ($cacheOn ? 'ok' : 'wr') . '">' . ($cacheOn ? 'zapnutá' : 'vypnutá') . '</span><br>Orbita ' . ORBITA_VERSION . '<br>Indexovanie: ' . (setting('noindex') === '1' ? '<span class="wr">vypnuté (web je skrytý)</span>' : '<span class="ok">zapnuté</span>') . '</p>';
    if (can('system')) $o .= '<a class="btn" href="' . e(url('admin/import')) . '">Import z WordPressu</a>';
    admin_layout('Prehľad', 'overview', $o . '</div></div>');
}

function admin_posts(string $type, array $seg, bool $post): void {
    $base = $type === 'page' ? 'pages' : 'articles'; $lbl = $type === 'page' ? 'Stránky' : 'Články';
    $arg = $seg[2] ?? null;
    if ($post && $arg === 'save') { save_post($type); return; }
    if ($post && $arg === 'delete') {
        $p = row('SELECT * FROM posts WHERE id=?', [(int)($_POST['id'] ?? 0)]);
        if ($p && ($p['author_id'] == user()['id'] || can('others'))) { q('DELETE FROM tags WHERE post_id=?', [$p['id']]); q('DELETE FROM post_versions WHERE post_id=?', [$p['id']]); q('DELETE FROM posts WHERE id=?', [$p['id']]); cache_purge(); flash('Zmazané.'); }
        redirect("admin/$base");
    }
    if ($post && $arg === 'duplicate') { post_duplicate($type); return; }
    if ($post && $arg === 'bulk') { post_bulk($type); return; }
    if ($arg !== null) { edit_post($type, $arg === 'new' ? 0 : (int)$arg); return; }
    require_perm('write');
    $f = $_GET['status'] ?? ''; $w = 'type=?'; $a = [$type];
    if (in_array($f, ['draft', 'review', 'published'], true)) { $w .= ' AND status=?'; $a[] = $f; }
    if (!can('others')) { $w .= ' AND author_id=?'; $a[] = user()['id']; }
    $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100); $cat = $type === 'article' ? (int)($_GET['cat'] ?? 0) : 0; $sort = (string)($_GET['sort'] ?? 'new');
    if ($q !== '') { $like = '%' . strtr($q, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%'; $w .= " AND (p.title LIKE ? ESCAPE '\\' OR p.slug LIKE ? ESCAPE '\\' OR p.excerpt LIKE ? ESCAPE '\\' OR p.body LIKE ? ESCAPE '\\')"; array_push($a, $like, $like, $like, $like); }
    if ($cat) { $w .= ' AND p.category_id=?'; $a[] = $cat; }
    $w = str_replace('type=?', 'p.type=?', $w); $w = preg_replace('~ AND (status|author_id)=\?~', ' AND p.$1=?', $w);
    $orders = ['new' => 'COALESCE(p.published_at, p.created_at) DESC, p.id DESC', 'old' => 'COALESCE(p.published_at, p.created_at) ASC, p.id ASC', 'edited' => 'p.updated_at DESC, p.id DESC', 'title' => 'p.title ASC'];
    if (!isset($orders[$sort])) $sort = 'new';
    $rs = rows("SELECT p.*, u.name AS an, c.name AS cn FROM posts p LEFT JOIN users u ON u.id=p.author_id LEFT JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY " . $orders[$sort] . " LIMIT 300", $a);
    $keep = fn(string $st) => '?' . http_build_query(array_filter(['status' => $st, 'q' => $q, 'cat' => $cat ?: null, 'sort' => $sort !== 'new' ? $sort : null], fn($v) => $v !== '' && $v !== null), '', '&amp;');
    $ico = ['edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>', 'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>', 'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>', 'trash' => '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/>'];
    $svg = fn($k) => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ico[$k] . '</svg>';
    $one = $type === 'page' ? 'stránku' : 'článok';
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>' . $lbl . '</h1></div><a class="btn p" href="' . e(url("admin/$base/new")) . '">' . ($type === 'page' ? 'Nová stránka' : 'Nový článok') . ' +</a></div>';
    $o .= '<form method="get" class="lbar" role="search"><input type="hidden" name="status" value="' . e($f) . '"><div class="lpills">';
    foreach (['' => 'Všetky', 'published' => 'Publikované', 'review' => 'Na schválenie', 'draft' => 'Koncepty'] as $k => $l) $o .= '<a class="pill' . ($f === $k ? ' on' : '') . '" href="' . $keep((string)$k) . '">' . $l . '</a>';
    $catOpts = '<option value="0">Všetky kategórie</option>'; if ($type === 'article') foreach (rows('SELECT id, name FROM categories ORDER BY name') as $c) $catOpts .= '<option value="' . (int)$c['id'] . '"' . ($cat === (int)$c['id'] ? ' selected' : '') . '>' . e($c['name']) . '</option>';
    $o .= '</div><div class="lfind"><label class="lsearch"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/></svg><input type="search" name="q" value="' . e($q) . '" placeholder="Hľadať…" aria-label="Hľadať v názve a texte" autocomplete="off"></label>'
        . ($type === 'article' ? '<select name="cat" class="lsel" aria-label="Kategória" onchange="this.form.submit()">' . $catOpts . '</select>' : '')
        . '<select name="sort" class="lsel" aria-label="Zoradiť" onchange="this.form.submit()">' . implode('', array_map(fn($k, $l) => '<option value="' . $k . '"' . ($sort === $k ? ' selected' : '') . '>' . $l . '</option>', ['new', 'old', 'edited', 'title'], ['Najnovšie', 'Najstaršie', 'Naposledy upravené', 'Názov A–Z'])) . '</select>'
        . ($q !== '' || $cat || $sort !== 'new' ? '<a class="lclr" href="' . ($f !== '' ? '?status=' . e($f) : '?') . '" title="Zrušiť filter" aria-label="Zrušiť filter">✕</a>' : '') . '<button class="sr" hidden>Hľadať</button></div></form>'
        . '<form method="post" action="' . e(url("admin/$base/bulk")) . '" id="bulk">' . csrf_field()
        . '<div class="bulkbar" id="bbar" hidden><span id="bcnt" class="mut"></span><select name="act" aria-label="Hromadná akcia"><option value="">Hromadná akcia…</option>' . (can('publish') ? '<option value="published">Publikovať</option>' : '') . '<option value="draft">Previesť na koncept</option><option value="duplicate">Duplikovať</option><option value="delete">Zmazať</option></select><button class="btn s p" type="submit">Použiť</button></div>'
        . '<div class="card"><table><tr><th style="width:36px"><input type="checkbox" id="ball" aria-label="Označiť všetko"></th><th>Názov</th><th>' . ($type === 'article' ? 'Kategória' : 'Adresa') . '</th><th>Autor</th><th>'. ($sort === 'edited' ? 'Zmenené' : 'Dátum') . '</th><th>Stav</th><th style="width:150px">Akcie</th></tr>';
    foreach ($rs as $r) {
        $own = $r['author_id'] == user()['id'] || can('others');
        $view = $r['status'] === 'published' ? '<a class="ib sm" target="_blank" rel="noopener" title="Zobraziť na webe" aria-label="Zobraziť na webe" href="' . e(post_url($r + ['type' => $type])) . '">' . $svg('eye') . '</a>' : '';
        $o .= '<tr><td>' . ($own ? '<input type="checkbox" class="bsel" name="ids[]" value="' . (int)$r['id'] . '" aria-label="Označiť ' . e($r['title']) . '">' : '') . '</td><td><a href="' . e(url("admin/$base/" . $r['id'])) . '"><b>' . e($r['title']) . '</b></a></td><td class="mut">' . e($type === 'article' ? ($r['cn'] ?? '—') : '/' . $r['slug']) . '</td><td class="mut">' . e($r['an'] ?? '') . '</td><td class="mut dt">' . e(substr($sort === 'edited' ? $r['updated_at'] : ($r['published_at'] ?: $r['created_at']), 0, 16)) . '</td><td>' . status_tag($r['status']) . '</td>'
            . '<td><div class="acts"><a class="ib sm" title="Upraviť" aria-label="Upraviť" href="' . e(url("admin/$base/" . $r['id'])) . '">' . $svg('edit') . '</a>' . $view
            . '<button class="ib sm" type="submit" form="dup' . (int)$r['id'] . '" title="Duplikovať" aria-label="Duplikovať">' . $svg('copy') . '</button>'
            . ($own ? '<button class="ib sm dng" type="submit" form="del' . (int)$r['id'] . '" title="Zmazať" aria-label="Zmazať" data-t="' . e($r['title']) . '">' . $svg('trash') . '</button>' : '') . '</div></td></tr>';
    }
    if (!$rs) $o .= '<tr><td colspan="7" class="mut">' . ($q !== '' || $cat ? 'Nič sa nenašlo. Skúste iné slovo alebo zrušte filter.' : 'Nič tu zatiaľ nie je.') . '</td></tr>';
    $o .= '</table></div></form>';
    foreach ($rs as $r) $o .= '<form id="dup' . (int)$r['id'] . '" method="post" action="' . e(url("admin/$base/duplicate")) . '" hidden>' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"></form>'
        . '<form id="del' . (int)$r['id'] . '" method="post" action="' . e(url("admin/$base/delete")) . '" hidden>' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"></form>';
    $o .= <<<'JS'
<script>
(function(){var bulk=document.getElementById('bulk'),all=document.getElementById('ball'),bar=document.getElementById('bbar'),cnt=document.getElementById('bcnt');
function sel(){return [].slice.call(bulk.querySelectorAll('.bsel'))}
function upd(){var n=sel().filter(function(c){return c.checked}).length;bar.hidden=!n;cnt.textContent='Označených: '+n;all.checked=n>0&&n===sel().length;all.indeterminate=n>0&&n<sel().length}
all.addEventListener('change',function(){sel().forEach(function(c){c.checked=all.checked});upd()});
bulk.addEventListener('change',function(e){if(e.target.classList.contains('bsel'))upd()});
bulk.addEventListener('submit',function(e){var a=bulk.act.value;if(!a){e.preventDefault();return}var n=sel().filter(function(c){return c.checked}).length;if(a==='delete'&&!confirm('Naozaj zmazať označené položky ('+n+')? Verzie sa zmažú tiež.'))e.preventDefault()});
document.querySelectorAll('.ib.dng').forEach(function(b){b.addEventListener('click',function(e){if(!confirm('Naozaj zmazať „'+b.dataset.t+'“? Verzie sa zmažú tiež.'))e.preventDefault()})});
})();
</script>
JS;
    admin_layout($lbl, $base, $o);
}

/** Výber obrázka z knižnice médií (náhľad + tlačidlá). Hodnota = názov súboru v skrytom poli. */
function media_field(string $name, string $label, string $cur, string $empty): string {
    $img = $cur !== '' ? '<img src="' . e(url('uploads/' . $cur)) . '" alt="">' : '';
    return '<div class="f"><label>' . e($label) . '</label><div class="mpf" data-empty="' . e($empty) . '"><input type="hidden" name="' . e($name) . '" value="' . e($cur) . '">'
        . '<button type="button" class="mpf-pick" aria-label="Vybrať z médií: ' . e($label) . '">' . ($img ?: '<span class="mut">' . e($empty) . '</span>') . '</button>'
        . '<div class="mpf-a"><button type="button" class="btn s mpf-sel">Vybrať z médií</button><button type="button" class="btn s mpf-clr"' . ($cur === '' ? ' hidden' : '') . '>Odstrániť</button></div></div></div>';
}
function seo_card(array $p, string $type, callable $opt): string {
    $faq = json_decode((string)($p['faq'] ?? ''), true) ?: [];
    $host = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $prefix = $host . base_path() . '/' . permalink_prefix($type, $p);
    $row = fn($q, $a) => '<div class="faqr"><input type="text" name="faq_q[]" value="' . e($q) . '" placeholder="Otázka" aria-label="Otázka"><textarea name="faq_a[]" rows="2" placeholder="Stručná odpoveď" aria-label="Odpoveď">' . e($a) . '</textarea><button type="button" class="btn s faqx">Odstrániť</button></div>';
    $o = '<div class="card" id="seocard"><h3 style="margin-bottom:12px">SEO a GEO</h3>'
        . '<div class="serp" id="serp" aria-label="Náhľad vo výsledkoch vyhľadávania"><div class="serp-u" id="serpu"></div><div class="serp-t" id="serpt"></div><div class="serp-d" id="serpd"></div></div>'
        . '<div class="f"><label for="seot">SEO titulok <span class="cc" id="cct"></span></label><input id="seot" type="text" name="seo_title" maxlength="250" value="' . e($p['seo_title'] ?? '') . '" placeholder="predvolene nadpis"></div>'
        . '<div class="f"><label for="seod">Meta popis <span class="cc" id="ccd"></span></label><textarea id="seod" name="seo_desc" rows="3" maxlength="400" placeholder="predvolene odpoveď v skratke alebo začiatok textu">' . e($p['seo_desc'] ?? '') . '</textarea></div>'
        . '<div class="f"><label for="seof">Hlavné kľúčové slovo</label><input id="seof" type="text" name="seo_focus" maxlength="120" value="' . e($p['seo_focus'] ?? '') . '"></div>'
        . media_field('seo_image', 'Obrázok pre sociálne siete', (string)($p['seo_image'] ?? ''), 'Predvolene titulný obrázok');
    $o .= '<h4 style="margin:14px 0 4px">GEO: časté otázky (FAQ)</h4><p class="mut" style="font-size:12px;margin:0 0 8px">Zobrazia sa pod textom a pridajú sa ako štruktúrované dáta FAQPage, z ktorých čerpajú AI vyhľadávače a odpovede Googlu.</p><div id="faqs">';
    foreach ($faq as $x) $o .= $row($x['q'] ?? '', $x['a'] ?? '');
    $o .= '</div><button type="button" class="btn s" id="faqadd">Pridať otázku +</button><template id="faqt">' . $row('', '') . '</template>'
        . '<span id="serpbase" data-p="' . e($prefix) . '" data-site="' . e(setting('site_name', 'Orbita')) . '" hidden></span></div>';
    return $o;
}
function faq_from_post(): ?string {
    $out = [];
    foreach ((array)($_POST['faq_q'] ?? []) as $i => $qq) {
        $q = trim(strip_tags((string)$qq)); $a = trim(strip_tags((string)($_POST['faq_a'][$i] ?? '')));
        if ($q !== '' && $a !== '' && count($out) < 20) $out[] = ['q' => mb_substr($q, 0, 250), 'a' => mb_substr($a, 0, 1500)];
    }
    return $out ? json_encode($out, JSON_UNESCAPED_UNICODE) : null;
}
function post_duplicate(string $type): void {
    require_perm('write');
    $base = $type === 'page' ? 'pages' : 'articles';
    $new = post_copy((int)($_POST['id'] ?? 0), $type);
    if ($new) { cache_purge(); flash('Vytvorená kópia (koncept).'); redirect("admin/$base/$new"); }
    flash('Položku sa nepodarilo duplikovať.', 'err'); redirect("admin/$base");
}
function post_copy(int $id, string $type): int {
    $p = row('SELECT * FROM posts WHERE id=? AND type=?', [$id, $type]);
    if (!$p || ($p['author_id'] != user()['id'] && !can('others'))) return 0;
    $title = mb_substr($p['title'], 0, 235) . ' (kópia)';
    $nid = insert('posts', ['type' => $type, 'title' => $title, 'slug' => unique_slug('posts', slugify($p['slug'] . '-kopia')), 'excerpt' => $p['excerpt'], 'body' => $p['body'], 'category_id' => $p['category_id'], 'status' => 'draft', 'cover' => $p['cover'], 'noindex' => (int)($p['noindex'] ?? 0), 'seo_title' => $p['seo_title'] ?? null, 'seo_desc' => $p['seo_desc'] ?? null, 'seo_focus' => $p['seo_focus'] ?? null, 'seo_canonical' => $p['seo_canonical'] ?? null, 'seo_image' => $p['seo_image'] ?? null, 'faq' => $p['faq'] ?? null, 'show_answer' => $p['show_answer'], 'published_at' => now(), 'author_id' => user()['id'], 'created_at' => now(), 'updated_at' => now()]);
    foreach (rows('SELECT tag FROM tags WHERE post_id=?', [$id]) as $t) insert('tags', ['post_id' => $nid, 'tag' => $t['tag']]);
    return $nid;
}
function post_bulk(string $type): void {
    require_perm('write');
    $base = $type === 'page' ? 'pages' : 'articles';
    $act = (string)($_POST['act'] ?? ''); $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [])));
    if (!$ids || !in_array($act, ['published', 'draft', 'duplicate', 'delete'], true) || ($act === 'published' && !can('publish'))) { flash('Vyberte položky a akciu.', 'err'); redirect("admin/$base"); }
    $n = 0;
    foreach ($ids as $id) {
        $p = row('SELECT * FROM posts WHERE id=? AND type=?', [$id, $type]);
        if (!$p || ($p['author_id'] != user()['id'] && !can('others'))) continue;
        if ($act === 'delete') { q('DELETE FROM tags WHERE post_id=?', [$id]); q('DELETE FROM post_versions WHERE post_id=?', [$id]); q('DELETE FROM posts WHERE id=?', [$id]); }
        elseif ($act === 'duplicate') { if (!post_copy($id, $type)) continue; }
        else update('posts', $id, ['status' => $act, 'updated_at' => now()] + ($act === 'published' && $p['status'] !== 'published' ? ['published_at' => now()] : []));
        $n++;
    }
    cache_purge(); flash('Hotovo: ' . $n . ' ' . ['delete' => 'zmazaných', 'duplicate' => 'duplikovaných', 'published' => 'publikovaných', 'draft' => 'prevedených na koncept'][$act] . '.'); redirect("admin/$base");
}

function save_post(string $type): void {
    require_perm('write');
    $id = (int)($_POST['id'] ?? 0); $ajax = !empty($_POST['ajax']);
    $old = $id ? row('SELECT * FROM posts WHERE id=? AND type=?', [$id, $type]) : null;
    if ($id && !$old) { http_response_code(404); exit; }
    if ($old && $old['author_id'] != user()['id'] && !can('others')) { http_response_code(403); exit('Cudzí obsah nemôžete upravovať.'); }
    $title = trim((string)($_POST['title'] ?? '')) ?: 'Bez názvu';
    $status = in_array($_POST['status'] ?? '', ['draft', 'review', 'published'], true) ? $_POST['status'] : 'draft';
    if ($status === 'published' && !can('publish')) $status = 'review';
    $pubAt = $status === 'published' ? (preg_match('~^\d{4}-\d\d-\d\dT\d\d:\d\d~', (string)($_POST['published_at'] ?? '')) ? str_replace('T', ' ', $_POST['published_at']) . ':00' : ($old['published_at'] ?? now())) : null;
    $slugIn = trim((string)($_POST['slug'] ?? ''));
    $slug = unique_slug('posts', slugify($slugIn !== '' ? $slugIn : $title), $id);
    $cover = (string)($_POST['cover'] ?? '');
    if ($cover !== '' && !val('SELECT COUNT(*) FROM media WHERE filename=?', [$cover])) $cover = '';
    $d = ['title' => mb_substr($title, 0, 250), 'slug' => $slug, 'excerpt' => trim((string)($_POST['excerpt'] ?? '')), 'body' => clean_html((string)($_POST['body'] ?? '')),
        'category_id' => $type === 'article' && (int)($_POST['category_id'] ?? 0) ? (int)$_POST['category_id'] : null, 'status' => $status, 'cover' => $cover ?: null, 'noindex' => empty($_POST['noindex']) ? 0 : 1, 'seo_title' => mb_substr(trim((string)($_POST['seo_title'] ?? '')), 0, 250) ?: null, 'seo_desc' => mb_substr(trim((string)($_POST['seo_desc'] ?? '')), 0, 400) ?: null, 'seo_focus' => mb_substr(trim((string)($_POST['seo_focus'] ?? '')), 0, 120) ?: null,
        'seo_canonical' => preg_match('~^https?://[^\s"<>]+$~i', trim((string)($_POST['seo_canonical'] ?? ''))) ? mb_substr(trim((string)$_POST['seo_canonical']), 0, 500) : null, 'seo_image' => ($si = (string)($_POST['seo_image'] ?? '')) !== '' && val('SELECT COUNT(*) FROM media WHERE filename=?', [$si]) ? $si : null, 'faq' => faq_from_post(), 'show_answer' => $type === 'article' && in_array($_POST['show_answer'] ?? '', ['0', '1'], true) ? (int)$_POST['show_answer'] : null, 'published_at' => $pubAt, 'updated_at' => now()];
    if (!empty($d['seo_canonical'])) { // adresa rovnaká ako predvolená (nová alebo pôvodná) = automatická, nech sa pri zmene adresy prepočíta
        $nd = $d + ['type' => $type, 'created_at' => $old['created_at'] ?? now()]; $nd['published_at'] = $d['published_at'] ?? ($old['published_at'] ?? null);
        $auto = [canon_default($nd)]; if ($old) $auto[] = canon_default($old);
        if (in_array(rtrim($d['seo_canonical'], '/'), array_map(fn($x) => rtrim($x, '/'), $auto), true)) $d['seo_canonical'] = null;
    }
    if ($old) { update('posts', $id, $d); if ($old['body'] !== $d['body']) { insert('post_versions', ['post_id' => $id, 'title' => $d['title'], 'body' => $old['body'], 'created_at' => now()]); q('DELETE FROM post_versions WHERE post_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM post_versions WHERE post_id=? ORDER BY id DESC LIMIT 20) t)', [$id, $id]); } }
    else $id = insert('posts', $d + ['type' => $type, 'author_id' => user()['id'], 'created_at' => now()]);
    q('DELETE FROM tags WHERE post_id=?', [$id]);
    foreach (array_slice(array_unique(array_filter(array_map('trim', explode(',', (string)($_POST['tags'] ?? ''))))), 0, 20) as $t) insert('tags', ['post_id' => $id, 'tag' => mb_substr($t, 0, 60)]);
    cache_purge();
    if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => true, 'id' => $id, 'at' => date('H:i:s')]); return; }
    flash('Uložené.'); redirect('admin/' . ($type === 'page' ? 'pages' : 'articles') . '/' . $id);
}

function edit_post(string $type, int $id): void {
    require_perm('write');
    $base = $type === 'page' ? 'pages' : 'articles';
    $p = $id ? row('SELECT * FROM posts WHERE id=? AND type=?', [$id, $type]) : ['id' => 0, 'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'category_id' => null, 'status' => 'draft', 'cover' => '', 'published_at' => null];
    if (!$p) { http_response_code(404); admin_layout('Nenájdené', $base, '<h1>Neexistuje</h1>'); return; }
    if ($id && $p['author_id'] != user()['id'] && !can('others')) { http_response_code(403); exit('Cudzí obsah nemôžete upravovať.'); }
    [$score, $checks] = seo_score($p);
    $tags = $id ? implode(', ', array_column(rows('SELECT tag FROM tags WHERE post_id=?', [$id]), 'tag')) : '';
    $opt = fn($v, $l, $cur) => '<option value="' . e((string)$v) . '"' . ((string)$v === (string)$cur ? ' selected' : '') . '>' . e($l) . '</option>';
    $o = '<form method="post" action="' . e(url("admin/$base/save")) . '" id="pf">' . csrf_field() . '<input type="hidden" name="id" id="pid" value="' . $id . '"><input type="hidden" name="body" id="body">'
        . '<div class="top"><div><div class="mono">' . ($type === 'page' ? 'Stránka' : 'Článok') . ' · ' . e($p['status']) . ' <span id="saved"></span></div></div><div class="row">';
    if ($id && $p['status'] === 'published') $o .= '<a class="btn" target="_blank" rel="noopener" href="' . e(post_url($p + ['type' => $type])) . '">Zobraziť</a>';
    $o .= '<button class="btn p">Uložiť</button></div></div><div class="edit"><div>'
        . '<div class="f"><label for="title">Nadpis</label><input id="title" type="text" name="title" value="' . e($p['title']) . '" style="font:200 34px Outfit,sans-serif;min-height:64px"></div>'
        . '<div class="f"><label for="seoc">Kanonická adresa</label><input id="seoc" type="text" inputmode="url" name="seo_canonical" value="' . e($p['seo_canonical'] ?: canon_default(['type' => $type, 'slug' => $p['slug'] ?: 'adresa-z-nadpisu'] + $p)) . '" data-tpl="' . e(canon_default(['type' => $type, 'slug' => '%postname%'] + $p)) . '" data-auto="' . (empty($p['seo_canonical']) ? '1' : '0') . '" style="min-height:44px"><div class="mut" style="font-size:12px;margin-top:4px">Predvyplnená je adresa tejto stránky, môžete ju prepísať. Kým ju nezmeníte, sleduje adresu (slug). <a href="#" id="seor">Vrátiť predvolenú</a></div></div>';
    if ($type === 'article') $o .= '<div class="f"><label for="excerpt">Odpoveď v skratke</label><textarea id="excerpt" name="excerpt" maxlength="400">' . e($p['excerpt']) . '</textarea></div>';
    $ti = fn($d) => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $tbtn = fn($c, $label, $inner, $v = '') => '<button type="button" data-c="' . $c . '"' . ($v !== '' ? ' data-v="' . $v . '"' : '') . ' title="' . $label . '" aria-label="' . $label . '">' . $inner . '</button>';
    $mediaJs = []; foreach (rows('SELECT filename, original, alt FROM media ORDER BY id DESC LIMIT 300') as $m) $mediaJs[] = ['u' => url('uploads/' . $m['filename']), 'a' => $m['alt'] ?: $m['original'], 'f' => $m['filename']];
    $o .= '<label>Text</label><div class="tb" role="toolbar" aria-label="Formátovanie">'
        . $tbtn('undo', 'Späť (Ctrl+Z)', $ti('<path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 010 12h-3"/>')) . $tbtn('redo', 'Znova (Ctrl+Y)', $ti('<path d="M15 14l5-5-5-5"/><path d="M20 9H10a6 6 0 000 12h3"/>'))
        . '<i class="sep"></i><select id="fmt" aria-label="Štýl odstavca"><option value="p">Odstavec</option><option value="h2">Nadpis 2</option><option value="h3">Nadpis 3</option><option value="h4">Nadpis 4</option><option value="blockquote">Citát</option><option value="pre">Kód</option></select>'
        . '<i class="sep"></i>' . $tbtn('bold', 'Tučné (Ctrl+B)', '<b>B</b>') . $tbtn('italic', 'Kurzíva (Ctrl+I)', '<i>I</i>') . $tbtn('underline', 'Podčiarknuté (Ctrl+U)', '<u>U</u>') . $tbtn('strikeThrough', 'Preškrtnuté', '<s>S</s>')
        . $tbtn('superscript', 'Horný index', 'x<sup>2</sup>') . $tbtn('subscript', 'Dolný index', 'x<sub>2</sub>')
        . '<i class="sep"></i>' . $tbtn('insertUnorderedList', 'Odrážky', $ti('<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>')) . $tbtn('insertOrderedList', 'Číslovaný zoznam', $ti('<path d="M10 6h11M10 12h11M10 18h11M4 5l1-1v4M3.5 13h2l-2 3h2M3.5 18.5h2v1.5h-2"/>'))
        . $tbtn('outdent', 'Zmenšiť odsadenie', $ti('<path d="M21 6H11M21 12h-6M21 18H11M7 8l-4 4 4 4"/>')) . $tbtn('indent', 'Zväčšiť odsadenie', $ti('<path d="M21 6H11M21 12h-6M21 18H11M3 8l4 4-4 4"/>'))
        . '<i class="sep"></i>' . $tbtn('align', 'Zarovnať vľavo', $ti('<path d="M4 6h16M4 10h10M4 14h16M4 18h10"/>'), 'left') . $tbtn('align', 'Na stred', $ti('<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>'), 'center') . $tbtn('align', 'Zarovnať vpravo', $ti('<path d="M4 6h16M10 10h10M4 14h16M10 18h10"/>'), 'right') . $tbtn('align', 'Do bloku', $ti('<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>'), 'justify')
        . '<i class="sep"></i>' . $tbtn('createLink', 'Vložiť odkaz (Ctrl+K)', $ti('<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>')) . $tbtn('unlink', 'Odstrániť odkaz', $ti('<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/><path d="M3 3l18 18"/>'))
        . $tbtn('image', 'Vložiť obrázok z médií', $ti('<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 9"/>')) . $tbtn('table', 'Vložiť tabuľku', $ti('<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M9 4v16M15 4v16"/>')) . $tbtn('anchor', 'Vložiť kotvu (cieľ odkazu #…)', $ti('<circle cx="12" cy="5" r="2"/><path d="M12 7v14M5 13a7 7 0 0014 0M8 11h8"/>')) . $tbtn('insertHorizontalRule', 'Oddeľovač', $ti('<path d="M4 12h16"/>'))
        . '<i class="sep"></i>' . $tbtn('removeFormat', 'Vyčistiť formátovanie', $ti('<path d="M5 5h14M12 5l-3 14M8 19h6M4 4l16 16"/>')) . $tbtn('source', 'Zdrojový kód HTML', '<span style="font:600 12px monospace">&lt;/&gt;</span>') . '</div>'
        . '<dialog id="mpick"><div class="mp-h"><b>Vybrať obrázok z médií</b><button type="button" class="btn s" id="mpx">Zavrieť</button></div><div class="mp-g" id="mpg"></div><p class="mut" id="mpe" hidden>V médiách zatiaľ nie sú obrázky. Nahrajte ich v sekcii Médiá.</p></dialog>'
        . '<script type="application/json" id="mdata">' . json_encode($mediaJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>'
        . '<textarea id="src" class="ed" hidden spellcheck="false" aria-label="Zdrojový kód HTML" style="font:14px/1.6 monospace;width:100%"></textarea>'
        . '<div class="ed" id="ed" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Text">' . $p['body'] . '</div><div class="savebar"><button class="btn p">Uložiť</button></div></div>'
        . '<aside style="display:flex;flex-direction:column;gap:16px">';
    $o .= '<div class="card"><div class="f"><label for="status">Stav</label><select id="status" name="status">' . $opt('draft', 'Koncept', $p['status']) . $opt('review', 'Na schválenie', $p['status']) . (can('publish') ? $opt('published', 'Publikované', $p['status']) : '') . '</select></div>'
        . '<div class="f"><label for="pa">Termín publikovania</label><input id="pa" type="datetime-local" name="published_at" value="' . e($p['published_at'] ? str_replace(' ', 'T', substr($p['published_at'], 0, 16)) : date('Y-m-d\TH:i')) . '"></div>'
        . '<div class="f"><label for="slug">Adresa (slug)</label><input id="slug" type="text" name="slug" value="' . e($p['slug']) . '" placeholder="vygeneruje sa z nadpisu"><div class="mut" style="font-size:12px;margin-top:4px">' . ($p['status'] === 'published' && $id ? 'Pozor: zmena adresy publikovanej položky pokazí existujúce odkazy.' : 'Adresa v URL, malé písmená bez diakritiky.') . '</div></div>'
        . '<label class="row" style="gap:10px;margin:0 0 4px"><input type="checkbox" name="noindex" value="1"' . (!empty($p['noindex']) ? ' checked' : '') . '><span>Neindexovať túto stránku<br><span class="mut" style="font-size:12px">Vyhľadávače ju nebudú zobrazovať vo výsledkoch.</span></span></label>';
    if ($type === 'article') {
        $o .= '<div class="f"><label for="cat">Kategória</label><select id="cat" name="category_id">' . $opt('', '—', $p['category_id']);
        foreach (rows('SELECT * FROM categories ORDER BY name') as $c) $o .= $opt($c['id'], $c['name'], $p['category_id']);
        $sa = $p['show_answer'] ?? null;
        $o .= '</select></div><div class="f"><label for="sa">Odpoveď v skratke na webe</label><select id="sa" name="show_answer">' . $opt('', 'Podľa nastavení webu (' . (setting('answer_default', '1') !== '0' ? 'zobraziť' : 'skryť') . ')', $sa === null ? '' : (string)$sa) . $opt('1', 'Zobraziť', $sa === null ? '' : (string)$sa) . $opt('0', 'Skryť', $sa === null ? '' : (string)$sa) . '</select></div><div class="f"><label for="tags">Štítky (čiarkou)</label><input id="tags" type="text" name="tags" value="' . e($tags) . '"></div>';
    }
    $o .= media_field('cover', 'Titulný obrázok', (string)($p['cover'] ?? ''), 'Nie je vybraný') . '</div>';
    $o .= seo_card($p, $type, $opt);
    if ($type === 'article') {
        $o .= '<div class="card"><div class="row" style="justify-content:space-between"><span class="mono">SEO a AEO skóre</span><span class="big" style="font-size:30px">' . $score . '</span></div><div class="bar"><i style="width:' . $score . '%"></i></div><p style="font-size:13px">';
        foreach ($checks as $c) $o .= ($c[0] ? '<span class="ok">✓</span> ' : '<span class="wr">!</span> ') . e($c[1]) . '<br>';
        $o .= '</p></div>';
    }
    $o .= '</aside></div></form>';
    if ($id) {
        $o .= '<form method="post" action="' . e(url("admin/$base/delete")) . '" onsubmit="return confirm(\'Naozaj zmazať „\'+document.getElementById(\'title\').value+\'“? Verzie sa zmažú tiež.\')" style="margin-top:24px">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><button class="btn d">Zmazať</button></form>';
    }
    $o .= <<<'JS'
<script>
(function(){var ed=document.getElementById('ed'),f=document.getElementById('pf'),b=document.getElementById('body'),src=document.getElementById('src'),fmt=document.getElementById('fmt'),dirty=false,srcOn=false;
try{document.execCommand('defaultParagraphSeparator',false,'p')}catch(e){}
function html(){return srcOn?src.value:ed.innerHTML}
function ins(h){ed.focus();document.execCommand('insertHTML',false,h);dirty=true}
function esc(t){return t.replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function align(v){ed.focus();var sel=getSelection();if(!sel.rangeCount)return;var r=sel.getRangeAt(0);var q='p,h2,h3,h4,li,blockquote,td,th';
 var bl=[].slice.call(ed.querySelectorAll(q)).filter(function(n){return r.intersectsNode(n)});
 if(!bl.length){document.execCommand('formatBlock',false,'p');r=getSelection().getRangeAt(0);bl=[].slice.call(ed.querySelectorAll(q)).filter(function(n){return r.intersectsNode(n)})}
 bl.forEach(function(n){n.style.textAlign=v==='left'?'':v});dirty=true}
function link(){ed.focus();var v=prompt('Adresa odkazu (https://…)');if(!v)return;if(!/^(https?:|mailto:|\/|#)/i.test(v))v='https://'+v;document.execCommand('createLink',false,v);dirty=true}
var dlg=document.getElementById('mpick'),mg=document.getElementById('mpg'),media=JSON.parse(document.getElementById('mdata').textContent),saved=null;
function openPicker(cb){mg.innerHTML='';document.getElementById('mpe').hidden=media.length>0;
 media.forEach(function(m){var bt=document.createElement('button');bt.type='button';bt.className='mp-i';bt.title=m.a;var im=document.createElement('img');im.src=m.u;im.alt=m.a;im.loading='lazy';bt.appendChild(im);
  bt.onclick=function(){dlg.close();cb(m)};mg.appendChild(bt)});dlg.showModal()}
function picker(){var s=getSelection();saved=s.rangeCount?s.getRangeAt(0).cloneRange():null;openPicker(function(m){ed.focus();if(saved){var s=getSelection();s.removeAllRanges();s.addRange(saved)}ins('<img src="'+esc(m.u)+'" alt="'+esc(m.a)+'">')})}
(function(){var c=document.getElementById('seoc'),sl=document.getElementById('slug'),ti=document.getElementById('title'),rs=document.getElementById('seor');if(!c)return;
function slugify(t){return (t||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'')}
function def(){var s=slugify(sl&&sl.value)||slugify(ti&&ti.value)||'adresa-z-nadpisu';return c.dataset.tpl.replace('%postname%',s)}
var last=c.dataset.auto==='1'?c.value:null;
function sync(){if(last!==null&&c.value===last){last=def();c.value=last}}
if(sl)sl.addEventListener('input',sync);if(ti)ti.addEventListener('input',sync);
c.addEventListener('input',function(){if(last!==null&&c.value!==last)last=null});
if(rs)rs.addEventListener('click',function(e){e.preventDefault();last=def();c.value=last;c.dispatchEvent(new Event('change',{bubbles:true}))});})();
document.querySelectorAll('.mpf').forEach(function(w){var inp=w.querySelector('input'),pk=w.querySelector('.mpf-pick'),cl=w.querySelector('.mpf-clr');
 function set(m){inp.value=m?m.f:'';pk.innerHTML=m?'':'<span class="mut"></span>';if(m){var im=document.createElement('img');im.src=m.u;im.alt='';pk.appendChild(im)}else pk.firstChild.textContent=w.dataset.empty;cl.hidden=!m;dirty=true}
 function open(){openPicker(set)}pk.addEventListener('click',open);w.querySelector('.mpf-sel').addEventListener('click',open);cl.addEventListener('click',function(){set(null)})});
document.getElementById('mpx').onclick=function(){dlg.close()};
function anchor(){var n=prompt('Názov kotvy (písmená, čísla, pomlčky; napr. cennik). V menu ju potom pridáte ako Kotvu.');if(!n)return;n=n.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9_-]+/g,'-').replace(/^-+|-+$/g,'');if(!/^[a-z]/.test(n)){alert('Názov kotvy musí začínať písmenom.');return}ins('<a id="'+n+'"></a>&#8203;')}
function table(){var h='<table><thead><tr><th>Stĺpec 1</th><th>Stĺpec 2</th><th>Stĺpec 3</th></tr></thead><tbody>';for(var i=0;i<2;i++)h+='<tr><td><br></td><td><br></td><td><br></td></tr>';ins(h+'</tbody></table><p><br></p>')}
function toggleSrc(){if(!srcOn){src.value=ed.innerHTML;ed.hidden=true;src.hidden=false;srcOn=true}else{ed.innerHTML=src.value;src.hidden=true;ed.hidden=false;srcOn=false}
 document.querySelector('.tb [data-c=source]').classList.toggle('on',srcOn);document.querySelectorAll('.tb button:not([data-c=source]),.tb select').forEach(function(x){x.disabled=srcOn})}
document.querySelectorAll('.tb button').forEach(function(x){x.addEventListener('mousedown',function(e){e.preventDefault()});x.addEventListener('click',function(){var c=x.dataset.c,v=x.dataset.v||null;
 if(c==='createLink')return link();if(c==='align')return align(v);if(c==='image')return picker();if(c==='table')return table();if(c==='anchor')return anchor();if(c==='source')return toggleSrc();
 ed.focus();document.execCommand(c,false,v);dirty=true;state()})});
fmt.addEventListener('change',function(){ed.focus();document.execCommand('formatBlock',false,'<'+fmt.value+'>');dirty=true});
function state(){if(srcOn)return;['bold','italic','underline','strikeThrough','superscript','subscript','insertUnorderedList','insertOrderedList'].forEach(function(c){var x=document.querySelector('.tb [data-c='+c+']');if(x){var on=false;try{on=document.queryCommandState(c)}catch(e){}x.classList.toggle('on',on)}});
 var v='';try{v=(document.queryCommandValue('formatBlock')||'').toLowerCase().replace(/[<>]/g,'')}catch(e){}fmt.value=['h2','h3','h4','blockquote','pre'].indexOf(v)>-1?v:'p'}
(function(){var g=function(i){return document.getElementById(i)},t=g('title'),sl=g('slug'),ex=g('excerpt'),st=g('seot'),sd=g('seod'),bs=g('serpbase');if(!bs)return;
function strip(h){var d=document.createElement('div');d.innerHTML=h;return d.textContent||''}
function slug(v){return v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')}
function up(){var tt=st.value||t.value||'Bez názvu',dd=sd.value||(ex?ex.value:'')||strip(ed.innerHTML).trim().slice(0,155),sg=slug(sl.value||t.value);
 g('serpu').textContent=bs.dataset.p+sg;g('serpt').textContent=tt+' – '+bs.dataset.site;g('serpd').textContent=dd;
 var a=g('cct'),b=g('ccd');a.textContent=tt.length+'/60';a.className='cc'+(tt.length>60?' bad':'');b.textContent=(sd.value||dd).length+'/160';b.className='cc'+((sd.value||dd).length>160?' bad':'')}
[t,sl,ex,st,sd].forEach(function(x){if(x)x.addEventListener('input',up)});ed.addEventListener('input',up);up();
g('faqadd').onclick=function(){g('faqs').appendChild(g('faqt').content.cloneNode(true));dirty=true};
g('faqs').addEventListener('click',function(e){if(e.target.classList.contains('faqx')){e.target.parentNode.remove();dirty=true}})})();
document.addEventListener('selectionchange',function(){if(document.activeElement===ed)state()});
ed.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();link()}});
ed.addEventListener('input',function(){dirty=true});f.addEventListener('input',function(){dirty=true});
f.addEventListener('submit',function(){b.value=html();dirty=false});
setInterval(function(){if(!dirty)return;b.value=html();var d=new FormData(f);d.append('ajax','1');
fetch(f.action,{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(j.ok){document.getElementById('pid').value=j.id;dirty=false;document.getElementById('saved').textContent='· uložené '+j.at+' automaticky';}}).catch(function(){});},15000);})();
</script>
JS;
    admin_layout($id ? 'Úprava' : 'Nový', $base, $o);
}

function admin_media(bool $post): void {
    require_perm('media');
    if ($post) {
        if (!empty($_POST['delete'])) {
            $m = row('SELECT * FROM media WHERE id=?', [(int)$_POST['delete']]);
            if ($m) { @unlink(ORBITA_ROOT . '/uploads/' . $m['filename']); q('DELETE FROM media WHERE id=?', [$m['id']]); flash('Médium zmazané.'); }
        } elseif (($_POST['act'] ?? '') === 'edit') {
            $m = row('SELECT * FROM media WHERE id=?', [(int)($_POST['id'] ?? 0)]);
            if ($m) {
                q('UPDATE media SET alt=? WHERE id=?', [mb_substr(trim((string)($_POST['alt'] ?? '')), 0, 250), $m['id']]); $msg = 'Uložené.';
                $max = (int)($_POST['max'] ?? 0); $max = in_array($max, [640, 800, 1200, 1600, 1920, 2560], true) ? $max : 0; $webp = !empty($_POST['webp']);
                if ($max || $webp) { [$ch, $t] = media_optimize($m, $max, $webp, true); $msg = $ch ? 'Uložené a upravené. ' . $t . '.' : 'Alt text uložený. ' . $t; }
                cache_purge(); flash($msg);
            }
        } elseif (($_POST['act'] ?? '') === 'bulk') {
            @set_time_limit(60); $t0 = microtime(true); $n = 0; $saved = 0; $skipped = 0; $left = 0;
            foreach (media_candidates() as $m) {
                if (microtime(true) - $t0 > 20 || $n >= 40) { $left++; continue; }
                $before = (int)@filesize(ORBITA_ROOT . '/uploads/' . $m['filename']); [$ch] = media_optimize($m, 0, true);
                if ($ch) { $n++; $saved += max(0, $before - (int)@filesize(ORBITA_ROOT . '/uploads/' . row('SELECT filename FROM media WHERE id=?', [$m['id']])['filename'])); } else $skipped++;
            }
            cache_purge(); flash("Prevedené na WebP: $n, ušetrené " . media_fmt_size($saved) . ($skipped ? ", bez zmeny (už optimálne): $skipped" : '') . ($left ? ". Zostáva ďalších $left, spustite znova." : '.'));
        } elseif (!empty($_FILES['files'])) {
            $ok = 0;
            foreach ((array)$_FILES['files']['tmp_name'] as $i => $tmp) {
                if (!is_uploaded_file($tmp) || $_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $stored = wp_store_image((string)file_get_contents($tmp), (string)$_FILES['files']['name'][$i]);
                if (!$stored) continue;
                insert('media', ['filename' => $stored, 'original' => mb_substr(basename((string)$_FILES['files']['name'][$i]), 0, 250), 'mime' => (string)(getimagesize(ORBITA_ROOT . '/uploads/' . $stored)['mime'] ?? 'image/webp'), 'size' => filesize(ORBITA_ROOT . '/uploads/' . $stored), 'alt' => trim((string)($_POST['alt'] ?? '')), 'created_at' => now()]); $ok++;
            }
            flash($ok ? "Nahraných: $ok." : 'Nič sa nenahralo. Povolené sú obrázky JPG, PNG, GIF, WebP a AVIF (JPG a PNG sa automaticky prevedú na WebP).', $ok ? 'ok' : 'err');
        }
        redirect('admin/media');
    }
    $host = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $cand = count(media_candidates());
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Médiá</h1></div>' . ($cand ? '<form method="post" onsubmit="return confirm(\'Previesť ' . $cand . ' obrázkov JPG/PNG na WebP? Odkazy v článkoch sa upravia automaticky. Obrázky, ktoré by vo WebP neboli menšie, sa ponechajú.\')">' . csrf_field() . '<input type="hidden" name="act" value="bulk"><button class="btn">Optimalizovať JPG/PNG na WebP (' . $cand . ')</button></form>' : '') . '</div>'
        . '<form class="card row" method="post" enctype="multipart/form-data" style="margin-bottom:16px">' . csrf_field() . '<div style="flex:1;min-width:220px"><label for="fl">Nahrať obrázky</label><input id="fl" type="file" name="files[]" multiple accept="image/*" required></div><div style="flex:1;min-width:220px"><label for="alt">Alt text (voliteľný)</label><input id="alt" type="text" name="alt"></div><button class="btn p">Nahrať</button></form><div class="thumbs">';
    $ico = fn($d) => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    foreach (rows('SELECT * FROM media ORDER BY id DESC LIMIT 300') as $m) {
        $f = ORBITA_ROOT . '/uploads/' . $m['filename']; $inf = is_file($f) ? @getimagesize($f) : null; $sz = is_file($f) ? (int)filesize($f) : (int)$m['size']; $ext = media_ext($m['filename']);
        $abs = $host . url('uploads/' . $m['filename']); $can = in_array($ext, ['jpg', 'jpeg', 'png'], true);
        $o .= '<div class="card mcard" style="padding:10px"><img src="' . e(url('uploads/' . $m['filename'])) . '" alt="' . e($m['alt']) . '" loading="lazy"><div class="mn" title="' . e($m['original']) . '">' . e($m['original']) . '</div>'
            . '<div class="mut mm">' . ($inf ? (int)$inf[0] . ' × ' . (int)$inf[1] . ' px · ' : '') . e(media_fmt_size($sz)) . ' · ' . e(strtoupper($ext)) . '</div>'
            . '<div class="mut mm' . ($m['alt'] === '' ? ' wr' : '') . '">' . ($m['alt'] === '' ? 'Chýba alt text' : 'Alt: ' . e(mb_strimwidth($m['alt'], 0, 40, '…'))) . '</div>'
            . '<div class="macts"><button type="button" class="btn s mcopy" data-url="' . e($abs) . '" title="Skopírovať adresu obrázka">' . $ico('<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>') . '<span>Kopírovať</span></button>'
            . '<button type="button" class="btn s medit" data-id="' . (int)$m['id'] . '" data-alt="' . e($m['alt']) . '" data-name="' . e($m['original']) . '" data-src="' . e(url('uploads/' . $m['filename'])) . '" data-dim="' . ($inf ? (int)$inf[0] . ' × ' . (int)$inf[1] . ' px' : '') . '" data-size="' . e(media_fmt_size($sz)) . '" data-can="' . ($can ? 1 : 0) . '" data-raster="' . (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? 1 : 0) . '">' . $ico('<path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>') . '<span>Upraviť</span></button>'
            . '<form method="post" onsubmit="return confirm(\'Zmazať médium?\')" style="display:inline">' . csrf_field() . '<button class="btn s d" name="delete" value="' . $m['id'] . '">Zmazať</button></form></div></div>';
    }
    $o .= '</div><dialog id="medlg"><form method="post"><div class="mp-h"><b id="mdn">Upraviť médium</b><button type="button" class="btn s" id="mdx">Zavrieť</button></div>' . csrf_field() . '<input type="hidden" name="act" value="edit"><input type="hidden" name="id" id="mdid">'
        . '<img id="mdi" alt="" style="max-width:100%;max-height:200px;border-radius:10px;display:block;margin-bottom:6px"><p class="mut" id="mdinfo" style="font-size:13px;margin:0 0 12px"></p>'
        . '<div class="f"><label for="mda">Alt text (popis obrázka pre čítačky a vyhľadávače)</label><input id="mda" type="text" name="alt" maxlength="250"></div>'
        . '<div class="f" id="mdr"><label for="mdm">Zmenšiť rozlíšenie (dlhšia strana)</label><select id="mdm" name="max"><option value="0">Nemeniť</option><option value="640">640 px (miniatúry)</option><option value="800">800 px</option><option value="1200">1200 px (odporúčané pre články)</option><option value="1600">1600 px</option><option value="1920">1920 px (Full HD)</option><option value="2560">2560 px</option></select></div>'
        . '<label class="row" id="mdw" style="gap:10px;margin:0 0 14px"><input type="checkbox" name="webp" value="1"><span>Previesť na WebP (menší súbor, odkazy v článkoch sa upravia samy)</span></label>'
        . '<button class="btn p">Uložiť</button></form></dialog>'
        . <<<'JS'
<script>
(function(){var dl=document.getElementById('medlg');
document.querySelectorAll('.mcopy').forEach(function(b){b.addEventListener('click',function(){var u=b.dataset.url,l=b.querySelector('span'),o=l.textContent;function ok(){l.textContent='Skopírované ✓';setTimeout(function(){l.textContent=o},1500)}
 if(navigator.clipboard&&window.isSecureContext)navigator.clipboard.writeText(u).then(ok,fb);else fb();function fb(){var t=document.createElement('textarea');t.value=u;document.body.appendChild(t);t.select();try{document.execCommand('copy');ok()}catch(e){prompt('Skopírujte adresu:',u)}t.remove()}})});
document.querySelectorAll('.medit').forEach(function(b){b.addEventListener('click',function(){var d=b.dataset;document.getElementById('mdid').value=d.id;document.getElementById('mda').value=d.alt;document.getElementById('mdn').textContent=d.name;document.getElementById('mdi').src=d.src;document.getElementById('mdinfo').textContent=d.dim+' · '+d.size;
 document.getElementById('mdr').hidden=d.raster!=='1';var w=document.getElementById('mdw');w.hidden=d.can!=='1';w.querySelector('input').checked=d.can==='1';document.getElementById('mdm').value='0';dl.showModal()})});
document.getElementById('mdx').onclick=function(){dl.close()};})();
</script>
JS;
    admin_layout('Médiá', 'media', $o);
}

function admin_categories(bool $post): void {
    if ($post) {
        if (!empty($_POST['delete'])) { q('UPDATE posts SET category_id=NULL WHERE category_id=?', [(int)$_POST['delete']]); q('DELETE FROM categories WHERE id=?', [(int)$_POST['delete']]); flash('Kategória zmazaná.'); }
        elseif (trim((string)($_POST['name'] ?? '')) !== '') { $n = trim($_POST['name']); insert('categories', ['name' => mb_substr($n, 0, 100), 'slug' => unique_slug('categories', slugify($n))]); flash('Kategória pridaná.'); }
        cache_purge(); redirect('admin/categories');
    }
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Kategórie</h1></div></div><form class="card row" method="post" style="margin-bottom:16px">' . csrf_field() . '<div style="flex:1"><label for="n">Nová kategória</label><input id="n" type="text" name="name" required></div><button class="btn p">Pridať</button></form><div class="card"><table><tr><th>Názov</th><th>Adresa</th><th>Články</th><th></th></tr>';
    foreach (rows('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id) AS n FROM categories c ORDER BY name') as $c)
        $o .= '<tr><td>' . e($c['name']) . '</td><td class="mut">/kategoria/' . e($c['slug']) . '</td><td>' . $c['n'] . '</td><td style="text-align:right"><form method="post" onsubmit="return confirm(\'Zmazať kategóriu? Články ostanú bez kategórie.\')">' . csrf_field() . '<button class="btn s d" name="delete" value="' . $c['id'] . '">Zmazať</button></form></td></tr>';
    admin_layout('Kategórie', 'categories', $o . '</table></div>');
}

function admin_pkg_upload(string $kind): void {
    $f = $_FILES['pkg'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) { flash('Súbor sa nenahral' . ($f && $f['error'] === UPLOAD_ERR_INI_SIZE ? ': prekračuje limit upload_max_filesize (' . ini_get('upload_max_filesize') . ').' : '.'), 'err'); return; }
    try {
        $r = pkg_install($f['tmp_name'], $kind);
        flash(($kind === 'theme' ? 'Téma' : 'Plugin') . ' „' . $r['name'] . '“ ' . $r['version'] . ' nainštalovaný (' . $r['files'] . ' súborov).' . ($kind === 'plugin' ? ' Zapnite ho tlačidlom Zapnúť.' : ' Aktivujte ju tlačidlom Aktivovať.'));
        cache_purge();
    } catch (Throwable $e) { flash('Inštalácia zlyhala: ' . $e->getMessage(), 'err'); }
}
function pkg_upload_form(string $kind): string {
    $zip = class_exists('ZipArchive');
    return '<form class="card" method="post" enctype="multipart/form-data" style="margin-bottom:20px">' . csrf_field() . '<h3 style="margin-bottom:12px">' . ($kind === 'theme' ? 'Nainštalovať tému' : 'Nainštalovať plugin') . '</h3>'
        . ($zip ? '<div class="row"><div style="flex:1;min-width:240px"><label for="pk">Balík (.zip)</label><input id="pk" type="file" name="pkg" accept=".zip" required></div><button class="btn p" name="do" value="upload">Nahrať a nainštalovať</button></div>'
            : '<p class="bad">Na serveri chýba PHP rozšírenie zip, inštalácia z archívu nie je možná. Súbory môžete nahrať ručne cez FTP do priečinka <code>' . ($kind === 'theme' ? 'themes' : 'plugins') . '/</code>.</p>')
        . '<p class="wr" style="font-size:13px;margin:12px 0 0">Inštalujte len balíky od autorov, ktorým dôverujete: ' . ($kind === 'theme' ? 'téma môže obsahovať PHP kód (layout.php)' : 'plugin je PHP kód') . ' a beží s plnými právami aplikácie. Archív musí obsahovať <code>' . ($kind === 'theme' ? 'theme.json' : 'plugin.json') . '</code> a ' . ($kind === 'theme' ? '<code>style.css</code> alebo <code>layout.php</code>' : '<code>plugin.php</code>') . '. Limit nahrávania: ' . e(ini_get('upload_max_filesize')) . '.</p></form>';
}

function admin_plugins(bool $post): void {
    if ($post) {
        $do = $_POST['do'] ?? ''; $s = (string)($_POST['slug'] ?? '');
        if ($do === 'upload') admin_pkg_upload('plugin');
        elseif ($do === 'delete') { try { pkg_delete('plugin', $s); q('DELETE FROM plugins WHERE slug=?', [$s]); cache_purge(); flash('Plugin odstránený.'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); } }
        elseif (isset(plugins_available()[$s])) { q('DELETE FROM plugins WHERE slug=?', [$s]); insert('plugins', ['slug' => $s, 'enabled' => empty($_POST['on']) ? 0 : 1]); cache_purge(); flash('Plugin ' . (empty($_POST['on']) ? 'vypnutý' : 'zapnutý') . '.'); }
        redirect('admin/plugins');
    }
    $en = array_column(rows('SELECT slug, enabled FROM plugins'), 'enabled', 'slug');
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Pluginy</h1></div></div>' . pkg_upload_form('plugin') . '<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">';
    foreach (plugins_available() as $s => $m) {
        $on = !empty($en[$s]); $core = in_array($s, PKG_CORE['plugin'], true);
        $o .= '<div class="card"><div class="row" style="justify-content:space-between"><h3>' . e($m['name']) . '</h3><span class="mono">' . e($m['version']) . '</span></div><p class="mut" style="font-size:14px">' . e($m['description']) . '</p><p>' . implode(' ', array_map(fn($t) => '<span class="tag">' . e($t) . '</span>', (array)$m['permissions'])) . '</p><form method="post" class="row" style="gap:8px">' . csrf_field() . '<input type="hidden" name="slug" value="' . e($s) . '"><button class="btn s ' . ($on ? '' : 'p') . '" name="on" value="' . ($on ? '' : '1') . '">' . ($on ? 'Vypnúť' : 'Zapnúť') . '</button> <span class="' . ($on ? 'ok' : 'mut') . '">' . ($on ? '● zapnuté' : 'vypnuté') . '</span>'
            . ($on && !empty($m['admin']) ? '<a class="btn s" href="' . e(url('admin/' . $m['admin'])) . '">Nastavenia</a>' : '')
            . ($core ? '<span class="mut" style="margin-left:auto;font-size:12px">súčasť systému</span>' : '<button class="btn s d" name="do" value="delete" style="margin-left:auto" onclick="return confirm(\'Odstrániť plugin „' . e($m['name']) . '“ aj so súbormi?\')">Odstrániť</button>') . '</form></div>';
    }
    admin_layout('Pluginy', 'plugins', $o . '</div>');
}

function admin_themes(bool $post): void {
    if ($post) {
        $do = $_POST['do'] ?? ''; $s = (string)($_POST['slug'] ?? '');
        if ($do === 'upload') admin_pkg_upload('theme');
        elseif ($do === 'activate' && isset(themes_available()[$s])) { set_setting('theme', $s); cache_purge(); flash('Téma „' . themes_available()[$s]['name'] . '“ je aktívna.'); }
        elseif ($do === 'delete') { try { if ($s === active_theme()) throw new RuntimeException('Aktívnu tému nemožno odstrániť. Najprv aktivujte inú.'); pkg_delete('theme', $s); flash('Téma odstránená.'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); } }
        redirect('admin/themes');
    }
    $act = active_theme();
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Témy</h1><p class="mut">Téma mení vzhľad verejného webu. Administrácia ostáva rovnaká.</p></div><a class="btn" target="_blank" rel="noopener" href="' . e(url('')) . '">Zobraziť web ↗</a></div>' . pkg_upload_form('theme') . '<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">';
    foreach (themes_available() as $s => $m) {
        $on = $s === $act; $core = in_array($s, PKG_CORE['theme'], true);
        $o .= '<div class="card" style="' . ($on ? 'border-color:var(--acc)' : '') . '"><div class="row" style="justify-content:space-between"><h3>' . e($m['name']) . '</h3><span class="mono">' . e($m['version']) . '</span></div><p class="mut" style="font-size:14px">' . e($m['description']) . '</p><p class="mut" style="font-size:12px">' . ($m['author'] ? 'Autor: ' . e($m['author']) : '') . '</p>'
            . '<form method="post" class="row" style="gap:8px">' . csrf_field() . '<input type="hidden" name="slug" value="' . e($s) . '">' . ($on ? '<span class="ok">● aktívna</span>' : '<button class="btn s p" name="do" value="activate">Aktivovať</button>')
            . (($core || $on) ? '' : '<button class="btn s d" name="do" value="delete" style="margin-left:auto" onclick="return confirm(\'Odstrániť tému „' . e($m['name']) . '“?\')">Odstrániť</button>') . '</form></div>';
    }
    admin_layout('Témy', 'themes', $o . '</div>');
}

function admin_import(bool $post): void {
    $res = ''; $tmpDir = ORBITA_STORAGE . '/tmp'; $scan = null; $token = '';
    if ($post) {
        $step = (string)($_POST['step'] ?? 'scan');
        if ($step === 'run') {
            $token = (string)($_POST['token'] ?? ''); $f = preg_match('/^[a-f0-9]{16}$/', $token) ? (glob($tmpDir . '/import-' . $token . '.{xml,zip}', GLOB_BRACE)[0] ?? '') : '';
            if ($f === '') flash('Súbor importu vypršal. Nahrajte export znova.', 'err');
            else {
                $types = ['articles' => !empty($_POST['articles']), 'pages' => !empty($_POST['pages'])]; $media = !empty($_POST['media']);
                if (!$types['articles'] && !$types['pages'] && !$media) flash('Vyberte, čo chcete importovať.', 'err');
                else {
                    $s = str_ends_with($f, '.zip') ? pkg_import($f, (int)user()['id'], $media, $types) : wp_import($f, (int)user()['id'], $media, $types); @unlink($f); $token = '';
                    $res = '<div class="card" style="margin-bottom:16px;border-color:var(--acc)"><h3>Import dokončený</h3><p>Články: <b>' . $s['articles'] . '</b> · Stránky: <b>' . $s['pages'] . '</b> · Médiá: <b>' . $s['media'] . '</b>' . ($s['media_failed'] ? ' (nepodarilo sa: ' . $s['media_failed'] . ')' : '') . ' · Nové kategórie: <b>' . $s['categories'] . '</b> · Preskočené (už existujú): <b>' . $s['skipped'] . '</b></p>'
                        . ($s['errors'] ? '<p class="bad">' . implode('<br>', array_map('e', array_slice($s['errors'], 0, 8))) . '</p>' : '') . '</div>';
                }
            }
            if ($token !== '' && ($ff = glob($tmpDir . '/import-' . $token . '.{xml,zip}', GLOB_BRACE)[0] ?? '') !== '') $scan = str_ends_with($ff, '.zip') ? pkg_scan($ff) : wp_scan($ff);
        } else {
            $f = $_FILES['wxr'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) flash('Súbor sa nenahral (' . ($f['error'] ?? '?') . '). Skontrolujte limit upload_max_filesize v PHP (teraz ' . ini_get('upload_max_filesize') . ').', 'err');
            else {
                if (!is_dir($tmpDir)) @mkdir($tmpDir, 0750, true);
                foreach (glob($tmpDir . '/import-*.{xml,zip}', GLOB_BRACE) ?: [] as $old) if (filemtime($old) < time() - 7200) @unlink($old);
                $token = bin2hex(random_bytes(8)); $isZip = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) === 'zip'; $dest = $tmpDir . '/import-' . $token . ($isZip ? '.zip' : '.xml');
                if (!@move_uploaded_file($f['tmp_name'], $dest)) { flash('Súbor sa nepodarilo uložiť do storage/tmp (práva).', 'err'); $token = ''; }
                elseif (!($scan = $isZip ? pkg_scan($dest) : wp_scan($dest))) { @unlink($dest); $token = ''; flash($isZip ? 'ZIP nie je platný export Orbity (chýba article.json).' : 'Súbor nie je platný export WordPressu (WXR/XML).', 'err'); }
            }
        }
    }
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Import</h1></div></div>' . $res;
    if ($scan && $token !== '') {
        $chk = fn($k, $n, $label, $hint) => '<label class="row" style="gap:10px;align-items:flex-start;margin:0 0 12px"><input type="checkbox" name="' . $k . '" value="1"' . ($n > 0 ? ' checked' : ' disabled') . ' style="margin-top:4px"><span><b>' . $label . ' (' . $n . ')</b><br><span class="mut" style="font-size:13px">' . $hint . '</span></span></label>';
        $o .= '<form class="card" method="post">' . csrf_field() . '<input type="hidden" name="step" value="run"><input type="hidden" name="token" value="' . e($token) . '"><h3 style="margin-bottom:4px">Čo importovať?</h3><p class="mut" style="margin-top:0">Export webu „' . e($scan['title']) . '“'. ($scan['drafts'] ? ', z toho ' . $scan['drafts'] . ' konceptov a čakajúcich' : '') . '.</p>'
            . $chk('articles', $scan['articles'], 'Články', 'Vrátane kategórií, štítkov a titulného obrázka.')
            . $chk('pages', $scan['pages'], 'Stránky', 'Statické stránky ako O nás alebo Kontakt.')
            . $chk('media', $scan['media'], 'Médiá', 'Pri WordPresse sa obrázky stiahnu z pôvodného webu, pri balíku Orbita sa vezmú priamo zo ZIPu. Prevedú sa na WebP a odkazy v obsahu sa prepíšu. Médiá, ktoré už máte v knižnici, sa preskočia.')
            . '<p class="mut" style="font-size:13px">Už importovaný obsah sa preskočí. Veľký export môže trvať niekoľko minút, stránku nezatvárajte.</p><button class="btn p">Importovať vybrané →</button> <a class="btn s" href="' . e(url('admin/import')) . '">Zrušiť</a></form>';
    } else {
        $o .= '<div class="card"><ol class="mut" style="line-height:1.9;margin-top:0"><li><b>Z WordPressu:</b> Nástroje → Exportovať → Všetok obsah, stiahnite <code>.xml</code>. <b>Z inej Orbity:</b> plugin Exporter (Export článkov) vytvorí <code>.zip</code> aj s obrázkami.</li><li>Nahrajte ho sem. Uvidíte, koľko článkov, stránok a médií obsahuje, a vyberiete, čo sa importuje.</li><li>Importované články sa uložia ako koncepty, ak boli koncepty aj vo WordPresse.</li></ol>'
            . '<form method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="step" value="scan"><div class="f"><label for="x">Súbor exportu (WordPress .xml alebo Orbita .zip)</label><input id="x" type="file" name="wxr" accept=".xml,.zip,text/xml,application/zip" required></div><p class="mut" style="font-size:13px">Limit nahrávania v PHP teraz: ' . e(ini_get('upload_max_filesize')) . '.</p><button class="btn p">Nahrať a skontrolovať →</button></form></div>';
    }
    admin_layout('Import', 'import', $o);
}

function admin_users(bool $post): void {
    if ($post) {
        $id = (int)($_POST['id'] ?? 0);
        if (($_POST['do'] ?? '') === 'add') {
            $em = mb_strtolower(trim((string)$_POST['email'])); $pw = (string)$_POST['password'];
            if (!filter_var($em, FILTER_VALIDATE_EMAIL) || mb_strlen($pw) < 10 || !isset(ROLES[$_POST['role'] ?? ''])) flash('Neplatný e-mail, rola alebo heslo (aspoň 10 znakov).', 'err');
            elseif (val('SELECT COUNT(*) FROM users WHERE email=?', [$em])) flash('Tento e-mail už existuje.', 'err');
            else { insert('users', ['name' => mb_substr(trim((string)$_POST['name']), 0, 100) ?: $em, 'email' => $em, 'password' => hash_pw($pw), 'role' => $_POST['role'], 'created_at' => now()]); flash('Používateľ pridaný.'); }
        } elseif (($_POST['do'] ?? '') === 'role' && isset(ROLES[$_POST['role'] ?? '']) && $id !== (int)user()['id']) { update('users', $id, ['role' => $_POST['role']]); flash('Rola zmenená.'); }
        elseif (($_POST['do'] ?? '') === 'delete' && $id !== (int)user()['id']) { q('UPDATE posts SET author_id=? WHERE author_id=?', [user()['id'], $id]); q('DELETE FROM users WHERE id=?', [$id]); flash('Používateľ zmazaný, jeho obsah prevzali vy.'); }
        else flash('Seba samého nemožno meniť ani mazať.', 'err');
        redirect('admin/users');
    }
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Používatelia</h1></div></div><div class="card" style="margin-bottom:16px"><table><tr><th>Meno</th><th>E-mail</th><th>Rola</th><th>2FA</th><th>Posledné prihlásenie</th><th></th></tr>';
    foreach (rows('SELECT * FROM users ORDER BY id') as $u) {
        $self = $u['id'] == user()['id'];
        $sel = '<form method="post" class="row" style="gap:6px">' . csrf_field() . '<input type="hidden" name="id" value="' . $u['id'] . '"><input type="hidden" name="do" value="role"><select name="role" ' . ($self ? 'disabled' : 'onchange="this.form.submit()"') . ' style="min-height:34px;padding:2px 10px">';
        foreach (ROLES as $k => $l) $sel .= '<option value="' . $k . '"' . ($k === $u['role'] ? ' selected' : '') . '>' . $l . '</option>';
        $o .= '<tr><td>' . e($u['name']) . '</td><td class="mut">' . e($u['email']) . '</td><td>' . $sel . '</select></form></td><td class="' . ($u['totp_secret'] ? 'ok' : 'wr') . '">' . ($u['totp_secret'] ? '● zapnuté' : '○ bez 2FA') . '</td><td class="mut">' . e($u['last_login'] ?? '—') . '</td><td style="text-align:right">' . ($self ? '' : '<form method="post" onsubmit="return confirm(\'Zmazať používateľa?\')">' . csrf_field() . '<input type="hidden" name="id" value="' . $u['id'] . '"><button class="btn s d" name="do" value="delete">Zmazať</button></form>') . '</td></tr>';
    }
    $o .= '</table></div><form class="card" method="post"><h3 style="margin-bottom:14px">Pridať používateľa</h3>' . csrf_field() . '<input type="hidden" name="do" value="add"><div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))"><div><label for="un">Meno</label><input id="un" type="text" name="name"></div><div><label for="ue">E-mail</label><input id="ue" type="email" name="email" required></div><div><label for="up">Heslo (min. 10 znakov)</label><input id="up" type="password" name="password" minlength="10" required autocomplete="new-password"></div><div><label for="ur">Rola</label><select id="ur" name="role">';
    foreach (ROLES as $k => $l) $o .= '<option value="' . $k . '"' . ($k === 'author' ? ' selected' : '') . '>' . $l . '</option>';
    $o .= '</select></div></div><br><button class="btn p">Pridať</button></form><div class="card" style="margin-top:16px"><h3 style="margin-bottom:10px">Oprávnenia rolí</h3><table><tr><th></th>';
    foreach (ROLES as $l) $o .= '<th>' . $l . '</th>';
    $o .= '</tr>';
    foreach (['write' => 'Písať vlastné články', 'publish' => 'Publikovať články', 'others' => 'Upravovať cudzie články', 'media' => 'Médiá a kategórie', 'system' => 'Pluginy, import, používatelia a nastavenia'] as $p => $l) {
        $o .= '<tr><td>' . $l . '</td>'; foreach (array_keys(ROLES) as $r) $o .= in_array($r, PERMS[$p], true) ? '<td class="ok">✓</td>' : '<td class="mut">–</td>'; $o .= '</tr>';
    }
    admin_layout('Používatelia', 'users', $o . '</table></div>');
}

function admin_settings(bool $post): void {
    if ($post && !empty($_POST['prettyurls'])) {
        $cf = config(); $cf['index_urls'] = false; $cf['urls_manual'] = true;
        try { write_php_config(ORBITA_STORAGE . '/config.php', $cf); cache_purge(); flash('Pekné adresy sú zapnuté. Odkazy už nemajú index.php. Vymažte aj cache v prehliadači alebo na hostingu.'); }
        catch (Throwable $e) { flash('Nepodarilo sa zapísať konfiguráciu: ' . $e->getMessage(), 'err'); }
        redirect('admin');
    }
    if ($post) {
        set_setting('site_name', mb_substr(trim((string)$_POST['site_name']), 0, 80) ?: 'Orbita');
        set_setting('tagline', mb_substr(trim((string)$_POST['tagline']), 0, 160));
        set_setting('cache', empty($_POST['cache']) ? '0' : '1');
        set_setting('stats', empty($_POST['stats']) ? '0' : '1');
        $cw = !empty($_POST['counter']); $co = counter_enabled();
        if ($cw && !$co) { set_setting('counter', '1'); $okc = counter_register(); flash($okc ? 'Inštalácia započítaná do globálneho počítadla.' : 'Počítadlo je teraz nedostupné, skúsi sa znova pri ďalšom otvorení Nastavení.', $okc ? 'ok' : 'err'); }
        elseif (!$cw && $co) { set_setting('counter', '0'); counter_forget(); }
        { $fpv = (string)($_POST['front_page'] ?? ''); set_setting('front_page', $fpv !== '' && val("SELECT COUNT(*) FROM posts WHERE type='page' AND slug=?", [$fpv]) ? $fpv : ''); }
        set_setting('hide_meta_pages', empty($_POST['hide_meta_pages']) ? '0' : '1'); set_setting('hide_meta_articles', empty($_POST['hide_meta_articles']) ? '0' : '1');
        set_setting('answer_default', ($_POST['answer_default'] ?? '1') === '0' ? '0' : '1');
        set_setting('noindex', ($_POST['indexing'] ?? 'index') === 'noindex' ? '1' : '0');
        if (!empty($_POST['mkhtaccess'])) { $hf = dirname(__DIR__) . '/.htaccess'; $r = @file_put_contents($hf, "# Apache: všetky požiadavky ide cez index.php, citlivé priečinky sú zamknuté.\nOptions -Indexes\nDirectoryIndex index.php\nRewriteEngine On\nRewriteRule ^(src|storage)/ - [F,L]\nRewriteRule ^(plugins|themes)/.+\\.php$ - [F,L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule ^ index.php [L]\n"); flash($r ? 'Súbor .htaccess bol vytvorený. Skontrolujte, či teraz fungujú pekné adresy.' : 'Súbor .htaccess sa nepodarilo vytvoriť (nemám právo zápisu). Nahrajte ho ručne z balíka.', $r ? 'ok' : 'err'); redirect('admin/settings'); }
        foreach (['article', 'page'] as $pt) {
            $raw = (string)($_POST['pl_' . $pt . '_custom'] ?? '') !== '' ? (string)$_POST['pl_' . $pt . '_custom'] : (string)($_POST['pl_' . $pt] ?? '');
            $cl = permalink_clean($raw, $pt);
            if ($raw !== '' && $raw !== 'custom' && $cl === '') flash('Štruktúra adries pre ' . ($pt === 'page' ? 'stránky' : 'články') . ' je neplatná. Musí obsahovať %postname% a len povolené značky.', 'err');
            elseif ($cl !== '') set_setting($pt === 'page' ? 'permalink_page' : 'permalink_article', $cl);
        }
        $iu = ($_POST['urlmode'] ?? '') === 'index'; $cf = config();
        if ($iu !== !empty($cf['index_urls'])) { $cf['index_urls'] = $iu; $cf['urls_manual'] = true; if (function_exists('write_php_config')) write_php_config(ORBITA_STORAGE . '/config.php', $cf); else file_put_contents(ORBITA_STORAGE . '/config.php', "<?php\nreturn " . var_export($cf, true) . ";\n"); if (function_exists('opcache_invalidate')) @opcache_invalidate(ORBITA_STORAGE . '/config.php', true); }
        if (!empty($_POST['purge'])) cache_purge();
        cache_purge(); flash('Nastavenia uložené.'); redirect('admin/settings');
    }
    if (counter_enabled() && setting('counter_sent') !== '1') counter_register();
    $tot = counter_total();
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Nastavenia</h1></div></div><div class="card" style="max-width:640px;margin-bottom:16px;display:flex;gap:20px;align-items:center;justify-content:space-between;flex-wrap:wrap"><div><div class="mono">Orbita CMS vo svete</div><div class="big">' . ($tot !== null ? number_format($tot, 0, ',', ' ') : '—') . '</div><div class="mut" style="font-size:13px">' . ($tot !== null ? 'inštalácií celkovo' : 'počet sa nepodarilo načítať') . '</div></div><div class="mut" style="font-size:13px;max-width:300px">Počítajú sa inštalácie, ktoré sa do počítadla zapojili. Táto inštalácia: <b class="' . (counter_enabled() ? 'ok' : 'wr') . '">' . (counter_enabled() ? 'započítaná' : 'nezapojená') . '</b>.</div></div><form method="post" class="card" style="max-width:640px">' . csrf_field()
        . '<div class="f"><label for="sn">Názov webu</label><input id="sn" type="text" name="site_name" value="' . e(setting('site_name', 'Orbita')) . '"></div><div class="f"><label for="tg">Podtitul</label><input id="tg" type="text" name="tagline" value="' . e(setting('tagline')) . '"></div>'
        . '<div class="f"><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="cache" value="1"' . (setting('cache') === '1' ? ' checked' : '') . '> Statická cache stránok (hotové HTML pre návštevníkov bez dotazu na databázu)</label></div>'
        . '<div class="f"><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="stats" value="1"' . (setting('stats', '1') !== '0' ? ' checked' : '') . '> Meranie návštevnosti v prehľade (anonymne, bez cookies, bez ukladania IP adries)</label></div>'
        . '<div class="f"><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="counter" value="1"' . (counter_enabled() ? ' checked' : '') . '> Započítať túto inštaláciu do globálneho počítadla Orbita CMS (len náhodné ID a verzia, bez adresy webu)</label></div>'
        . '<div class="f"><label>Odpoveď v skratke (predvolene pre všetky články)</label>'
        . '<label class="row" style="gap:10px;margin:6px 0"><input type="radio" name="answer_default" value="1"' . (setting('answer_default', '1') !== '0' ? ' checked' : '') . '><span>Zobrazovať v článkoch</span></label>'
        . '<label class="row" style="gap:10px;margin:6px 0"><input type="radio" name="answer_default" value="0"' . (setting('answer_default', '1') === '0' ? ' checked' : '') . '><span>Nezobrazovať v článkoch</span></label>'
        . '<p class="mut" style="font-size:13px">Pri každom článku sa to dá prepísať. Text sa používa aj ako popis pre vyhľadávače.</p></div>'
        . '<div class="f"><label for="fpg">Úvodná stránka</label><select id="fpg" name="front_page"><option value="">Najnovšie články</option>' . implode('', array_map(fn($x) => '<option value="' . e($x['slug']) . '"' . (setting('front_page', '') === $x['slug'] ? ' selected' : '') . '>' . e($x['title']) . '</option>', rows("SELECT title, slug FROM posts WHERE type='page' AND " . published_where() . ' ORDER BY title LIMIT 300'))) . '</select><div class="mut" style="font-size:12px;margin-top:4px">Ako vo WordPresse: úvodná adresa môže zobrazovať vybranú stránku. Zoznam článkov je potom na /clanky. Kotvy v takej stránke možno dať do menu.</div></div>'
        . '<div class="f"><label>Riadok „Úvod · dátum · autor“ nad nadpisom</label><label class="row" style="gap:10px;margin:6px 0"><input type="checkbox" name="hide_meta_pages" value="1"' . (setting('hide_meta_pages', '1') === '1' ? ' checked' : '') . '><span>Skryť na stránkach</span></label><label class="row" style="gap:10px;margin:6px 0"><input type="checkbox" name="hide_meta_articles" value="1"' . (setting('hide_meta_articles', '0') === '1' ? ' checked' : '') . '><span>Skryť na článkoch</span></label><div class="mut" style="font-size:12px;margin-top:4px">Riadok kreslí téma. Skryje sa štýlom, takže téma sa nemení.</div></div>'
        . '<div class="f"><label>Štruktúra adries (trvalé odkazy)</label><p class="mut" style="font-size:13px;margin:0 0 6px">Značky: <code>%postname%</code> <code>%category%</code> <code>%year%</code> <code>%month%</code> <code>%day%</code>. Pri zmene sa staré adresy presmerujú (301) na nové.</p>'
        . (function () { $h = ''; foreach (['article' => 'Články', 'page' => 'Stránky'] as $pt => $lb) {
            $cur = permalink_structure($pt); $pre = permalink_presets($pt); $h .= '<div style="margin:10px 0"><b>' . $lb . '</b>';
            foreach ($pre as $v => $l) $h .= '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="pl_' . $pt . '" value="' . e($v) . '"' . ($cur === $v ? ' checked' : '') . '><span>' . e($l) . ' <span class="mut mono" style="font-size:12px;text-transform:none;letter-spacing:0">/' . e(permalink_example($v, $pt)) . '</span></span></label>';
            $h .= '<label class="row" style="gap:10px;align-items:center;margin:6px 0"><input type="radio" name="pl_' . $pt . '" value="custom"' . (isset($pre[$cur]) ? '' : ' checked') . '><span>Vlastná štruktúra</span><input type="text" name="pl_' . $pt . '_custom" value="' . (isset($pre[$cur]) ? '' : e($cur)) . '" placeholder="' . e(permalink_default($pt)) . '" style="max-width:320px;min-height:38px" aria-label="Vlastná štruktúra"></label></div>'; }
            return $h; })()
        . '</div>'
        . '<div class="f"><label>Tvar adries</label>'
        . '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="urlmode" value="clean"' . (empty(config()['index_urls']) ? ' checked' : '') . '><span><b>Pekné adresy</b> <span class="mut">/vyrocne-spravy</span></span></label>'
        . '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="urlmode" value="index"' . (!empty(config()['index_urls']) ? ' checked' : '') . '><span><b>S index.php</b> <span class="mut">/index.php/vyrocne-spravy (pre hosting bez prepisovania adries)</span></span></label>'
        . '<p class="mut" id="rwn" style="font-size:13px;margin:4px 0 0">Kontrolujem, či hosting podporuje pekné adresy…</p>' . (is_file(dirname(__DIR__) . '/.htaccess') ? '' : '<p class="wr" style="font-size:13px">V priečinku Orbity chýba súbor <b>.htaccess</b> (skrytý súbor sa pri nahrávaní často vynechá), preto pekné adresy nefungujú. <button class="btn s" name="mkhtaccess" value="1">Vytvoriť .htaccess</button></p>') . '<p class="mut" style="font-size:13px;margin:4px 0 0">Na nginx pridajte do konfigurácie: <code>location / { try_files $uri $uri/ /index.php?$query_string; }</code></p><script>fetch(' . json_encode(base_path() . '/rewrite-check') . ',{cache:"no-store"}).then(function(r){return r.text()}).then(function(t){var ok=t.trim()==="orbita-ok";document.getElementById("rwn").textContent=ok?"✓ Hosting podporuje pekné adresy.":"⚠ Pekné adresy tu zrejme nefungujú, ponechajte index.php."}).catch(function(){document.getElementById("rwn").textContent="⚠ Pekné adresy tu zrejme nefungujú, ponechajte index.php."})</script></div>'
        . '<div class="f"><label>Indexovanie vyhľadávačmi</label>'
        . '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="indexing" value="index"' . (setting('noindex') !== '1' ? ' checked' : '') . ' style="margin-top:4px"><span><b>Indexovať web</b><br><span class="mut" style="font-size:13px">Vyhľadávače môžu zobrazovať stránky vo výsledkoch. Jednotlivé stránky môžete vylúčiť v ich editore.</span></span></label>'
        . '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="indexing" value="noindex"' . (setting('noindex') === '1' ? ' checked' : '') . ' style="margin-top:4px"><span><b>Neindexovať web</b><br><span class="mut" style="font-size:13px">Celý web sa skryje pred vyhľadávačmi (meta robots, hlavička X-Robots-Tag a robots.txt). Hodí sa pri vývoji. Vyhľadávače sa tým riadia dobrovoľne, nie je to ochrana heslom.</span></span></label>'
        . (setting('noindex') === '1' ? '<p class="wr" style="font-size:13px">Web je teraz skrytý pre vyhľadávače.</p>' : '') . '</div>'
        . '<button class="btn p">Uložiť</button> <button class="btn" name="purge" value="1">Vymazať cache</button></form>'
        . '<div class="card" style="max-width:640px;margin-top:16px"><h3 style="margin-bottom:10px">Bezpečnosť</h3><p class="mut" style="line-height:1.9">✓ Heslá: ' . (defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'bcrypt') . '<br>✓ Ochrana formulárov CSRF, obmedzenie prihlasovania (5 pokusov / 15 min)<br>✓ Len pripravené SQL dotazy<br>✓ Obsah sa čistí od nebezpečného HTML, prísna Content-Security-Policy<br>' . (empty($_SERVER['HTTPS']) ? '<span class="wr">! Web beží bez HTTPS, zapnite ho na serveri.</span>' : '✓ HTTPS aktívne') . '</p></div>';
    admin_layout('Nastavenia', 'settings', $o);
}

function admin_profile(bool $post): void {
    $u = user();
    if ($post) {
        $do = $_POST['do'] ?? '';
        if ($do === 'pw') {
            if (!password_verify((string)$_POST['old'], $u['password']) || mb_strlen((string)$_POST['new']) < 10) flash('Staré heslo nesedí alebo nové má menej než 10 znakov.', 'err');
            else { update('users', (int)$u['id'], ['password' => hash_pw((string)$_POST['new'])]); flash('Heslo zmenené.'); }
        } elseif ($do === 'totp_on') {
            $sec = (string)($_SESSION['totp_pending'] ?? '');
            if ($sec && totp_ok($sec, (string)$_POST['code'])) { update('users', (int)$u['id'], ['totp_secret' => $sec]); unset($_SESSION['totp_pending']); flash('Dvojfázové overenie zapnuté.'); }
            else flash('Kód nesedí, skúste znova.', 'err');
        } elseif ($do === 'totp_off' && password_verify((string)$_POST['old'], $u['password'])) { update('users', (int)$u['id'], ['totp_secret' => null]); flash('Dvojfázové overenie vypnuté.'); }
        else flash('Akcia zlyhala.', 'err');
        redirect('admin/profile');
    }
    $o = '<div class="top"><div><div class="mono">Účet</div><h1>' . e($u['name']) . '</h1></div></div><div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr))"><form class="card" method="post"><h3 style="margin-bottom:14px">Zmena hesla</h3>' . csrf_field() . '<input type="hidden" name="do" value="pw"><div class="f"><label for="o">Súčasné heslo</label><input id="o" type="password" name="old" required autocomplete="current-password"></div><div class="f"><label for="n">Nové heslo (min. 10 znakov)</label><input id="n" type="password" name="new" minlength="10" required autocomplete="new-password"></div><button class="btn p">Zmeniť</button></form>';
    if ($u['totp_secret']) $o .= '<form class="card" method="post"><h3 style="margin-bottom:14px">Dvojfázové overenie</h3><p class="ok">● zapnuté</p>' . csrf_field() . '<input type="hidden" name="do" value="totp_off"><div class="f"><label for="o2">Heslo na potvrdenie</label><input id="o2" type="password" name="old" required></div><button class="btn d">Vypnúť</button></form>';
    else {
        $sec = $_SESSION['totp_pending'] ??= b32_encode(random_bytes(10));
        $issuer = setting('site_name', 'Orbita'); $uri = 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($u['email']) . '?secret=' . $sec . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
        $o .= '<form class="card" method="post"><h3 style="margin-bottom:14px">Dvojfázové overenie</h3><p class="mut">1. V overovacej aplikácii (Google Authenticator, Aegis, Microsoft Authenticator, 1Password…) zvoľte pridanie účtu a <b>naskenujte QR kód</b>:</p>'
            . '<div id="qr" role="img" aria-label="QR kód na nastavenie dvojfázového overenia" style="background:#fff;padding:14px;border-radius:14px;width:min(240px,100%);aspect-ratio:1;margin:8px 0 14px;display:grid;place-items:center"><span class="mut" style="color:#556;font-size:12px">QR kód sa načíta…</span></div>'
            . '<p class="mut" style="font-size:14px">Nejde skenovať? Zadajte kľúč ručne (typ „podľa času“):</p><p class="mono" style="font-size:16px;color:var(--fg);letter-spacing:.2em;word-break:break-all">' . e(implode(' ', str_split($sec, 4))) . '</p>'
            . '<script>' . file_get_contents(__DIR__ . '/qrcode.js') . '</script><script>(function(){try{var q=qrcode(0,"M");q.addData(' . json_encode($uri, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) . ');q.make();var el=document.getElementById("qr");el.innerHTML=q.createSvgTag({cellSize:6,margin:0,scalable:true});var sv=el.firstChild;sv.style.width="100%";sv.style.height="100%"}catch(e){}})();</script>'
            . '<p class="mut" style="font-size:14px">2. Potvrďte kódom, ktorý aplikácia zobrazí:</p>' . csrf_field() . '<input type="hidden" name="do" value="totp_on"><div class="f"><label for="c">Kód z aplikácie</label><input id="c" type="text" name="code" inputmode="numeric" maxlength="6" required></div><button class="btn p">Zapnúť</button></form>';
    }
    admin_layout('Môj účet', 'profile', $o . '</div>');
}
