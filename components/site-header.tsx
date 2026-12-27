'use client'

import { useEffect, useRef, useState } from 'react'
import Link from 'next/link'
import { usePathname } from 'next/navigation'
import { Menu, X, Phone, Mail, HandHeart, ArrowRight, ChevronDown, LogIn } from 'lucide-react'

const navLinks = [
  { name: 'Home', href: '/' },
  { name: 'About', href: '/about' },
  { name: 'Academics', href: '/academics' },
  { name: 'Admissions', href: '/admissions' },
  { name: 'Gallery', href: '/gallery' },
  { name: 'Leadership', href: '/leadership' },
  { name: 'Contact', href: '/contact' },
]

const moreLinks = [
  { name: 'History', href: '/history' },
  { name: 'Downloads', href: '/downloads' },
  { name: 'Saint of the Day', href: '/saint-of-the-day' },
  { name: 'Support Us', href: '/support' },
]

export const schoolInfo = {
  name: 'St. Kalooli Lwanga SS Mulajje',
  phone: '+256 779 268 469',
  alternativePhone: '+256 705 400 493',
  email: 'skalssm.2013@gmail.com',
  whatsapp: '256779268469',
}

function isActive(pathname: string, href: string) {
  if (href === '/') return pathname === '/'
  return pathname === href || pathname.startsWith(`${href}/`)
}

