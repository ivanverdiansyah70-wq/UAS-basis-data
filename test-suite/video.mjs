import fs from 'node:fs/promises'
import assert from 'node:assert/strict'
const scenes=[
 ['katalog-desktop.png','Roda · Sistem penyewaan mobil','Katalog menampilkan unit aktif dan tersedia. Pelanggan memilih unit untuk hari ini.'],
 ['login-desktop.png','Autentikasi petugas','Petugas masuk melalui sesi PHP dengan token CSRF.'],
 ['crud-desktop.png','CRUD master','Kategori dan mobil dikelola melalui daftar, tambah, edit, hapus dan status aktif.'],
 ['alur-pilih-unit.png','Pengajuan multi-unit','Dua mobil dapat diajukan dengan satu nama, nomor HP dan durasi sewa.'],
 ['alur-kode.png','Bukti pengajuan','Sistem menghasilkan kode pelacakan unik.'],
 ['alur-lacak.png','Pelacakan pelanggan','Kode pengajuan dan nomor HP membuka daftar unit, pembayaran serta riwayat.'],
 ['alur-persetujuan.png','Persetujuan petugas','Tarif unit dikunci saat persetujuan; penawaran sebagian perlu konfirmasi pelanggan.'],
 ['alur-dp.png','DP dan alokasi aktif','DP 30% dicatat bersama penguncian unit dalam satu transaksi database.'],
 ['alur-serah-terima.png','Serah terima','Petugas mencatat kondisi, odometer dan tenggat dari waktu aktual.'],
 ['alur-perpanjangan.png','Perpanjangan per unit','Tenggat efektif berubah untuk satu unit; durasi total dibulatkan per 24 jam.'],
 ['alur-kembali-satu.png','Pengembalian individual','Satu unit dilepaskan setelah diperiksa, sementara unit lainnya masih disewa.'],
 ['alur-tagihan.png','Tagihan akhir','Pelunasan hanya tersedia setelah seluruh unit kembali.'],
 ['alur-selesai.png','Transaksi selesai','Pembayaran dan riwayat tersimpan di MySQL.'],
 ['dashboard-desktop.png','Dashboard dari MySQL','Baseline 36 bulan: Rp401.354.000 kas bersih dan 574 transaksi sewa.'],
 ['dashboard-grafik.png','Tiga visualisasi','Pendapatan kas, jumlah sewa, dan lima mobil terlaris memakai data historis.'],
 ['dashboard-mobile.png','Filter dan tampilan mobile','Juni–November 2026: Rp69.020.500, 98 sewa. Kategori tidak mengubah kas.']
]
const images=await Promise.all(scenes.map(async ([file,title,caption])=>({title,caption,src:'data:image/png;base64,'+(await fs.readFile('docs/bukti/'+file)).toString('base64')})))
const target=(await(await fetch('http://127.0.0.1:9234/json/list')).json()).find(t=>t.type==='page');const ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise((resolve,reject)=>{ws.addEventListener('open',resolve,{once:true});ws.addEventListener('error',reject,{once:true})});let seq=0;const pending=new Map();ws.addEventListener('message',e=>{const m=JSON.parse(e.data);if(m.id&&pending.has(m.id)){const {resolve,reject}=pending.get(m.id);pending.delete(m.id);m.error?reject(new Error(m.error.message)):resolve(m.result)}});const send=(method,params={})=>new Promise((resolve,reject)=>{const id=++seq;pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}))})
try{
 const result=await send('Runtime.evaluate',{expression:`(async()=>{
  const scenes=${JSON.stringify(images)};const canvas=document.createElement('canvas');canvas.width=1920;canvas.height=1080;document.body.append(canvas);const ctx=canvas.getContext('2d');const stream=canvas.captureStream(12);const mime=MediaRecorder.isTypeSupported('video/webm;codecs=vp9')?'video/webm;codecs=vp9':'video/webm';const recorder=new MediaRecorder(stream,{mimeType:mime,videoBitsPerSecond:3500000});const chunks=[];recorder.ondataavailable=e=>{if(e.data.size)chunks.push(e.data)};const stopped=new Promise(r=>recorder.onstop=r);recorder.start();const pause=ms=>new Promise(r=>setTimeout(r,ms));
  for(const [i,scene] of scenes.entries()){const img=new Image();img.src=scene.src;await img.decode();const draw=()=>{ctx.fillStyle='#f7f8fc';ctx.fillRect(0,0,1920,1080);ctx.fillStyle='#181b2b';ctx.font='bold 38px Segoe UI,sans-serif';ctx.fillText(scene.title,54,55);ctx.font='23px Segoe UI,sans-serif';ctx.fillStyle='#6146db';ctx.textAlign='right';ctx.fillText((i+1)+' / '+scenes.length,1860,53);ctx.textAlign='left';const scale=Math.min(1810/img.width,900/img.height);const w=img.width*scale,h=img.height*scale;ctx.drawImage(img,(1920-w)/2,72,w,h);ctx.fillStyle='#181b2b';ctx.fillRect(0,982,1920,98);ctx.fillStyle='white';ctx.font='30px Segoe UI,sans-serif';ctx.fillText(scene.caption,54,1040,1810)};draw();for(let frame=0;frame<20;frame++){draw();await pause(150)}}recorder.stop();await stopped;const blob=new Blob(chunks,{type:mime});const bytes=new Uint8Array(await blob.arrayBuffer());let binary='';for(let i=0;i<bytes.length;i+=16384)binary+=String.fromCharCode(...bytes.slice(i,i+16384));return {base64:btoa(binary),size:bytes.length,mime,scenes:scenes.length};})()`,awaitPromise:true,returnByValue:true})
 if(result.exceptionDetails)throw new Error(result.exceptionDetails.text);const out=result.result.value;assert.ok(out.size>10000);await fs.writeFile('docs/demo-roda.webm',Buffer.from(out.base64,'base64'));console.log(`Video ${out.mime}, ${out.scenes} scene, ${out.size} bytes, captioned demo.`)
}finally{ws.close()}
