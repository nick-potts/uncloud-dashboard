import { createFileRoute } from '@tanstack/react-router'

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId/metrics',
)({
  component: RouteComponent,
})

function RouteComponent() {
  return (
    <div>
      <p>Metrics content goes here</p>
    </div>
  )
}
