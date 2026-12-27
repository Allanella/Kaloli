'use client'

import { useEffect, useState } from 'react'
import Link from 'next/link'
import { ArrowLeft, Play, Sparkles, X } from 'lucide-react'
import { SiteHeader } from '@/components/site-header'
import { SiteFooter } from '@/components/site-footer'
import { FastImage } from '@/components/fast-image'
import { loadCms } from '@/lib/cms'

export default function GalleryPage() {
  const [activeTab, setActiveTab] = useState<'all' | 'mdd' | 'academics' | 'events'>('all')
  
  // State for the lightbox modal
  const [selectedMedia, setSelectedMedia] = useState<{ 
    src: string
    title: string
    description: string
    isVideo?: boolean 
    thumbnail?: string
  } | null>(null)

  // ============ FULL GALLERY DATA ============
  const defaultGallery: {
    src: string
    title: string
    category: string
    description: string
    isVideo?: boolean
    thumbnail?: string
  }[] = [
    // Agric Video + Images (Added thumbnail: agric1.jpeg)
    { 
      src: '/images/agric.mp4', 
      title: 'Agriculture in Action', 
      category: 'academics', 
      description: 'Practical agriculture skills — video', 
      isVideo: true,
      thumbnail: '/images/agric1.jpeg' 
    },
    { src: '/images/agric1.jpeg', title: 'Agriculture Practicals', category: 'academics', description: 'Students in agricultural training' },
    { src: '/images/agric2.jpeg', title: 'Farm Work', category: 'academics', description: 'Hands-on agriculture learning' },

    // Lab Video + Images (Added thumbnail: lab1.jpeg)
    { 
      src: '/images/labVid.mp4', 
      title: 'Science Lab in Action', 
      category: 'academics', 
      description: 'Students conducting science experiments — video', 
      isVideo: true,
      thumbnail: '/images/lab1.jpeg'
    },
    { src: '/images/lab1.jpeg', title: 'Science Laboratory', category: 'academics', description: 'Our modern science lab' },
    { src: '/images/lab2.jpeg', title: 'Practical Experiments', category: 'academics', description: 'Students in practical sessions' },
    { src: '/images/lab3.jpeg', title: 'Chemistry Lab', category: 'academics', description: 'Chemistry experiments in progress' },
    { src: '/images/lab4.jpeg', title: 'Biology Lab', category: 'academics', description: 'Biology practicals and study' },
    { src: '/images/lab5.jpeg', title: 'Physics Lab', category: 'academics', description: 'Physics equipment and experiments' },
    
    // Parade Images
    { src: '/images/parade1.jpeg', title: 'School Parade', category: 'events', description: 'Students on parade' },
    { src: '/images/parade2.jpeg', title: 'Parade Formation', category: 'events', description: 'Disciplined parade display' },
    { src: '/images/parade3.jpeg', title: 'Ceremonial Parade', category: 'events', description: 'School ceremonial event' },
    { src: '/images/parade4.jpeg', title: 'Parade March', category: 'events', description: 'Marching students' },
    { src: '/images/parade5.jpeg', title: 'Parade Highlights', category: 'events', description: 'Parade day highlights' },
    
    // UNEB Images
    { src: '/images/uneb 3.jpeg', title: 'UNEB Exam Session', category: 'academics', description: 'National exam preparation' },
    { src: '/images/uneb1.jpeg', title: 'UNEB Center', category: 'academics', description: 'UNEB examination center' },
    { src: '/images/uneb2.jpeg', title: 'UNEB Students', category: 'academics', description: 'Students during UNEB exams' },
    
    // MDD Series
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
    
    // School Moments
    { src: '/images/PARENTS.jpg', title: 'Parent Engagement', category: 'events', description: 'Parents meeting day' },
    { src: '/images/WhatsApp Image 2026-09-21 at 1.37.29 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
    { src: '/images/WhatsApp Image 2026-09-21 at 1.37.31 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
    { src: '/images/WhatsApp Image 2026-09-21 at 1.37.33 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
    { src: '/images/WhatsApp Image 2026-09-23 at 1.01.14 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
    { src: '/images/WhatsApp Image 2026-09-23 at 1.01.44 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
    { src: '/images/WhatsApp Image 2026-09-23 at 1.02.16 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
    { src: '/images/WhatsApp Image 2026-09-23 at 1.02.22 PM.jpeg', title: 'School Moment', category: 'events', description: 'Recent school activity' },
  ]

  const [galleryImages, setGalleryImages] = useState(defaultGallery)

  useEffect(() => {
    loadCms().then((payload) => {
      if (!payload?.gallery.length) return
      setGalleryImages(payload.gallery.map((item) => ({
        src: item.file_path.startsWith('/') ? item.file_path : `/${item.file_path}`,
        title: item.title,
        category: item.category === 'campus' ? 'events' : item.category,
        description: item.description || '',
        isVideo: item.media_type === 'video',
        thumbnail: item.file_path.startsWith('/') ? item.file_path : `/${item.file_path}`,
      })))
    })
  }, [])

  const filteredImages = activeTab === 'all' 
    ? galleryImages 
    : galleryImages.filter(img => img.category === activeTab)

  return (
    <div className="min-h-screen bg-gradient-to-br from-[#0d2338] via-[#142f4a] to-[#0d2338] text-white">
      <SiteHeader />

      {/* Hero */}
      <section className="relative overflow-hidden py-16 lg:py-20">
        <div className="absolute inset-0 opacity-[0.06] bg-[radial-gradient(#e7bd5f_1px,transparent_1px)] [background-size:24px_24px]" />
        <div className="relative max-w-4xl mx-auto px-6 text-center">
          <Link href="/" className="inline-flex items-center gap-2 text-xs text-white/60 hover:text-white transition mb-6">
            <ArrowLeft size={12} /> Back to Home
          </Link>
          <div className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 backdrop-blur-md border border-[#e7bd5f]/40 text-xs font-bold text-[#e7bd5f] mb-6">
            <Sparkles size={14} /> Photo Gallery
          </div>
          <h1 className="font-serif text-4xl sm:text-5xl font-bold leading-tight tracking-tight mb-4">
            Life at <span className="text-transparent bg-clip-text bg-gradient-to-r from-[#e7bd5f] to-[#bd703f]">St. Kalooli Lwanga</span>
          </h1>
          <p className="text-white/70 max-w-2xl mx-auto text-sm sm:text-base leading-relaxed">
            A glimpse into our vibrant school community. Explore academics, campus life, cultural events, and more.
          </p>
        </div>
      </section>

      {/* Filter Tabs */}
      <section className="max-w-7xl mx-auto px-6 pb-12">
        <div className="flex justify-center">
          <div className="inline-flex gap-2 p-1.5 bg-white/5 backdrop-blur-md rounded-xl border border-white/10 flex-wrap justify-center">
            {(['all', 'mdd', 'academics', 'events'] as const).map((tab) => (
              <button
                key={tab}
                onClick={() => setActiveTab(tab)}
                className={`px-5 py-2.5 rounded-lg text-sm font-semibold capitalize transition-all ${
                  activeTab === tab 
                    ? 'bg-[#bd703f] text-white shadow-lg' 
                    : 'text-white/70 hover:text-white hover:bg-white/5'
                }`}
              >
                {tab === 'mdd' ? 'MDD & Arts' : tab}
              </button>
            ))}
          </div>
        </div>
      </section>

      {/* Gallery Grid */}
      <section className="max-w-7xl mx-auto px-6 pb-24">
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
          {filteredImages.map((img, i) => (
            <div 
              key={i} 
              onClick={() => setSelectedMedia(img)}
              className="group cursor-pointer overflow-hidden rounded-2xl border border-white/10 bg-[#10283f] shadow-xl transition-all hover:-translate-y-1 hover:shadow-2xl"
            >
              <div className="relative aspect-[4/3] overflow-hidden bg-[#0b1c2e]">
              {img.isVideo ? (
                <div className="relative size-full">
                  <FastImage
                    src={img.thumbnail || img.src}
                    alt={img.title}
                    className="size-full object-contain object-center"
                  />
                  <div className="absolute inset-0 flex items-center justify-center bg-black/30 group-hover:bg-black/10 transition-colors">
                    <div className="size-16 rounded-full bg-[#1f9d58]/90 flex items-center justify-center shadow-xl transform group-hover:scale-110 transition-transform">
                      <Play size={28} className="text-white ml-1" fill="white" />
                    </div>
                  </div>
                </div>
              ) : (
                <FastImage
                  src={img.src}
                  alt={img.title}
                  className="size-full object-contain object-center"
                />
              )}
              </div>
              <div className="p-3">
                <p className="text-sm font-semibold text-white">{img.title}</p>
                <p className="mt-1 line-clamp-2 text-[11px] text-white/70">{img.description}</p>
              </div>
            </div>
          ))}
        </div>

        {filteredImages.length === 0 && (
          <div className="text-center py-20">
            <p className="text-white/50">No images in this category yet.</p>
          </div>
        )}
      </section>

      {/* ============ LIGHTBOX MODAL ============ */}
      {selectedMedia && (
        <div 
          className="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 backdrop-blur-md p-4 sm:p-8"
          onClick={() => setSelectedMedia(null)}
        >
          {/* Close Button */}
          <button 
            onClick={() => setSelectedMedia(null)}
            className="absolute top-6 right-6 p-3 rounded-full bg-white/10 hover:bg-white/20 text-white transition z-10"
          >
            <X size={24} />
          </button>

          {/* Media Container */}
          <div 
            className="relative max-w-5xl w-full max-h-[90vh] flex flex-col items-center justify-center"
            onClick={(e) => e.stopPropagation()} // Prevent closing when clicking the media itself
          >
            {selectedMedia.isVideo ? (
              <video 
                src={selectedMedia.src} 
                controls 
                autoPlay 
                className="max-h-[80vh] w-full rounded-xl shadow-2xl bg-black"
              >
                Your browser does not support the video tag.
              </video>
            ) : (
              <img 
                src={selectedMedia.src} 
                alt={selectedMedia.title} 
                className="max-h-[80vh] w-auto object-contain rounded-xl shadow-2xl"
              />
            )}
            
            {/* Caption */}
            <div className="mt-4 text-center">
              <h3 className="text-xl font-serif font-bold text-white">{selectedMedia.title}</h3>
              <p className="text-sm text-white/70 mt-1">{selectedMedia.description}</p>
            </div>
          </div>
        </div>
      )}

      <SiteFooter />
    </div>
  )
}