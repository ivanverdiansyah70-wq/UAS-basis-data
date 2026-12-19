import fs from 'node:fs/promises'
import assert from 'node:assert/strict'
import { pathToFileURL } from 'node:url'
import path from 'node:path'
const base='http://127.0.0.1:4180/'
const account=Object.fromEntries((await fs.readFile('.env.admin','utf8')).trim().split(/\r?\n/).map(x=>x.split('=')))
const targets=await (await fetch('http://127.0.0.1:9234/json/list')).json();const target=targets.find(t=>t.type==='page');assert.ok(target)
const ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise((resolve,reject)=>{ws.addEventListener('open',resolve,{once:true});ws.addEventListener('error',reject,{once:true})})
let seq=0;const pending=new Map();ws.addEventListener('message',e=>{const msg=JSON.parse(e.data);if(msg.id&&pending.has(msg.id)){const {resolve,reject}=pending.get(msg.id);pending.delete(msg.id);msg.error?reject(new Error(msg.error.message)):resolve(msg.result)}})
function send(method,params={}){return new Promise((resolve,reject)=>{const id=++seq;pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.text);return r.result.value}
const delay=ms=>new Promise(r=>setTimeout(r,ms))
async function waitFor(expression){for(let i=0;i<80;i++){try{if(await evaluate(expression))return}catch{}await delay(200)}throw new Error('Timeout: '+expression)}
async function navigate(url){await send('Page.navigate',{url});await waitFor('document.readyState === "complete"');await delay(300)}
async function viewport(width,height,mobile=false){await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile});await delay(200)}
async function screenshot(name){await delay(300);const {data}=await send('Page.captureScreenshot',{format:'png',fromSurface:true});await fs.writeFile(`docs/bukti/${name}.png`,Buffer.from(data,'base64'))}
await send('Page.enable');await send('Runtime.enable');await viewport(1440,1100)
try{
 await navigate(pathToFileURL(path.resolve('index.html')).href);await waitFor('document.getElementById("metric-revenue")?.textContent.includes("401.354.000")');await screenshot('baseline-desktop');await viewport(390,844,true);await screenshot('baseline-mobile');await viewport(1440,1100)

 await navigate(base+'index.php');await waitFor('location.search.includes("login") && document.querySelector("[name=username]")');await screenshot('login-desktop');await evaluate(`document.querySelector('[name=username]').value=${JSON.stringify(account.RODA_ADMIN_USERNAME)};document.querySelector('[name=password]').value=${JSON.stringify(account.RODA_ADMIN_PASSWORD)};document.querySelector('form').requestSubmit()`);await waitFor('location.search.includes("dashboard") && document.getElementById("metric-revenue")?.textContent.includes("401.354.000")');await screenshot('dashboard-desktop');
 await evaluate('document.getElementById("grafik").scrollIntoView()');await delay(800);await screenshot('dashboard-grafik');await evaluate('window.scrollTo(0,0);document.getElementById("period").value="6";document.getElementById("period").dispatchEvent(new Event("change",{bubbles:true}))');await waitFor('document.getElementById("metric-revenue")?.textContent.includes("69.020.500")');assert.equal(await evaluate('document.getElementById("metric-rentals").textContent'),'98');await waitFor('document.querySelectorAll("#raw-table-body tr").length===8');await evaluate('document.getElementById("raw-next").click()');await waitFor('document.getElementById("raw-count").textContent.startsWith("9–")');await evaluate('document.querySelector("[data-view=payments]").click()');await waitFor('document.querySelectorAll("#raw-table-body tr").length===8');await evaluate('document.getElementById("raw-search").value="REFUND";document.getElementById("raw-search").dispatchEvent(new Event("input"))');await waitFor('document.querySelector("#raw-table-body tr")?.textContent.toLowerCase().includes("refund")');
 await viewport(390,844,true);await evaluate('window.scrollTo(0,0)');await delay(500);await screenshot('dashboard-mobile');assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'),true);await viewport(1440,1100)
 await navigate(base+'index.php?page=catalog');await waitFor('document.querySelectorAll(".vehicle-choice").length>=12 && document.getElementById("sidebar")');await screenshot('katalog-desktop');await viewport(390,844,true);await screenshot('katalog-mobile');await viewport(1440,1100)
 await navigate(base+'index.php?page=fleet');await waitFor('document.querySelectorAll("table tbody tr").length>=10');await screenshot('crud-desktop');await evaluate('[...document.querySelectorAll("button")].find(x=>x.textContent==="Tambah mobil").click()');await waitFor('document.querySelector("[name=kode_unit]")');await screenshot('crud-form');
 await navigate(base+'index.php?page=detail&id=1');await waitFor('document.querySelectorAll("table").length>=3');await screenshot('detail-desktop');await viewport(390,844,true);await screenshot('detail-mobile');assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'),true);
 console.log('PASS T23: baseline and live dashboard, mobile, 6-month filter, pagination, payment search, catalog, login, fleet and detail screenshots.');
}finally{ws.close()}
