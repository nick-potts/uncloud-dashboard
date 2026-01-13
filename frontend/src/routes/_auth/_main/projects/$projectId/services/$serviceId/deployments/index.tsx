import { createFileRoute } from '@tanstack/react-router'

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId/deployments/',
)({
  component: RouteComponent,
})

function RouteComponent() {
  return (
    <div>
      Hello "/_auth/_main/projects/$projectId/services/$serviceId/deployments/"!
    </div>
  )
}
