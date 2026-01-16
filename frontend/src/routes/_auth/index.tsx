import { workspacesIndexOptions } from '@/api/@tanstack/react-query.gen'
import { selectedWorkspaceQueryOptions, setSelectedWorkspace } from '@/data/workspace-cookie'
import { createFileRoute, redirect } from '@tanstack/react-router'

export const Route = createFileRoute('/_auth/')({
    preload: false,
  loader: async ({context: { queryClient}}) => {
        console.log('loading')
    const workspaces = await queryClient.fetchQuery(workspacesIndexOptions())

    if (!workspaces) {
        throw new Error('No workspaces found')
    }


    if (workspaces.length === 0) {
        await setSelectedWorkspace(undefined, queryClient, '_auth/index:no-workspaces')
        throw redirect({
            to: '/new',
        })
    }

    // Try to get the last selected workspace from cookie (cached)
    const lastSelectedWorkspaceId = await queryClient.ensureQueryData(selectedWorkspaceQueryOptions())

      console.log('got last selected', lastSelectedWorkspaceId, 'available:', workspaces.map(w => w.id))

    // Check if the last selected workspace still exists (compare as strings since cookie stores string)
    const selectedWorkspace = lastSelectedWorkspaceId
      ? workspaces.find(w => String(w.id) === String(lastSelectedWorkspaceId))
      : null

    console.log('selectedWorkspace found?', selectedWorkspace?.id, 'fallback to:', workspaces[0]?.id)

    // Use last selected workspace if it exists, otherwise use first workspace
    const workspaceToUse = selectedWorkspace || workspaces[0]


    throw redirect({
        to: '/workspaces/$workspaceId',
        params : { workspaceId: workspaceToUse.id.toString() }
    })
  }
})