import { Button } from '@/components/ui/button'
import { createFileRoute, Link } from '@tanstack/react-router'

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId/',
)({
  component: RouteComponent,
})

function RouteComponent() {
  return (
    <div>
      <p>Deployments content goes here</p>
      <Link to="/projects/$projectId/services/$serviceId/deployments" search={(prev) => prev} params={{
        projectId: Route.useParams().projectId,
        serviceId: Route.useParams().serviceId
      }}>
        <Button>Deployments</Button>
      </Link>
    </div>
  )
}
