import { createFileRoute } from '@tanstack/react-router'

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId/settings',
)({
  component: RouteComponent,
})

function RouteComponent() {
  return (
    <div>
      <p>Settings content goes here</p>
    </div>
  )
}
