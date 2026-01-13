'use client'

import { Card, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import type { ServerResource } from '@/api/types.gen'

interface ServerCardProps {
  server: ServerResource
}

export default function ServerCard({ server }: ServerCardProps) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{server.name}</CardTitle>
        <CardDescription>{server.host}</CardDescription>
      </CardHeader>
    </Card>
  )
}
