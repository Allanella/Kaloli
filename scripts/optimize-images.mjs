import fs from 'node:fs/promises'
import path from 'node:path'
import sharp from 'sharp'

const root = path.resolve('public')
const imageExt = new Set(['.jpg', '.jpeg', '.png', '.JPG', '.JPEG', '.PNG'])

async function walk(dir) {
  const entries = await fs.readdir(dir, { withFileTypes: true })
  const files = []
  for (const entry of entries) {
    const full = path.join(dir, entry.name)
    if (entry.isDirectory()) {
      if (entry.name === 'thumbs' || entry.name === 'optimized' || entry.name === 'admin' || entry.name === 'api') continue
      files.push(...(await walk(full)))
    } else if (imageExt.has(path.extname(entry.name))) {
      files.push(full)
    }
  }
  return files
}

function isHero(file) {
  const name = path.basename(file).toLowerCase()
  return name.includes('background') || name.startsWith('back') || name.startsWith('dsc_')
}

async function optimizeFile(file) {
  const ext = path.extname(file)
  const rel = path.relative(root, file)
  const input = await fs.readFile(file)
  const image = sharp(input, { failOn: 'none' }).rotate()
  const meta = await image.metadata()
  const maxWidth = isHero(file) ? 1920 : path.basename(file).toLowerCase().includes('badge') ? 512 : 1400
  const pipeline = image.resize({
    width: Math.min(meta.width || maxWidth, maxWidth),
    withoutEnlargement: true,
  })

  let output
  if (ext.toLowerCase() === '.png') {
    output = await pipeline.png({ compressionLevel: 9, quality: 80 }).toBuffer()
  } else {
    output = await pipeline.jpeg({ quality: 74, mozjpeg: true }).toBuffer()
  }

  if (output.length < input.length) {
    await fs.writeFile(file, output)
  }

  const thumbDir = path.join(path.dirname(file), 'thumbs')
  await fs.mkdir(thumbDir, { recursive: true })
  const thumbName = path.basename(file, ext) + '.jpg'
  const thumb = await sharp(output)
    .resize({ width: 480, height: 480, fit: 'cover' })
    .jpeg({ quality: 68, mozjpeg: true })
    .toBuffer()
  await fs.writeFile(path.join(thumbDir, thumbName), thumb)

  const webpDir = path.join(path.dirname(file), 'webp')
  await fs.mkdir(webpDir, { recursive: true })
  const webp = await sharp(output)
    .resize({ width: Math.min(meta.width || maxWidth, maxWidth), withoutEnlargement: true })
    .webp({ quality: 72 })
    .toBuffer()
  await fs.writeFile(path.join(webpDir, path.basename(file, ext) + '.webp'), webp)

  return {
    file: rel,
    before: input.length,
    after: Math.min(output.length, input.length),
  }
}

const files = await walk(root)
const results = []
for (const file of files) {
  try {
    results.push(await optimizeFile(file))
  } catch (error) {
    console.error('Failed', file, error.message)
  }
}

const before = results.reduce((sum, item) => sum + item.before, 0)
const after = results.reduce((sum, item) => sum + item.after, 0)
console.log(`Optimized ${results.length} images`)
console.log(`Before: ${(before / 1024 / 1024).toFixed(2)} MB`)
console.log(`After:  ${(after / 1024 / 1024).toFixed(2)} MB`)
