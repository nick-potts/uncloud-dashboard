import { createFileRoute } from '@tanstack/react-router'

export const Route = createFileRoute('/_auth/_main/workspaces/new')({
  component: RouteComponent,
})

function RouteComponent() {
  return <div>Hello "/_auth/_main/workspaces/create"!</div>
}
