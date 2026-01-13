import { projectsStoreMutation, workspacesProjectsIndexOptions } from '@/api/@tanstack/react-query.gen';
import { CommandInput, CommandItem } from '@/components/ui/command';
import { useMutation } from '@tanstack/react-query';
import { createFileRoute } from '@tanstack/react-router'
import { ArrowRight } from 'lucide-react';


export const Route = createFileRoute('/_auth/new/')({
  component: RouteComponent,
})

function RouteComponent() {
  const mutation = useMutation(projectsStoreMutation())
  const {queryClient} = Route.useRouteContext();
  const workspaceId = Route.useSearch().workspaceId;
  console.log(workspaceId)
  const nav = Route.useNavigate();

  async function createProject() {
    console.log(workspaceId)
    const res = await mutation.mutateAsync({
      body: {
        workspace_id: workspaceId 
      }
    })
    await queryClient.invalidateQueries(workspacesProjectsIndexOptions({
      path: { workspace: Number(workspaceId) }
    }))
    await nav({
      to: '/projects/$projectId',
      params: { projectId: res.id.toString() }
    })
  }

  return (
    <>
      <CommandInput placeholder="What would you like to deploy today?" />
      <Route.Link to="/new/git" search={(prev) => prev}>
        <CommandItem>
          GitHub Repository
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="/new/database" search={(prev) => prev}>
        <CommandItem>
          Database
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="/new/template" search={(prev) => prev}>
        <CommandItem>
          Template
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="/new/image" search={(prev) => prev}>
        <CommandItem>
          Docker Image
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <CommandItem onSelect={createProject} disabled={mutation.isPending}>Empty Project</CommandItem>
    </>
  );
}
