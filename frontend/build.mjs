import { build } from 'esbuild'
import { execFileSync } from 'node:child_process'
import { createRequire } from 'node:module'
import { dirname,join } from 'node:path'
import { mkdir,copyFile,writeFile } from 'node:fs/promises'
const require=createRequire(import.meta.url)
const tailwind=join(dirname(require.resolve('@tailwindcss/cli/package.json')),'dist','index.mjs')
await mkdir('public/assets',{recursive:true})
const result=await build({entryPoints:['frontend/dashboard.js'],bundle:true,minify:true,jsx:'automatic',target:['es2022'],define:{'process.env.NODE_ENV':'"production"'},legalComments:'eof',outfile:'public/assets/dashboard.js',write:false})
await writeFile('public/assets/dashboard.js',result.outputFiles[0].contents)
const css=execFileSync(process.execPath,[tailwind,'-i','frontend/tailwind.css','-o','-','--minify'],{maxBuffer:8*1024*1024})
await writeFile('public/assets/tailwind.css',css)
await copyFile('assets/dashboard.css','public/assets/dashboard.css')
for(const file of ['app.css','app.js','api-client.js'])await copyFile(`frontend/${file}`,`public/assets/${file}`)
