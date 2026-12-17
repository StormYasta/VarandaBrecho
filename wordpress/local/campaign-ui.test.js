'use strict';
// Focused DOM-contract tests for the manual carousel. No WordPress data is changed.
const { test } = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname,'../varanda-brecho/assets/campaign.js'),'utf8');

function element() {
  const attrs = new Map();
  const listeners = {};
  return {
    hidden:false,textContent:'',focused:false,attrs,
    setAttribute:(k,v)=>attrs.set(k,v),removeAttribute:k=>attrs.delete(k),
    addEventListener:(k,fn)=>{listeners[k]=fn;},
    fire:(k,event={})=>listeners[k]?.(event),focus(){this.focused=true;}
  };
}
function mount(n, omitControls=false) {
  const slides=Array.from({length:n},(_,i)=>Object.assign(element(),{querySelector:()=>({textContent:'Banner '+(i+1)})}));
  const dots=Array.from({length:n},()=>Object.assign(element(),{closest:()=>true}));
  const prev=element(),next=element(),status=element(),controls=element();
  controls.hidden=true;
  controls.querySelectorAll=()=>dots;
  controls.querySelector=selector=>({
    '[data-campaign-prev]':prev,'[data-campaign-next]':next,'[data-campaign-status]':status
  })[selector];
  const classes=[];
  const root={
    querySelectorAll:()=>slides,
    querySelector:()=>omitControls?null:controls,
    classList:{add:c=>classes.push(c)}
  };
  vm.runInNewContext(source,{document:{querySelectorAll:()=>[root]}});
  return {slides,dots,prev,next,status,controls,classes};
}
test('two or more campaigns initialize with first visible and controls available',()=>{
  const m=mount(3);
  assert.deepEqual(m.slides.map(e=>e.hidden),[false,true,true]);
  assert.equal(m.controls.hidden,false);
  assert.equal(m.dots[0].attrs.get('aria-current'),'true');
  assert.ok(m.classes.includes('is-enhanced'));
});
test('next, previous, dot and wraparound update slide and announced status',()=>{
  const m=mount(3);
  m.prev.fire('click');
  assert.deepEqual(m.slides.map(e=>e.hidden),[true,true,false]);
  assert.match(m.status.textContent,/Campanha 3 de 3/);
  m.next.fire('click');
  assert.deepEqual(m.slides.map(e=>e.hidden),[false,true,true]);
  m.dots[1].fire('click');
  assert.deepEqual(m.slides.map(e=>e.hidden),[true,false,true]);
  assert.equal(m.dots[1].attrs.get('aria-current'),'true');
  assert.equal(m.dots[0].attrs.has('aria-current'),false);
});
test('arrow and home/end keys keep focus on current dot',()=>{
  const m=mount(3);
  let prevented=false;
  m.controls.fire('keydown',{key:'End',target:m.dots[0],preventDefault(){prevented=true;}});
  assert.ok(prevented);
  assert.equal(m.dots[2].focused,true);
  assert.equal(m.slides[2].hidden,false);
  m.controls.fire('keydown',{key:'ArrowRight',target:m.dots[2],preventDefault(){}});
  assert.equal(m.slides[0].hidden,false);
  m.controls.fire('keydown',{key:'Home',target:m.dots[0],preventDefault(){}});
  assert.equal(m.slides[0].hidden,false);
});
test('one campaign and missing controls preserve readable content',()=>{
  const single=mount(1);
  assert.equal(single.slides[0].hidden,false);
  assert.equal(single.controls.hidden,true);
  const noControls=mount(2,true);
  assert.deepEqual(noControls.slides.map(e=>e.hidden),[false,false]);
});
