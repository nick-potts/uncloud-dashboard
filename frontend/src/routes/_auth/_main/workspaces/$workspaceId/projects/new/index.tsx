import { createFileRoute, } from "@tanstack/react-router";
import { ArrowRight } from "lucide-react";
import { useTransition } from "react";
import { CommandInput, CommandItem } from "@/components/ui/command";
import { toast } from "sonner";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/projects/new/",
)({
  component: RouteComponent,
});

function RouteComponent() {
  const { db } = Route.useRouteContext();
  const { workspaceId } = Route.useParams();
  const nav = Route.useNavigate();
  const [isPending, startTransition] = useTransition();

  const createProject = () => {
    startTransition(async () => {
      const tnx = db.actions.createProject(workspaceId);
      try {
        const project = (await tnx.isPersisted.promise).mutations[0].modified;

        // TODO: enforce default environment
        await nav({
          to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
          params: {
            workspaceId: workspaceId,
            projectId: project.id,
            environmentId: project.default_environment_id!,
          },
        });
      } catch (e) {
        console.log(e);
        toast.error("Failed to create project");
      }
    });
  };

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
      <Route.Link to="./template">
        <CommandItem>
          Template
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <Route.Link to="./image">
        <CommandItem>
          Docker Image
          <ArrowRight />
        </CommandItem>
      </Route.Link>
      <CommandItem onSelect={createProject} disabled={isPending}>
        Empty Project
      </CommandItem>
    </>
  );
}
