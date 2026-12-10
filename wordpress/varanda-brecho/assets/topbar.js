(()=>{'use strict';
const nav=document.querySelector('#store-menu'),toggle=document.querySelector('.topbar-toggle');
if(!nav||!toggle)return;
const mobile=matchMedia('(max-width:1040px)');
const groups=[...nav.querySelectorAll('.topbar-group')];
document.documentElement.classList.add('topbar-ready');
function closeGroups(except){groups.forEach(g=>{if(g!==except)g.open=false})}
function setMenu(open,restore=false){const active=mobile.matches&&open;nav.classList.toggle('is-open',active);toggle.setAttribute('aria-expanded',String(active));toggle.setAttribute('aria-label',active?'Fechar menu':'Abrir menu');if(!active)closeGroups();if(restore&&mobile.matches)toggle.focus()}
toggle.addEventListener('click',()=>setMenu(!nav.classList.contains('is-open')));
groups.forEach(g=>g.addEventListener('toggle',()=>{if(g.open)closeGroups(g)}));
nav.addEventListener('click',e=>{if(e.target.closest('a[href]')){if(mobile.matches)setMenu(false);else closeGroups()}});
document.addEventListener('click',e=>{if(!nav.contains(e.target)&&!toggle.contains(e.target)){if(mobile.matches)setMenu(false);else closeGroups()}});
document.addEventListener('keydown',e=>{if(e.key!=='Escape'||document.querySelector('.overlay:not([hidden])'))return;const opened=groups.find(g=>g.open);if(opened){opened.open=false;opened.querySelector('summary').focus();e.preventDefault()}else if(nav.classList.contains('is-open')){setMenu(false,true);e.preventDefault()}});
mobile.addEventListener('change',()=>setMenu(false));
setMenu(false);
})();
