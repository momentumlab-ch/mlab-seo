/** Real rendered PHP editor + shipped scripts; providers and REST transport are mocked. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const root = path.resolve(__dirname, '..');
const fixture = JSON.parse(fs.readFileSync(path.join(__dirname, 'workflows-ui.result.json'), 'utf8'));
const tick = () => new Promise(resolve => setImmediate(resolve));
let assertions = 0;
function check(value, message) { assert.ok(value, message); assertions++; }
function windowFor(body) {
 const dom = new JSDOM(body, {url:'https://example.test/wp-admin/admin.php?page=mlab-seo-pages', runScripts:'outside-only'});
 const w = dom.window;
 w.HTMLCanvasElement.prototype.getContext = () => ({measureText: text => ({width:String(text).length*7})});
 w.wp = {i18n:{__:text=>text,_n:(s,p,n)=>n===1?s:p}};
 w.mlabSeoPages = {pro:true,siteName:'Test',homeUrl:'https://example.test/'};
 w.mlabSeoNotify = () => {};
 w.confirm = () => false;
 return {dom,w};
}
function script(w, file) { w.eval(fs.readFileSync(path.join(root,'assets/js',file),'utf8')); }
(async () => {
 const {dom,w} = windowFor('<button id="outside">Outside</button><table class="mlab-seo-list"><tbody><tr data-id="'+fixture.page.id+'" tabindex="0"><td>Open</td></tr></tbody></table>'+fixture.html);
 let resolveAI, resolveSave, fetchLater;
 const requests=[];
 w.wp.apiFetch = request => {
  requests.push(request);
  if (request.path.startsWith('/mlab-seo/v1/posts?')) return fetchLater ? new Promise(r=>{fetchLater=r;}) : Promise.resolve([fixture.page]);
  if (request.path==='/mlab-seo/v1/ai/write') return new Promise(r=>{resolveAI=r;});
  if (request.path.startsWith('/mlab-seo/v1/posts/')) return new Promise(r=>{resolveSave=r;});
  return Promise.resolve({});
 };
 script(w,'analysis.js'); script(w,'pages.js');
 const sheet=w.document.querySelector('.mlab-seo-sheet');
 const row=w.document.querySelector('tr[data-id]');
 row.focus(); row.click(); await tick();
 const title=sheet.querySelector('[name="title"]');
 check(!sheet.hidden && title===w.document.activeElement,'opening editor focuses the title');
 title.value='Unsaved'; title.dispatchEvent(new w.Event('input',{bubbles:true}));
 w.document.dispatchEvent(new w.KeyboardEvent('keydown',{key:'Escape',bubbles:true}));
 check(!sheet.hidden && title.value==='Unsaved','cancelled discard preserves edited values');
 w.confirm=()=>true;
 w.document.dispatchEvent(new w.KeyboardEvent('keydown',{key:'Escape',bubbles:true}));
 check(sheet.hidden && w.document.activeElement===row,'confirmed discard closes and restores focus');
 row.click(); await tick();
 sheet.querySelector('[data-ai-write]').click();
 sheet.querySelector('[data-close]').click();
 resolveAI({variants:[{title:'Stale draft',description:'Must not render in a closed or different editor.'}]}); await tick();
 check(sheet.hidden && !sheet.querySelector('[data-ai-list]').textContent.includes('Stale draft'),'late AI response cannot render after closing');
 row.click(); await tick();
 sheet.querySelector('[data-ai-write]').click();
 resolveAI({variants:[{title:'Reviewed draft',description:'A suggestion that still needs to be saved.'}]}); await tick();
 sheet.querySelector('[data-ai-list] button').click();
 check(title.value==='Reviewed draft' && !requests.some(r=>r.path==='/mlab-seo/v1/ai/discard'),'using a draft does not delete it before saving');
 sheet.querySelector('[data-save]').click(); sheet.querySelector('[data-save]').click();
 check(requests.filter(r=>r.path.startsWith('/mlab-seo/v1/posts/')).length===1 && title.disabled,'duplicate saves are blocked while fields are locked');
 sheet.querySelector('[data-close]').click();
 check(!sheet.hidden,'cannot close an in-flight save');
 resolveSave(fixture.page); await tick(); await tick();
 check(sheet.hidden && requests.some(r=>r.path==='/mlab-seo/v1/ai/discard'),'successful save closes and then discards the used draft');
 fetchLater=true; row.click(); await tick();
 sheet.querySelector('[data-close]').click();
 fetchLater([fixture.page]); await tick();
 check(sheet.hidden,'late loading response cannot reopen a closed editor');
 dom.window.close();

 const settings=windowFor('<div class="mlab-seo-app"><span class="mlab-seo-saved"></span><span class="mlab-seo-savedlast"></span><section class="mlab-seo-segment" data-segment="home"><form class="mlab-seo-autosave" data-page="mlab-seo-settings" data-segment="home"><input name="mlab_seo[site_name]" value="First"></form></section></div>');
 const sw=settings.w;
 sw.eval(fs.readFileSync(require.resolve('jquery'),'utf8'));
 sw.mlabSeoSettings={segments:['home']};
 const pending=[], sent=[];
 let inFlight=0, maxInFlight=0;
 sw.wp.apiFetch=args=>{sent.push(args.data.values.site_name);inFlight++;maxInFlight=Math.max(maxInFlight,inFlight);return new Promise((resolve,reject)=>pending.push({resolve:()=>{inFlight--;resolve({});},reject:()=>{inFlight--;reject(new Error('Offline'));}}));};
 script(sw,'settings.js');
 const form=sw.document.querySelector('form');
 const field=form.querySelector('input');
 const submit=()=>form.dispatchEvent(new sw.Event('submit',{bubbles:true,cancelable:true}));
 submit(); await tick(); field.value='Newest'; submit(); await tick();
 check(sent.length===1 && maxInFlight===1,'settings requests are serialised');
 pending.shift().resolve(); await tick(); await tick();
 check(sent.join(',')==='First,Newest' && maxInFlight===1,'newer settings only write after the older write completes');
 pending.shift().reject(); await tick(); await tick();
 check(sw.document.querySelector('.mlab-seo-saved').textContent.includes('Not saved.'),'failed writes remain visibly unsaved');
 submit(); await tick(); pending.shift().resolve(); await tick(); await tick();
 check(sw.document.querySelector('.mlab-seo-saved').textContent==='Saved','a failed request does not block retries');
 settings.dom.window.close();
 console.log(`PASS: ${assertions} workflow assertions`);
})().catch(error=>{console.error(error);process.exit(1);});
