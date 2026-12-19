import { build } from 'esbuild'
import { execFileSync } from 'node:child_process'
import { createRequire } from 'node:module'
import { dirname, join } from 'node:path'

const require = createRequire(import.meta.url)
const tailwind = join(dirname(require.resolve('@tailwindcss/cli/package.json')), 'dist', 'index.mjs')

await build({
  entryPoints: ['src/dashboard.js'],
  bundle: true,
  minify: true,
  jsx: 'automatic',
  target: ['es2022'],
  define: { 'process.env.NODE_ENV': '"production"' },
  legalComments: 'eof',
  outfile: 'assets/dashboard.js',
})

execFileSync(process.execPath, [tailwind, '-i', 'src/tailwind.css', '-o', 'assets/tailwind.css', '--minify'], {
  stdio: 'inherit',
})
