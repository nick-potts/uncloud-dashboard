import { createFileRoute } from '@tanstack/react-router'

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId/variables',
)({
  component: RouteComponent,
})

function RouteComponent() {
  return (
    <div>
      <p>Variables content goes here</p>
    </div>
  )
}
