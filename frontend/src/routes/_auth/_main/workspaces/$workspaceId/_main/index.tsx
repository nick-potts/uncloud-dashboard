import { createFileRoute, Link } from '@tanstack/react-router'
import { workspacesProjectsIndexOptions } from '@/api/@tanstack/react-query.gen'
import { useSuspenseQuery } from '@tanstack/react-query'
import { Card, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'

export const Route = createFileRoute('/_auth/_main/workspaces/$workspaceId/_main/')({
  component: ProjectsPage,
  loader: async ({ params, context: { queryClient } }) => {
    await queryClient.ensureQueryData(
      workspacesProjectsIndexOptions({
        path: { workspace: Number(params.workspaceId) },
      })
    );
  }
})

function ProjectsPage() {
  const { workspaceId } = Route.useParams()

  const { data: projects } = useSuspenseQuery(workspacesProjectsIndexOptions({
    path: { workspace: Number(workspaceId) }
  }))

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      {projects.map((project) => (
        <Link
          key={project.id}
          to="/projects/$projectId"
          params={{ projectId: project.id }}
        >
          <Card>
            <CardHeader>
              <CardTitle>{project.name}</CardTitle>
              <CardDescription>
                {project.environments.length} {project.environments.length === 1 ? 'environment' : 'environments'}
              </CardDescription>
            </CardHeader>
          </Card>
        </Link>
      ))}
    </div>
  )
}
