const header=document.querySelector('#site-header');
addEventListener('scroll',()=>header?.classList.toggle('scrolled',scrollY>40));
const menu=document.querySelector('.menu-toggle');const nav=document.querySelector('.main-nav');
menu?.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',open?'true':'false')});
const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('visible');observer.unobserve(entry.target)}}),{threshold:.12});
document.querySelectorAll('.reveal').forEach(el=>observer.observe(el));
const cards=[...document.querySelectorAll('.realisation-card')];const dots=[...document.querySelectorAll('.realisation-progress button')];let active=0;
function showRealisation(next){if(!cards.length)return;active=(next+cards.length)%cards.length;cards.forEach((c,i)=>c.classList.toggle('active',i===active));dots.forEach((d,i)=>d.classList.toggle('active',i===active));}
dots.forEach((d,i)=>d.addEventListener('click',()=>showRealisation(i)));
const stage=document.querySelector('#realisation-stage');stage?.addEventListener('wheel',e=>{if(Math.abs(e.deltaY)>25){showRealisation(active+(e.deltaY>0?1:-1));}}, {passive:true});
stage?.querySelectorAll('video').forEach(video=>{const card=video.closest('.realisation-card');card?.addEventListener('mouseenter',()=>video.play().catch(()=>{}));card?.addEventListener('mouseleave',()=>video.pause())});
