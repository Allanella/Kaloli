'use client'

import { useEffect } from 'react'

export default function AdminRedirectPage() {
  useEffect(() => {
    window.location.replace('/staff-login/')
  }, [])

  return (
    <main className="flex min-h-screen items-center justify-center bg-[#0d2338] px-4 text-white">
      <p>Opening staff login…</p>
    </main>
  )
}
