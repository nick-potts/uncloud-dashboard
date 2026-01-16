import { Command, CommandList } from '@/components/ui/command.tsx';
import {createFileRoute, Outlet, redirect} from '@tanstack/react-router'
import z from 'zod';
import {selectedWorkspaceQueryOptions} from "@/data/workspace-cookie.ts";

const workspaceSchema = () =>
  z.object({
      workspaceId: z.coerce.number().optional().catch(undefined),
      create: z.boolean().optional().catch(undefined)
  });

export const Route = createFileRoute("/_auth/new")({
  validateSearch: workspaceSchema(),
  component: RouteComponent,
    loaderDeps: ({search}) => search,
    loader: async ({deps: search, context: { queryClient }}) => {
      if (!search.workspaceId && !search.create) {
          const workspaceId = await queryClient.ensureQueryData(selectedWorkspaceQueryOptions());
          if (workspaceId) {
          throw redirect({
              to: '.',
              search: {workspaceId, create: false}
          })
          }
      }
    }
});

function RouteComponent() {

return (
    <div>
      <p>New project</p>
      <p>Let's deploy your first service to production</p>

<Command className='max-w-xs mx-auto'>
  <CommandList>
    <Outlet/>
  </CommandList>
</Command>
    </div>)
}
