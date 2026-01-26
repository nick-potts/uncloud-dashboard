import { formOptions } from "@tanstack/react-form";
import { useLiveSuspenseQuery } from "@tanstack/react-db";
import { createFileRoute, Link } from "@tanstack/react-router";
import { eq } from "@tanstack/react-db";
import { ServerIcon } from "lucide-react";
import { z } from "zod";
import { CardGrid } from "@/components/CardGrid";
import { EmptyState } from "@/components/EmptyState";
import { SkeletonGrid } from "@/components/SkeletonCard";
import { useAppForm, withForm } from "@/components/form";
import { submitAction } from "@/lib/submit-action";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import type { ProvisioningData } from "@/db/actions/createProvisioning";
import { zCreateProvisioningData } from "@/api/zod.gen";
import ServerCard from "./-components/ServerCard";

const serverSearchSchema = z.object({
  new: z.boolean().optional().catch(false),
});

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/_main/servers/",
)({
  validateSearch: serverSearchSchema,
  component: ServersPage,
  pendingComponent: PendingComponent,
});

function PendingComponent() {
  return (
    <CardGrid>
      <SkeletonGrid count={3} />
    </CardGrid>
  );
}

const provisioningFormOpts = formOptions({
  defaultValues: {
    host: "",
    ssh_key_id: "",
    ssh_user: "root",
  } as ProvisioningData,
});

const AddServerDialogForm = withForm({
  ...provisioningFormOpts,
  props: {
    sshKeyOptions: [] as { value: string; label: string }[],
  },
  render: function Render({ form, sshKeyOptions }) {
    return (
      <>
        <form.AppField name="host">
          {(field) => (
            <field.TextField
              label="Host"
              placeholder="192.168.1.100 or server.example.com"
            />
          )}
        </form.AppField>

        <form.AppField name="ssh_key_id">
          {(field) => (
            <field.SelectField
              label="SSH Key"
              options={sshKeyOptions}
              placeholder="Select an SSH key"
            />
          )}
        </form.AppField>

        <form.AppField name="ssh_user">
          {(field) => <field.TextField label="SSH User" placeholder="root" />}
        </form.AppField>

        <DialogFooter>
          <form.AppForm>
            <form.SubmitButton>Add Server</form.SubmitButton>
          </form.AppForm>
        </DialogFooter>
      </>
    );
  },
});

function ServersPage() {
  const { workspaceId } = Route.useParams();
  const { db } = Route.useRouteContext();
  const { new: dialogOpen } = Route.useSearch();
  const navigate = Route.useNavigate();

  const setDialogOpen = (open: boolean) => {
    navigate({
      search: open ? { new: true } : undefined,
    });
  };

  const { data: servers = [] } = useLiveSuspenseQuery(
    (q) => q.from({ server: db.servers }),
    [],
  );

  const { data: sshKeys = [] } = useLiveSuspenseQuery(
    (q) =>
      q
        .from({ sshKey: db.sshKeys })
        .where(({ sshKey }) => eq(sshKey.workspace_id, workspaceId)),
    [workspaceId],
  );

  const form = useAppForm({
    ...provisioningFormOpts,
    validators: {
      onDynamic: zCreateProvisioningData.shape.body,
    },
    onSubmit: async ({ value }) => {
      const result = await submitAction(
        () =>
          db.actions.createProvisioning({
            path: { workspace: workspaceId },
            body: value,
          }),
        form,
      );
      if (result.success) {
        form.reset();
        navigate({
          to: "/workspaces/$workspaceId/provisionings/$provisioningId",
          params: { workspaceId, provisioningId: result.data.id },
        });
      }
    },
  });

  const sshKeyOptions = sshKeys.map((key) => ({
    value: key.id,
    label: key.name,
  }));

  return (
    <>
      {servers.length === 0 ? (
        <EmptyState
          icon={<ServerIcon className="size-12" />}
          title="No Servers"
          description="Add a server to start provisioning your infrastructure."
          actionLabel="Add Server"
          onAction={() => setDialogOpen(true)}
        />
      ) : (
        <CardGrid>
          {servers.map((server) => (
            <Link
              key={server.id}
              to="/workspaces/$workspaceId/servers/$serverId"
              params={{ workspaceId, serverId: server.id }}
            >
              <ServerCard server={server} />
            </Link>
          ))}
        </CardGrid>
      )}

      <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
        <DialogContent className="sm:max-w-[425px]">
          <DialogHeader>
            <DialogTitle>Add Server</DialogTitle>
            <DialogDescription>
              Provision a new server using SSH.
            </DialogDescription>
          </DialogHeader>
          <AddServerDialogForm form={form} sshKeyOptions={sshKeyOptions} />
        </DialogContent>
      </Dialog>
    </>
  );
}
