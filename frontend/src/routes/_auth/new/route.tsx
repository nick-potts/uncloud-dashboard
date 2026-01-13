import { Command, CommandList } from '@/components/ui/command';
import { createFileRoute, Outlet } from '@tanstack/react-router'
import z from 'zod';

const workspaceSchema = () =>
  z.object({
    workspaceId: z.string().optional().catch(undefined),
  });

export const Route = createFileRoute("/_auth/new")({
  validateSearch: workspaceSchema(),
  component: RouteComponent,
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
