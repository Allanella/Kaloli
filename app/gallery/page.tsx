'use client'

import { useEffect, useMemo, useState } from 'react'
import Link from 'next/link'
import { ArrowLeft, ChevronLeft, ChevronRight, Pause, Play, X } from 'lucide-react'
import { SiteHeader } from '@/components/site-header'
import { SiteFooter } from '@/components/site-footer'
import { FastImage } from '@/components/fast-image'
import { loadCms } from '@/lib/cms'

type GalleryItem = {
  src: string
  title: string
  category: string
  description: string
  isVideo?: boolean
  thumbnail?: string
}

type FilterId = 'all' | 'mdd' | 'academics' | 'events' | 'videos'

const filters: { id: FilterId; label: string }[] = [
  { id: 'all', label: 'All' },
  { id: 'mdd', label: 'MDD & Arts' },
  { id: 'academics', label: 'Academics' },
  { id: 'events', label: 'Campus events' },
  { id: 'videos', label: 'Videos' },
]

const categoryLabel: Record<string, string> = {
  mdd: 'MDD & Arts',
  academics: 'Academics',
  events: 'Campus events',
}

const defaultGallery: GalleryItem[] = [
  {
    src: '/images/agric.mp4',
    title: 'Agriculture in Action',
    category: 'academics',
    description: 'Practical agriculture skills — video',
    isVideo: true,
    thumbnail: '/images/agric1.jpeg',
  },
  { src: '/images/agric1.jpeg', title: 'Agriculture Practicals', category: 'academics', description: 'Students in agricultural training' },
  { src: '/images/agric2.jpeg', title: 'Farm Work', category: 'academics', description: 'Hands-on agriculture learning' },
  {
    src: '/images/labVid.mp4',
    title: 'Science Lab in Action',
    category: 'academics',
    description: 'Students conducting science experiments — video',
    isVideo: true,
    thumbnail: '/images/lab1.jpeg',
  },
  { src: '/images/lab1.jpeg', title: 'Science Laboratory', category: 'academics', description: 'Our modern science lab' },
  { src: '/images/lab2.jpeg', title: 'Practical Experiments', category: 'academics', description: 'Students in practical sessions' },
  { src: '/images/lab3.jpeg', title: 'Chemistry Lab', category: 'academics', description: 'Chemistry experiments in progress' },
  { src: '/images/lab4.jpeg', title: 'Biology Lab', category: 'academics', description: 'Biology practicals and study' },
  { src: '/images/lab5.jpeg', title: 'Physics Lab', category: 'academics', description: 'Physics equipment and experiments' },
  { src: '/images/parade1.jpeg', title: 'School Parade', category: 'events', description: 'Students on parade' },
  { src: '/images/parade2.jpeg', title: 'Parade Formation', category: 'events', description: 'Disciplined parade display' },
  { src: '/images/parade3.jpeg', title: 'Ceremonial Parade', category: 'events', description: 'School ceremonial event' },
  { src: '/images/parade4.jpeg', title: 'Parade March', category: 'events', description: 'Marching students' },
  { src: '/images/parade5.jpeg', title: 'Parade Highlights', category: 'events', description: 'Parade day highlights' },
  { src: '/images/uneb 3.jpeg', title: 'UNEB Exam Session', category: 'academics', description: 'National exam preparation' },
  { src: '/images/uneb1.jpeg', title: 'UNEB Center', category: 'academics', description: 'UNEB examination center' },
  { src: '/images/uneb2.jpeg', title: 'UNEB Students', category: 'academics', description: 'Students during UNEB exams' },
  { src: '/images/MDD.jpg', title: 'MDD Festival', category: 'mdd', description: 'Annual Music, Dance & Drama festival' },
  { src: '/images/MDD1.jpg', title: 'Stage Performance', category: 'mdd', description: 'Students on stage' },
  { src: '/images/MDD2.jpg', title: 'MDD Performance', category: 'mdd', description: 'Cultural dance performance' },
  { src: '/images/MDD3.jpg', title: 'Traditional Dance', category: 'mdd', description: 'Traditional dance showcase' },
  { src: '/images/MDD4.jpg', title: 'Drama Act', category: 'mdd', description: 'Theatrical performance' },
  { src: '/images/MDD5.jpg', title: 'Cultural Display', category: 'mdd', description: 'Cultural exhibition' },
  { src: '/images/MDD6.jpg', title: 'Choir Performance', category: 'mdd', description: 'School choir in action' },
  { src: '/images/MDD7.jpg', title: 'Group Dance', category: 'mdd', description: 'Group dance performance' },
  { src: '/images/MDD8.jpg', title: 'MDD Festival', category: 'mdd', description: 'Festival highlights' },
  { src: '/images/MDD9.jpg', title: 'Stage Act', category: 'mdd', description: 'Dramatic stage act' },
  { src: '/images/MDD10.jpg', title: 'Musical Performance', category: 'mdd', description: 'Musical interlude' },
  { src: '/images/MDD11.jpg', title: 'Traditional Dance', category: 'mdd', description: 'Traditional dance' },
  { src: '/images/MDD12.jpg', title: 'MDD Highlights', category: 'mdd', description: 'Festival highlights' },
  { src: '/images/MDD13.jpg', title: 'Drama Performance', category: 'mdd', description: 'Drama presentation' },
  { src: '/images/MDD14.jpg', title: 'Cultural Dance', category: 'mdd', description: 'Cultural dance' },
  { src: '/images/MDD15.jpg', title: 'Finale', category: 'mdd', description: 'Grand finale' },
  { src: '/images/PARENTS.jpg', title: 'Parent Engagement', category: 'events', description: 'Parents meeting day' },
  { src: '/images/WhatsApp Image 2026-09-21 at 1.37.29 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  { src: '/images/WhatsApp Image 2026-09-21 at 1.37.31 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  { src: '/images/WhatsApp Image 2026-09-21 at 1.37.33 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  { src: '/images/WhatsApp Image 2026-09-23 at 1.01.14 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  { src: '/images/WhatsApp Image 2026-09-23 at 1.01.44 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  { src: '/images/WhatsApp Image 2026-09-23 at 1.02.16 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  { src: '/images/WhatsApp Image 2026-09-23 at 1.02.22 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
]

function matchesFilter(item: GalleryItem, filter: FilterId) {
  if (filter === 'all') return true
  if (filter === 'videos') return Boolean(item.isVideo)
  return item.category === filter
}

export default function GalleryPage() {
  const [activeFilter, setActiveFilter] = useState<FilterId>('all')
  const [galleryImages, setGalleryImages] = useState(defaultGallery)
  const [selectedIndex, setSelectedIndex] = useState<number | null>(null)
  const [touchStartX, setTouchStartX] = useState<number | null>(null)
  const [featuredIndex, setFeaturedIndex] = useState(0)
  const [featuredPaused, setFeaturedPaused] = useState(false)
  const [featuredHovered, setFeaturedHovered] = useState(false)
  const [marqueePaused, setMarqueePaused] = useState(false)
  const featuredAutoPaused = featuredPaused || featuredHovered

  useEffect(() => {
    loadCms().then((payload) => {
      if (!payload?.gallery.length) return
      setGalleryImages(payload.gallery.map((item) => ({
        src: item.file_path.startsWith('/') ? item.file_path : `/${item.file_path}`,
        title: item.title,
        category: item.category === 'campus' ? 'events' : item.category,
        description: item.description || '',
        isVideo: item.media_type === 'video',
        thumbnail: item.thumb_path
          ? (item.thumb_path.startsWith('/') ? item.thumb_path : `/${item.thumb_path}`)
          : (item.file_path.startsWith('/') ? item.file_path : `/${item.file_path}`),
      })))
    })
  }, [])

  const filteredImages = useMemo(
    () => galleryImages.filter((item) => matchesFilter(item, activeFilter)),
    [galleryImages, activeFilter],
  )

  const selectedMedia = selectedIndex === null ? null : filteredImages[selectedIndex] ?? null

  const safeFeaturedIndex = filteredImages.length === 0 ? 0 : Math.min(featuredIndex, filteredImages.length - 1)
  const featuredItem = filteredImages[safeFeaturedIndex] ?? null

  useEffect(() => {
    setSelectedIndex(null)
    setFeaturedIndex(0)
  }, [activeFilter])

  useEffect(() => {
    if (featuredIndex >= filteredImages.length) setFeaturedIndex(0)
  }, [featuredIndex, filteredImages.length])

  useEffect(() => {
    if (featuredAutoPaused || selectedIndex !== null || filteredImages.length < 2) return
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    const timer = window.setInterval(() => {
      setFeaturedIndex((index) => (index + 1) % filteredImages.length)
    }, 4200)
    return () => window.clearInterval(timer)
  }, [featuredAutoPaused, selectedIndex, filteredImages.length, activeFilter])

  useEffect(() => {
    if (selectedIndex === null) return

    function onKey(event: KeyboardEvent) {
      if (event.key === 'Escape') setSelectedIndex(null)
      if (event.key === 'ArrowRight') setSelectedIndex((index) => (index === null ? index : (index + 1) % filteredImages.length))
      if (event.key === 'ArrowLeft') setSelectedIndex((index) => (index === null ? index : (index - 1 + filteredImages.length) % filteredImages.length))
    }

    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', onKey)
    return () => {
      document.body.style.overflow = previousOverflow
      window.removeEventListener('keydown', onKey)
    }
  }, [selectedIndex, filteredImages.length])

  function showNext() {
    setSelectedIndex((index) => (index === null ? index : (index + 1) % filteredImages.length))
  }

  function showPrevious() {
    setSelectedIndex((index) => (index === null ? index : (index - 1 + filteredImages.length) % filteredImages.length))
  }

  return (
    <div className="min-h-screen bg-[#f4efe6] text-[#142f4a]">
      <SiteHeader />

      <section className="relative overflow-hidden bg-[#142f4a] text-white">
        <div className="absolute inset-0 opacity-[0.08] bg-[radial-gradient(#e7bd5f_1px,transparent_1px)] [background-size:22px_22px]" />
        <div className="relative mx-auto max-w-7xl px-6 py-12 lg:py-16">
          <Link href="/" className="inline-flex items-center gap-2 text-xs text-white/65 transition hover:text-white">
            <ArrowLeft size={12} /> Back to Home
          </Link>
          <p className="mt-6 text-xs font-bold uppercase tracking-[0.24em] text-[#e7bd5f]">Photo Gallery</p>
          <div className="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
              <h1 className="font-serif text-4xl font-bold tracking-tight sm:text-5xl">Life at St. Kalooli Lwanga</h1>
              <p className="mt-3 max-w-2xl text-sm leading-7 text-white/75 sm:text-base">
                The gallery plays automatically. Hover to pause, use the arrows anytime, or tap a photo to open it full size.
              </p>
            </div>
            <p className="rounded-full border border-white/15 bg-white/10 px-4 py-2 text-sm font-semibold text-[#e7bd5f]">
              {galleryImages.length} photos and videos
            </p>
          </div>
        </div>
      </section>

      <section className="sticky top-[7.4rem] z-30 border-b border-[#142f4a]/10 bg-[#f4efe6]/95 backdrop-blur-md">
        <div className="mx-auto flex max-w-7xl flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex gap-2 overflow-x-auto pb-1">
            {filters.map((filter) => {
              const count = galleryImages.filter((item) => matchesFilter(item, filter.id)).length
              const active = activeFilter === filter.id
              return (
                <button
                  key={filter.id}
                  type="button"
                  onClick={() => setActiveFilter(filter.id)}
                  className={`shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition ${
                    active
                      ? 'bg-[#142f4a] text-white shadow-md'
                      : 'bg-white text-[#142f4a] ring-1 ring-[#142f4a]/10 hover:bg-[#142f4a]/5'
                  }`}
                >
                  {filter.label}
                  <span className={`ml-2 text-xs ${active ? 'text-[#e7bd5f]' : 'text-slate-400'}`}>{count}</span>
                </button>
              )
            })}
          </div>
          <p className="text-sm text-slate-500">
            Showing {filteredImages.length} {filteredImages.length === 1 ? 'item' : 'items'}
          </p>
        </div>
      </section>

      {featuredItem && (
        <section className="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
          <div
            className="overflow-hidden rounded-[2rem] bg-white shadow-xl ring-1 ring-[#142f4a]/8 md:grid md:grid-cols-[1.15fr_0.85fr]"
            onMouseEnter={() => {
              if (window.matchMedia('(hover: hover)').matches) setFeaturedHovered(true)
            }}
            onMouseLeave={() => setFeaturedHovered(false)}
          >
            <div className="relative aspect-[16/10] overflow-hidden bg-[#10283f] md:aspect-auto md:min-h-[380px]">
              <button
                key={`${featuredItem.src}-${featuredIndex}`}
                type="button"
                onClick={() => setSelectedIndex(safeFeaturedIndex)}
                className="animate-slide-fade absolute inset-0"
                aria-label={`Open ${featuredItem.title}`}
              >
                <FastImage
                  src={featuredItem.isVideo ? (featuredItem.thumbnail || featuredItem.src) : featuredItem.src}
                  alt={featuredItem.title}
                  className="size-full object-cover"
                  priority
                />
                {featuredItem.isVideo && (
                  <span className="absolute inset-0 flex items-center justify-center bg-black/25">
                    <span className="flex size-14 items-center justify-center rounded-full bg-[#1f9d58] text-white shadow-lg">
                      <Play size={22} className="ml-0.5" fill="white" />
                    </span>
                  </span>
                )}
              </button>
              <button
                type="button"
                onClick={() => setFeaturedIndex((index) => (index - 1 + filteredImages.length) % filteredImages.length)}
                className="absolute left-3 top-1/2 z-10 -translate-y-1/2 rounded-full bg-white/90 p-2.5 text-[#142f4a] shadow-md transition hover:bg-white"
                aria-label="Previous featured photo"
              >
                <ChevronLeft size={20} />
              </button>
              <button
                type="button"
                onClick={() => setFeaturedIndex((index) => (index + 1) % filteredImages.length)}
                className="absolute right-3 top-1/2 z-10 -translate-y-1/2 rounded-full bg-white/90 p-2.5 text-[#142f4a] shadow-md transition hover:bg-white"
                aria-label="Next featured photo"
              >
                <ChevronRight size={20} />
              </button>
            </div>
            <div key={`caption-${featuredItem.src}-${featuredIndex}`} className="animate-slide-fade flex flex-col justify-center p-6 sm:p-8">
              <p className="text-xs font-bold uppercase tracking-[0.18em] text-[#bd703f]">
                {(featuredItem.isVideo ? 'Video' : (categoryLabel[featuredItem.category] || 'Campus'))} · {safeFeaturedIndex + 1} / {filteredImages.length}
              </p>
              <h2 className="mt-4 font-serif text-2xl font-semibold leading-tight text-[#142f4a] sm:text-3xl">{featuredItem.title}</h2>
              <p className="mt-4 text-sm leading-7 text-slate-500">{featuredItem.description}</p>
              <div className="mt-6 flex flex-wrap items-center gap-3">
                <button
                  type="button"
                  onClick={() => setSelectedIndex(safeFeaturedIndex)}
                  className="rounded-full bg-[#142f4a] px-5 py-2.5 text-sm font-semibold text-white"
                >
                  Open photo
                </button>
                <button
                  type="button"
                  onClick={() => setFeaturedPaused((paused) => !paused)}
                  className="inline-flex items-center gap-2 rounded-full border border-[#142f4a]/15 px-4 py-2.5 text-sm font-semibold text-[#142f4a]"
                >
                  {featuredPaused ? <Play size={14} /> : <Pause size={14} />}
                  {featuredPaused ? 'Play' : 'Pause'}
                </button>
              </div>
              <div className="mt-6 h-1 overflow-hidden rounded-full bg-[#142f4a]/10">
                <div
                  key={`progress-${featuredIndex}-${featuredAutoPaused}`}
                  className={`h-full rounded-full bg-[#e7bd5f] ${featuredAutoPaused ? 'w-1/3' : 'gallery-progress w-full'}`}
                />
              </div>
            </div>
          </div>
        </section>
      )}

      {filteredImages.length > 0 && (
        <section className="mt-8 overflow-hidden py-2">
          <p className="mb-3 px-6 text-center text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">
            Campus · Lessons · MDD · Events — hover to pause
          </p>
          <div
            className={`gallery-marquee flex w-max gap-3 px-3 ${marqueePaused ? 'is-paused' : ''}`}
            onMouseEnter={() => setMarqueePaused(true)}
            onMouseLeave={() => setMarqueePaused(false)}
          >
            {[...filteredImages, ...filteredImages].map((item, index) => (
              <button
                key={`${item.src}-marquee-${index}`}
                type="button"
                onClick={() => setSelectedIndex(index % filteredImages.length)}
                className="relative h-28 w-40 shrink-0 overflow-hidden rounded-2xl shadow-md sm:h-36 sm:w-52"
              >
                <FastImage
                  src={item.isVideo ? (item.thumbnail || item.src) : item.src}
                  alt={item.title}
                  className="size-full object-cover"
                  thumb
                />
                <span className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent px-2 py-2 text-left text-[11px] font-semibold text-white">
                  {item.title}
                </span>
              </button>
            ))}
          </div>
        </section>
      )}

      <section className="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10">
        {filteredImages.length === 0 ? (
          <div className="rounded-3xl bg-white px-6 py-20 text-center shadow-sm">
            <p className="font-serif text-2xl">No photos in this collection yet.</p>
            <button type="button" onClick={() => setActiveFilter('all')} className="mt-4 text-sm font-semibold text-[#bd703f]">
              Show all photos
            </button>
          </div>
        ) : (
          <div className="columns-2 gap-3 sm:columns-3 sm:gap-4 xl:columns-4">
            {filteredImages.map((item, index) => (
              <button
                key={`${item.src}-${index}`}
                type="button"
                onClick={() => setSelectedIndex(index)}
                className="group mb-3 block w-full break-inside-avoid overflow-hidden rounded-2xl bg-white text-left shadow-sm ring-1 ring-[#142f4a]/8 transition hover:-translate-y-0.5 hover:shadow-xl sm:mb-4"
              >
                <div className="relative overflow-hidden bg-[#e8e0d4]">
                  <FastImage
                    src={item.isVideo ? (item.thumbnail || item.src) : item.src}
                    alt={item.title}
                    className="h-auto w-full object-cover transition duration-500 group-hover:scale-[1.03]"
                    priority={index < 4}
                  />
                  {item.isVideo && (
                    <span className="absolute inset-0 flex items-center justify-center bg-black/25">
                      <span className="flex size-12 items-center justify-center rounded-full bg-[#1f9d58] text-white shadow-lg">
                        <Play size={20} className="ml-0.5" fill="white" />
                      </span>
                    </span>
                  )}
                </div>
                <div className="px-3 py-3">
                  <p className="text-[10px] font-bold uppercase tracking-[0.16em] text-[#bd703f]">
                    {item.isVideo ? 'Video' : (categoryLabel[item.category] || 'Campus')}
                  </p>
                  <p className="mt-1 text-sm font-semibold text-[#142f4a]">{item.title}</p>
                  <p className="mt-0.5 line-clamp-2 text-xs text-slate-500">{item.description}</p>
                </div>
              </button>
            ))}
          </div>
        )}
      </section>

      {selectedMedia && selectedIndex !== null && (
        <div
          className="fixed inset-0 z-[100] flex flex-col bg-[#07131f]/95 text-white"
          onClick={() => setSelectedIndex(null)}
          onTouchStart={(event) => setTouchStartX(event.changedTouches[0]?.clientX ?? null)}
          onTouchEnd={(event) => {
            if (touchStartX === null) return
            const delta = event.changedTouches[0].clientX - touchStartX
            if (delta > 50) showPrevious()
            if (delta < -50) showNext()
            setTouchStartX(null)
          }}
        >
          <div className="flex items-center justify-between gap-3 px-4 py-4 sm:px-6" onClick={(event) => event.stopPropagation()}>
            <div>
              <p className="text-xs font-bold uppercase tracking-[0.18em] text-[#e7bd5f]">
                {selectedIndex + 1} / {filteredImages.length}
              </p>
              <h2 className="font-serif text-xl sm:text-2xl">{selectedMedia.title}</h2>
            </div>
            <button
              type="button"
              onClick={() => setSelectedIndex(null)}
              className="rounded-full bg-white/10 p-3 transition hover:bg-white/20"
              aria-label="Close gallery"
            >
              <X size={22} />
            </button>
          </div>

          <div className="relative flex min-h-0 flex-1 items-center justify-center px-12 sm:px-20" onClick={(event) => event.stopPropagation()}>
            <button
              type="button"
              onClick={showPrevious}
              className="absolute left-2 rounded-full bg-white/10 p-3 transition hover:bg-white/20 sm:left-5"
              aria-label="Previous photo"
            >
              <ChevronLeft size={24} />
            </button>

            {selectedMedia.isVideo ? (
              <video src={selectedMedia.src} controls autoPlay className="max-h-[68vh] w-full max-w-5xl rounded-2xl bg-black shadow-2xl">
                Your browser does not support the video tag.
              </video>
            ) : (
              <img
                src={selectedMedia.src}
                alt={selectedMedia.title}
                className="max-h-[68vh] w-auto max-w-full rounded-2xl object-contain shadow-2xl"
              />
            )}

            <button
              type="button"
              onClick={showNext}
              className="absolute right-2 rounded-full bg-white/10 p-3 transition hover:bg-white/20 sm:right-5"
              aria-label="Next photo"
            >
              <ChevronRight size={24} />
            </button>
          </div>

          <div className="px-4 pb-5 pt-3 sm:px-6" onClick={(event) => event.stopPropagation()}>
            <p className="mb-3 text-center text-sm text-white/70">{selectedMedia.description}</p>
            <div className="mx-auto flex max-w-5xl gap-2 overflow-x-auto pb-1">
              {filteredImages.map((item, index) => (
                <button
                  key={`${item.src}-thumb-${index}`}
                  type="button"
                  onClick={() => setSelectedIndex(index)}
                  className={`relative h-16 w-20 shrink-0 overflow-hidden rounded-lg ring-2 transition ${
                    index === selectedIndex ? 'ring-[#e7bd5f]' : 'ring-transparent opacity-70 hover:opacity-100'
                  }`}
                  aria-label={`Open ${item.title}`}
                >
                  <FastImage
                    src={item.isVideo ? (item.thumbnail || item.src) : item.src}
                    alt=""
                    className="size-full object-cover"
                    thumb
                  />
                </button>
              ))}
            </div>
          </div>
        </div>
      )}

      <SiteFooter />
    </div>
  )
}
