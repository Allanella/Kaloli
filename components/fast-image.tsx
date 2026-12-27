import { thumbSrc, webpSrc } from '@/lib/images'

type FastImageProps = {
  src: string
  alt: string
  className?: string
  thumb?: boolean
  priority?: boolean
}

export function FastImage({ src, alt, className, thumb = false, priority = false }: FastImageProps) {
  const display = thumb ? thumbSrc(src) : src
  return (
    <picture>
      {!thumb && <source srcSet={webpSrc(src)} type="image/webp" />}
      <img
        src={display}
        alt={alt}
        className={className}
        loading={priority ? 'eager' : 'lazy'}
        decoding="async"
        fetchPriority={priority ? 'high' : 'low'}
      />
    </picture>
  )
}
