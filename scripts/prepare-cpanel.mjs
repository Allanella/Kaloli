import fs from 'node:fs/promises'
import path from 'node:path'

const root = process.cwd()
const outDir = path.join(root, 'out')
const cpanelDir = path.join(root, 'cpanel')

async function copyDir(from, to) {
  await fs.mkdir(to, { recursive: true })
  const entries = await fs.readdir(from, { withFileTypes: true })
  for (const entry of entries) {
    const src = path.join(from, entry.name)
    const dest = path.join(to, entry.name)
    if (entry.isDirectory()) await copyDir(src, dest)
    else await fs.copyFile(src, dest)
  }
}

await copyDir(cpanelDir, outDir)

for (const leftover of ['admin/index.html', 'admin/index.txt', 'admin.html']) {
  await fs.rm(path.join(outDir, leftover), { force: true })
}

const htaccess = `RewriteEngine On
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]
RewriteCond %{REQUEST_URI} !^/admin
RewriteCond %{REQUEST_URI} !^/api
RewriteCond %{REQUEST_URI} !^/install.php
RewriteRule ^ index.html [L]
`
await fs.writeFile(path.join(outDir, '.htaccess'), htaccess)
await fs.mkdir(path.join(outDir, 'uploads'), { recursive: true })
console.log('cPanel package ready in /out. Upload the contents of out/ to public_html.')
