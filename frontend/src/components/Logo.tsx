'use client'

import { cn } from '@/lib/utils'

interface LogoProps {
  src?: string | null
  alt?: string
  name?: string
  className?: string
}

function hashString(str: string): number {
  let hash = 0
  for (let i = 0; i < str.length; i++) {
    const char = str.charCodeAt(i)
    hash = (hash << 5) - hash + char
    hash = hash & hash
  }
  return Math.abs(hash)
}

function getGradientFromName(name: string): string {
  const hash = hashString(name)

  const gradients = [
    'from-chart-1 to-chart-2',
    'from-chart-2 to-chart-3',
    'from-chart-3 to-chart-4',
    'from-chart-4 to-chart-5',
    'from-chart-5 to-chart-1',
    'from-primary to-chart-1',
    'from-warning to-chart-4',
    'from-success to-chart-2',
    'from-info to-chart-3',
  ]

  return gradients[hash % gradients.length]
}

export default function Logo({ src, alt, name = 'Project', className }: LogoProps) {
  const gradient = getGradientFromName(name)

  return (
    <div
      className={cn(
        'flex items-center justify-center size-5 rounded-full overflow-hidden',
        !src && ['bg-gradient-to-br', gradient],
        className
      )}
    >
      {src && <img src={src} alt={alt || name} className="w-full h-full object-cover" />}
    </div>
  )
}
