const $=(s,r=document)=>r.querySelector(s);
try{if(!sessionStorage.seen){document.documentElement.classList.add('intro');sessionStorage.seen=1}}catch(e){}
function toast(text){
  document.querySelectorAll('.toast').forEach(t=>t.remove());
  const t=document.createElement('p');t.className='toast';t.setAttribute('role','status');t.textContent=text;
  document.body.append(t);setTimeout(()=>t.classList.add('gone'),3000);
}
const msg=$('main>.msg');if(msg){toast(msg.textContent);msg.remove()}
// add to cart without reloading
document.addEventListener('submit',async ev=>{
  const f=ev.target;if($('[name=a]',f)?.value!=='add')return;
  ev.preventDefault();const b=$('button',f);b.disabled=true;
  try{
    const r=await fetch(location.href,{method:'POST',body:new FormData(f)});if(!r.ok)throw 0;
    const d=new DOMParser().parseFromString(await r.text(),'text/html');
    const n=$('nav a[href="?p=cart"]',d).textContent.match(/\(\d+\)/)[0];
    const c=$('nav a[href="?p=cart"]');c.textContent=c.textContent.replace(/\(\d+\)/,n);
    toast($('main>.msg',d)?.textContent||'Added to cart.');
  }catch(e){toast('Could not add the item. Reload and try again.')}
  b.disabled=false;
});
document.addEventListener('click',e=>{const m=$('nav details[open]');if(m&&!m.contains(e.target))m.open=false});

// page loader
const loader=document.createElement('div');loader.className='loader';loader.setAttribute('role','status');loader.setAttribute('aria-label','Loading');
loader.innerHTML='<svg viewBox="0 0 140 60" aria-hidden="true"><path pathLength="100" d="M4 32H40L50 16L64 50L78 8L90 40L98 32H136"/></svg>';
document.body.append(loader);
let timer;
const stop=()=>{clearTimeout(timer);loader.classList.remove('on')};
const start=()=>{stop();timer=setTimeout(()=>loader.classList.add('on'),200)};
document.addEventListener('click',e=>{
  const a=e.target.closest('a[href]');
  if(!a||e.defaultPrevented||e.button||e.ctrlKey||e.metaKey||e.shiftKey||a.target||a.hasAttribute('download'))return;
  const u=new URL(a.href);
  if(u.origin===location.origin&&!u.hash)start();
});
document.addEventListener('submit',e=>{if(!e.defaultPrevented)start()});
addEventListener('pageshow',stop);

// carousel: swipe, arrows, dots, autoplay with pause
const track=$('.track');
if(track){
  const box=track.parentElement,dots=$('.dots',box),pause=$('[data-pause]',box),n=track.children.length;
  const still=matchMedia('(prefers-reduced-motion: reduce)').matches;
  let paused=still,at=0;
  for(let k=0;k<n;k++)dots.append(document.createElement('i'));
  const mark=()=>[...dots.children].forEach((d,k)=>d.classList.toggle('on',k===at));
  const show=k=>track.scrollTo({left:((k+n)%n)*(track.clientWidth+16),behavior:still?'auto':'smooth'});
  track.addEventListener('scroll',()=>{at=Math.round(track.scrollLeft/(track.clientWidth+16));mark()},{passive:true});
  box.querySelectorAll('[data-go]').forEach(b=>b.onclick=()=>show(at+Number(b.dataset.go)));
  const label=()=>pause.textContent=paused?'▶':'❚❚';
  pause.onclick=()=>{paused=!paused;label()};
  setInterval(()=>{if(!paused&&!document.hidden&&!box.matches(':hover,:focus-within'))show(at+1)},5000);
  mark();label();
}
// count up once
if(!matchMedia('(prefers-reduced-motion: reduce)').matches)document.querySelectorAll('[data-count]').forEach(el=>{
  const end=+el.dataset.count,t0=performance.now();
  const step=t=>{const k=Math.max(0,Math.min(1,(t-t0)/900));el.textContent=Math.round(end*(1-(1-k)**3));if(k<1)requestAnimationFrame(step)};
  requestAnimationFrame(step);
});