export function SiteHeader() {
  const pathname = usePathname()
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const [moreOpen, setMoreOpen] = useState(false)
  const moreRef = useRef<HTMLDivElement>(null)
  const badgeSource = '/images/school-badge.png'
  const moreActive = moreLinks.some((link) => isActive(pathname, link.href))

  useEffect(() => {
    setMobileMenuOpen(false)
    setMoreOpen(false)
  }, [pathname])

  useEffect(() => {
    function onPointerDown(event: MouseEvent) {
      if (!moreRef.current?.contains(event.target as Node)) setMoreOpen(false)
    }
    document.addEventListener('mousedown', onPointerDown)
    return () => document.removeEventListener('mousedown', onPointerDown)
  }, [])

  return (
    <div className="sticky top-0 z-50 print:hidden">
      <div className="bg-[#0b1c2e] text-slate-200">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2 text-xs sm:px-6">
          <div className="flex min-w-0 items-center gap-4">
            <a href={`tel:${schoolInfo.phone.replace(/\s/g, '')}`} className="flex items-center gap-1.5 truncate hover:text-white">
              <Phone size={13} className="shrink-0 text-[#e7bd5f]" /> {schoolInfo.phone}
            </a>
            <a href={`mailto:${schoolInfo.email}`} className="hidden items-center gap-1.5 hover:text-white md:flex">
              <Mail size={13} className="text-[#e7bd5f]" /> {schoolInfo.email}
            </a>
          </div>
          <div className="flex shrink-0 items-center gap-3">
            <span className="rounded-full bg-[#e7bd5f]/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#e7bd5f]">
              Admissions Open 2026
            </span>
            <Link href="/support" className="hidden items-center gap-1 hover:text-white sm:flex">
              <HandHeart size={12} /> Support Us
            </Link>
            <a href="/staff-login/" className="inline-flex items-center gap-1 font-semibold text-[#e7bd5f] hover:text-white">
              <LogIn size={12} /> Staff login
            </a>
          </div>
        </div>
      </div>

      <header className="border-b border-[#e7bd5f]/25 bg-[#142f4a]/95 text-white shadow-[0_12px_40px_rgba(8,20,34,0.35)] backdrop-blur-xl">
        <div className="mx-auto flex h-[4.75rem] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
          <Link href="/" className="flex min-w-0 items-center gap-3">
            <div className="size-12 shrink-0 overflow-hidden rounded-full bg-white p-1 shadow-md ring-2 ring-[#e7bd5f]/60">
              <img src={badgeSource} alt="School Badge" className="size-full object-contain" width={48} height={48} />
            </div>
            <div className="min-w-0">
              <p className="truncate font-serif text-base font-bold leading-none tracking-tight sm:text-lg">St. Kalooli Lwanga</p>
              <p className="mt-1 text-[10px] font-bold uppercase tracking-[0.22em] text-[#e7bd5f]">SS Mulajje</p>
            </div>
          </Link>

          <nav className="hidden items-center rounded-full border border-white/10 bg-white/5 p-1 xl:flex">
            {navLinks.map((link) => {
              const active = isActive(pathname, link.href)
              return (
                <Link
                  key={link.name}
                  href={link.href}
                  className={`rounded-full px-3 py-2 text-sm font-medium transition ${
                    active ? 'bg-[#e7bd5f] text-[#142f4a] shadow-sm' : 'text-slate-100 hover:bg-white/10 hover:text-[#e7bd5f]'
                  }`}
                >
                  {link.name}
                </Link>
              )
            })}
            <div className="relative" ref={moreRef}>
              <button
                type="button"
                onClick={() => setMoreOpen((open) => !open)}
                className={`inline-flex items-center gap-1 rounded-full px-3 py-2 text-sm font-medium transition ${
                  moreActive || moreOpen ? 'bg-[#e7bd5f] text-[#142f4a]' : 'text-slate-100 hover:bg-white/10 hover:text-[#e7bd5f]'
                }`}
                aria-expanded={moreOpen}
              >
                More <ChevronDown size={14} className={`transition ${moreOpen ? 'rotate-180' : ''}`} />
              </button>
              {moreOpen && (
                <div className="absolute right-0 mt-3 w-52 overflow-hidden rounded-2xl border border-white/10 bg-[#0d2338] p-2 shadow-2xl">
                  {moreLinks.map((link) => (
                    <Link
                      key={link.name}
                      href={link.href}
                      onClick={() => setMoreOpen(false)}
                      className={`block rounded-xl px-3 py-2.5 text-sm ${
                        isActive(pathname, link.href)
                          ? 'bg-[#e7bd5f]/15 text-[#e7bd5f]'
                          : 'text-slate-100 hover:bg-white/10 hover:text-[#e7bd5f]'
                      }`}
                    >
                      {link.name}
                    </Link>
                  ))}
                </div>
              )}
            </div>
          </nav>

          <div className="hidden items-center gap-2 xl:flex">
            <a
              href="/staff-login/"
              className="inline-flex items-center gap-2 rounded-full border border-white/20 px-4 py-2.5 text-sm font-semibold text-white transition hover:border-[#e7bd5f] hover:text-[#e7bd5f]"
            >
              <LogIn size={15} /> Staff login
            </a>
            <Link
              href="/admissions/apply"
              className="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-[#c9844a] to-[#bd703f] px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-[#bd703f]/30 transition hover:brightness-110"
            >
              Apply Now <ArrowRight size={15} />
            </Link>
          </div>

          <button
            type="button"
            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
            className="rounded-full border border-white/15 p-2 text-slate-100 xl:hidden"
            aria-label="Toggle Navigation Menu"
          >
            {mobileMenuOpen ? <X size={22} /> : <Menu size={22} />}
          </button>
        </div>

        {mobileMenuOpen && (
          <div className="border-t border-white/10 bg-[#0d2338] px-4 py-4 xl:hidden">
            <div className="grid grid-cols-2 gap-2">
              {[...navLinks, ...moreLinks].map((link) => (
                <Link
                  key={link.name}
                  href={link.href}
                  onClick={() => setMobileMenuOpen(false)}
                  className={`rounded-xl px-3 py-3 text-sm font-medium ${
                    isActive(pathname, link.href) ? 'bg-[#e7bd5f] text-[#142f4a]' : 'bg-white/5 text-slate-100'
                  }`}
                >
                  {link.name}
                </Link>
              ))}
            </div>
            <a
              href="/staff-login/"
              onClick={() => setMobileMenuOpen(false)}
              className="mt-3 flex items-center justify-center gap-2 rounded-full border border-white/20 px-5 py-3 text-sm font-semibold text-white"
            >
              <LogIn size={15} /> Staff login
            </a>
            <Link
              href="/admissions/apply"
              onClick={() => setMobileMenuOpen(false)}
              className="mt-3 flex items-center justify-center gap-2 rounded-full bg-[#bd703f] px-5 py-3 text-sm font-semibold text-white"
            >
              Apply Now <ArrowRight size={15} />
            </Link>
          </div>
        )}
      </header>
    </div>
  )
}
