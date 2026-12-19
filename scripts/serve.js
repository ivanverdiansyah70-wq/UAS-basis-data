import { createServer } from 'node:http'
import { createReadStream } from 'node:fs'
import { stat } from 'node:fs/promises'
import { extname } from 'node:path'

const root = new URL('../', import.meta.url)
const types = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8', '.json': 'application/json; charset=utf-8', '.woff2': 'font/woff2' }
const server = createServer(async (request, response) => {
  try {
    const path = decodeURIComponent(new URL(request.url, 'http://localhost').pathname)
    const allowed = path === '/' || path === '/index.html' ||
      /^\/(assets|data)\/[a-zA-Z0-9_.-]+$/.test(path)
    if (!allowed) {
      response.writeHead(404).end('Halaman tidak ditemukan.')
      return
    }
    const file = new URL(path === '/' ? 'index.html' : path.slice(1), root)
    const metadata = await stat(file)
    if (!metadata.isFile()) {
      response.writeHead(404).end('Halaman tidak ditemukan.')
      return
    }
    response.writeHead(200, { 'Content-Type': types[extname(file.pathname)] ?? 'application/octet-stream' })
    createReadStream(file).on('error', () => response.destroy()).pipe(response)
  } catch {
    response.writeHead(404).end('Halaman tidak ditemukan.')
  }
})
const host = '127.0.0.1'
const defaultPort = 4173
const configuredPort = process.env.PORT
let port = Number(configuredPort ?? defaultPort)
const lastPort = configuredPort === undefined ? defaultPort + 10 : port

if (!Number.isInteger(port) || port < 1 || port > 65535) {
  console.error('PORT harus berupa bilangan bulat antara 1 dan 65535.')
  process.exitCode = 1
} else {
  server.on('error', error => {
    if (error.code === 'EADDRINUSE' && port < lastPort) {
      console.log(`Port ${port} sedang dipakai. Mencoba port ${port + 1}.`)
      port++
      server.listen(port, host)
      return
    }

    const reason = error.code === 'EADDRINUSE' ? 'port sedang dipakai' : error.message
    console.error(`Dashboard gagal dimulai di ${host}:${port} karena ${reason}. Atur PORT untuk memilih port lain.`)
    process.exitCode = 1
  })
  server.once('listening', () => console.log(`Dashboard tersedia di http://${host}:${port}`))
  server.listen(port, host)
}
