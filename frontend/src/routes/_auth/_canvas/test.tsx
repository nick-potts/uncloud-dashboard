import { createFileRoute } from '@tanstack/react-router'

export const Route = createFileRoute('/_auth/_canvas/test')({
  component: RouteComponent,
})

function RouteComponent() {
  return <div>Hello "/_canvas/test"!</div>
}
