import { createFileRoute } from '@tanstack/react-router'
import { workspacesServersIndexOptions } from '@/api/@tanstack/react-query.gen'
import { useSuspenseQuery } from '@tanstack/react-query'
import ServerCard from './-components/ServerCard'

export const Route = createFileRoute('/_auth/_main/workspaces/$workspaceId/_main/servers/')({
  component: ServersPage,
  loader: async ({ params, context: { queryClient } }) => {
    await queryClient.ensureQueryData(
      workspacesServersIndexOptions({
        path: { workspace: Number(params.workspaceId) },
      })
    );
  }
})

function ServersPage() {
  const { workspaceId } = Route.useParams()

  const { data: servers } = useSuspenseQuery(workspacesServersIndexOptions({
    path: { workspace: Number(workspaceId) }
  }))

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      {servers.map((server) => (
        <ServerCard key={server.id} server={server} />
      ))}
    </div>
  )
}
