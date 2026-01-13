import { workspacesIndexOptions } from '@/api/@tanstack/react-query.gen'
import { getLastSelectedWorkspace, setLastSelectedWorkspace } from '@/data/workspace-cookie'
import { createFileRoute, redirect } from '@tanstack/react-router'

export const Route = createFileRoute('/_auth/')({
  loader: async ({context: { queryClient}}) => {
    const workspaces = await queryClient.ensureQueryData(workspacesIndexOptions())

    if (!workspaces) {
        throw new Error('No workspaces found')
    }


    if (workspaces.length === 0) {
        throw redirect({
            to: '/new'
        })
    }

    // Try to get the last selected workspace from cookie
    const lastSelectedWorkspaceId = await getLastSelectedWorkspace()

    // Check if the last selected workspace still exists
    const selectedWorkspace = lastSelectedWorkspaceId
      ? workspaces.find(w => w.id === lastSelectedWorkspaceId)
      : null

    // Use last selected workspace if it exists, otherwise use first workspace
    const workspaceToUse = selectedWorkspace || workspaces[0]

    // Update cookie if we're using a different workspace
    if (!selectedWorkspace) {
      await setLastSelectedWorkspace({ data: workspaceToUse.id })
    }

    throw redirect({
        to: '/workspaces/$workspaceId',
        params : { workspaceId: workspaceToUse.id.toString() }
    })
  }
})