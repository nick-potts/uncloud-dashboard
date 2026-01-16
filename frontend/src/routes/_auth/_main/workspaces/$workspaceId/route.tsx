import Header from '@/components/Header'
import { createFileRoute, Outlet, notFound } from '@tanstack/react-router'
import { workspacesIndexOptions } from '@/api/@tanstack/react-query.gen'
import {setSelectedWorkspace} from "@/data/workspace-cookie.ts";


export const Route = createFileRoute('/_auth/_main/workspaces/$workspaceId')({
  component: WorkspaceLayout,
  loader: async ({ params, context: { queryClient }, cause }) => {
    const workspaces = await queryClient.ensureQueryData(workspacesIndexOptions())

    const workspace = workspaces.find(w => w.id === params.workspaceId)
    if (!workspace) {
      throw notFound({})
    }

    if (cause === 'enter') {
    await setSelectedWorkspace(params.workspaceId, queryClient, '$workspaceId/route:loader')
    }
  }
})

function WorkspaceLayout() {
  return (
    <div className="min-h-screen py-4 px-8 max-w-5xl mx-auto min-w-0 w-full flex flex-col gap-6">
      <Header />
      <Outlet/>
    </div>
  )
}
