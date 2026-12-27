export function thumbSrc(src: string): string {
  if (!src || src.startsWith('http') || src.includes('/thumbs/')) return src
  const clean = src.split('?')[0]
  const parts = clean.split('/')
  const file = parts.pop() || ''
  const base = file.replace(/\.[^.]+$/, '')
  return `${parts.join('/')}/thumbs/${base}.jpg`
}

export function webpSrc(src: string): string {
  if (!src || src.startsWith('http') || src.includes('/webp/')) return src
  const clean = src.split('?')[0]
  const parts = clean.split('/')
  const file = parts.pop() || ''
  const base = file.replace(/\.[^.]+$/, '')
  return `${parts.join('/')}/webp/${base}.webp`
}
