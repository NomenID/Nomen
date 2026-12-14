import { createHash } from 'node:crypto'
import { mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs'
import { dirname, join, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { transform } from 'lightningcss'
import { minifySync } from 'vite'

const scriptDir = dirname(fileURLToPath(import.meta.url))
const frontendDir = resolve(scriptDir, '..')
const root = resolve(frontendDir, '..')
const publicDir = join(root, 'public')
const distDir = join(publicDir, 'assets', 'dist')
const outDir = join(distDir, 'core')
const manifestPath = join(distDir, 'core-manifest.json')

function hashBytes(bytes, length = 8) {
  return createHash('sha256').update(bytes).digest('hex').slice(0, length)
}

function sourceMd5(bytes) {
  return createHash('md5').update(bytes).digest('hex')
}

function writeOutput(type, name, bytes) {
  const base = name.replace(/\.[^.]+$/, '')
  const ext = name.slice(base.length)
  const hashed = `${base}-${hashBytes(bytes)}${ext}`
  const dir = join(outDir, type)
  mkdirSync(dir, { recursive: true })
  writeFileSync(join(dir, hashed), bytes)
  return `core/${type}/${hashed}`
}

const manifest = {}
let cssCount = 0
let jsCount = 0
let savedBytes = 0

rmSync(outDir, { recursive: true, force: true })
mkdirSync(outDir, { recursive: true })

for (const name of readdirSync(join(publicDir, 'css')).sort()) {
  if (!name.endsWith('.css')) continue
  const source = readFileSync(join(publicDir, 'css', name))
  const result = transform({ filename: name, code: source, minify: true })
  const output = Buffer.from(result.code)
  savedBytes += source.length - output.length
  manifest[`css/${name}`] = {
    file: writeOutput('css', name, output),
    source_hash: sourceMd5(source),
  }
  cssCount++
}

for (const name of readdirSync(join(publicDir, 'js')).sort()) {
  if (!name.endsWith('.js')) continue
  const source = readFileSync(join(publicDir, 'js', name))
  const result = minifySync(name, source.toString('utf8'))
  if (result.errors?.length) {
    throw new Error(`JS 压缩失败 ${name}: ${result.errors.map((e) => e.message).join('; ')}`)
  }
  const output = Buffer.from(String(result.code))
  savedBytes += source.length - output.length
  manifest[`js/${name}`] = {
    file: writeOutput('js', name, output),
    source_hash: sourceMd5(source),
  }
  jsCount++
}

const ordered = Object.fromEntries(Object.entries(manifest).sort(([a], [b]) => a.localeCompare(b)))
writeFileSync(manifestPath, JSON.stringify(ordered, null, 2) + '\n')

console.log(
  `核心静态资源：${cssCount} 个 CSS / ${jsCount} 个 JS，压缩后少 ${Math.max(0, savedBytes)} 字节 → public/assets/dist/core`
)
