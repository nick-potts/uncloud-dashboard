import {
    projectsStoreMutation,
    workspacesIndexOptions,
    workspacesProjectsIndexOptions
} from '@/api/@tanstack/react-query.gen.ts';
import { CommandInput, CommandItem } from '@/components/ui/command.tsx';
import { useMutation } from '@tanstack/react-query';
import {createFileRoute, useRouter} from '@tanstack/react-router'
import { ArrowRight } from 'lucide-react';


export const Route = createFileRoute('/_auth/new/')({
  component: RouteComponent,
})

function RouteComponent() {
  const mutation = useMutation(projectsStoreMutation())
  const {queryClient} = Route.useRouteContext();
  const {workspaceId} = Route.useSearch();
  const nav = Route.useNavigate();
  const router = useRouter();

  async function createProject() {
    const res = await mutation.mutateAsync({
      body: {
        workspace_id: workspaceId?.toString()
      }
    })
    await queryClient.invalidateQueries(workspacesProjectsIndexOptions({
      path: { workspace: Number(workspaceId) }
    }))
      await queryClient.invalidateQueries(workspacesIndexOptions())
      await router.invalidate();
    await nav({
      to: '/projects/$projectId',
      params: { projectId: res.id.toString() }
    })
  }

  return (
    <>
      <CommandInput placeholder="What would you like to deploy today?" />
      <Route.Link to="./git">
        <CommandItem>
          GitHub Repository
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="./database">
        <CommandItem>
          Database
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="./template" >
        <CommandItem>
          Template
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="./image" >
        <CommandItem>
          Docker Image
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <CommandItem onSelect={createProject} disabled={mutation.isPending}>Empty Project</CommandItem>
    </>
  );
}
