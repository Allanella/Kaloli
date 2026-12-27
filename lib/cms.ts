export type CmsPayload = {
  settings: { setting_key: string; setting_value: string }[]
  gallery: {
    id: number
    title: string
    description: string | null
    category: string
    file_path: string
    thumb_path: string | null
    media_type: 'image' | 'video'
  }[]
  news: { id: number; title: string; summary: string | null; body: string | null; image_path: string | null; published_at: string | null }[]
  leadership: { full_name: string; role_title: string; bio: string | null; photo_path: string | null; group_name: string }[]
  pages: { slug: string; title: string; eyebrow: string | null; intro: string | null; body: string | null }[]
}

export async function loadCms(): Promise<CmsPayload | null> {
  try {
    const response = await fetch('/api/public.php?action=bootstrap', { cache: 'no-store' })
    if (!response.ok) return null
    return await response.json()
  } catch {
    return null
  }
}

export function settingMap(payload: CmsPayload | null): Record<string, string> {
  const map: Record<string, string> = {}
  payload?.settings.forEach((item) => {
    map[item.setting_key] = item.setting_value
  })
  return map
}

export async function postCms(action: 'inquiry' | 'application', body: unknown): Promise<boolean> {
  try {
    const response = await fetch(`/api/public.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    })
    return response.ok
  } catch {
    return false
  }
}
