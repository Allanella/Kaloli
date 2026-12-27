'use client'

import { FormEvent, useEffect, useState } from 'react'
import Link from 'next/link'
import { ArrowLeft, LogIn } from 'lucide-react'

export default function StaffLoginPage() {
  const [checking, setChecking] = useState(true)
  const [liveAdmin, setLiveAdmin] = useState(false)
  const [message, setMessage] = useState('')

  useEffect(() => {
    let cancelled = false

    async function detectAdmin() {
      try {
        const response = await fetch('/admin/index.php?r=login', { cache: 'no-store' })
        const text = await response.text()
        const isPhpLogin = response.ok && text.includes('Staff sign in') && text.includes('name="username"')
        if (cancelled) return
        if (isPhpLogin) {
          setLiveAdmin(true)
          window.location.replace('/admin/')
          return
        }
      } catch {
        // Local Next.js preview cannot run the PHP admin panel.
      }
      if (!cancelled) setChecking(false)
    }

    detectAdmin()
    return () => {
      cancelled = true
    }
  }, [])

  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (liveAdmin) {
      window.location.assign('/admin/')
      return
    }
    setMessage('This preview cannot open the admin panel yet. After the site is installed on cPanel, Staff login opens the real sign-in page at /admin/.')
  }

  return (
    <main className="flex min-h-screen items-center justify-center bg-gradient-to-br from-[#0d2338] via-[#142f4a] to-[#0b1c2e] px-4 py-10">
      <div className="w-full max-w-md rounded-[1.5rem] bg-white p-8 text-center shadow-2xl">
        <img src="/images/school-badge.png" alt="School badge" className="mx-auto size-[72px] object-contain" width={72} height={72} />
        <p className="mt-4 text-[11px] font-bold uppercase tracking-[0.22em] text-[#bd703f]">School administration</p>
        <h1 className="mt-2 font-serif text-3xl text-[#142f4a]">Staff sign in</h1>
        <p className="mt-2 text-sm leading-6 text-slate-500">
          Teachers, the bursar and administrators sign in here to manage students, marks, fees and the website.
        </p>

        {checking ? (
          <p className="mt-8 text-sm text-slate-500">Opening the admin sign-in…</p>
        ) : (
          <form onSubmit={onSubmit} className="mt-6 grid gap-3 text-left">
            <label className="text-xs font-bold text-[#142f4a]">
              Username
              <input name="username" required autoComplete="username" className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-800" />
            </label>
            <label className="text-xs font-bold text-[#142f4a]">
              Password
              <input name="password" type="password" required autoComplete="current-password" className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-800" />
            </label>
            {message && <p className="rounded-lg bg-amber-50 px-3 py-2 text-sm leading-6 text-amber-900">{message}</p>}
            <button type="submit" className="mt-1 inline-flex items-center justify-center gap-2 rounded-full bg-[#bd703f] px-5 py-3 text-sm font-bold text-white">
              <LogIn size={16} /> Sign in
            </button>
          </form>
        )}

        <Link href="/" className="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-[#142f4a] hover:text-[#bd703f]">
          <ArrowLeft size={15} /> Back to website
        </Link>
      </div>
    </main>
  )
}
