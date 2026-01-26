import { eq, useLiveSuspenseQuery } from "@tanstack/react-db";
import { createFileRoute } from "@tanstack/react-router";
import { KeyRound, PlusIcon, Trash2Icon } from "lucide-react";
import { useState } from "react";
import type { SshKeyResource } from "@/api/types.gen";
import { useAppForm } from "@/components/form";
import { submitAction } from "@/lib/submit-action";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { ConfirmDeleteDialog } from "@/components/ui/confirm-delete-dialog";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import {
  Empty,
  EmptyDescription,
  EmptyHeader,
  EmptyMedia,
  EmptyTitle,
} from "@/components/ui/empty";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { zCreateSshKeyData } from "@/api/zod.gen";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/_main/settings/ssh-keys",
)({
  component: SshKeysPage,
});

function SshKeysPage() {
  const { workspaceId } = Route.useParams();
  const { db } = Route.useRouteContext();
  const [dialogOpen, setDialogOpen] = useState(false);
  const [keyToDelete, setKeyToDelete] = useState<SshKeyResource | null>(null);

  const { data: sshKeys = [] } = useLiveSuspenseQuery(
    (q) =>
      q
        .from({ sshKey: db.sshKeys })
        .where(({ sshKey }) => eq(sshKey.workspace_id, Number(workspaceId))),
    [workspaceId],
  );

  const handleDelete = () => {
    if (!keyToDelete) return;
    // Optimistic delete - item removed immediately, rolls back on error
    db.sshKeys.delete(keyToDelete.id);
    setKeyToDelete(null);
  };

  const form = useAppForm({
    defaultValues: {
      name: "",
      public_key: "",
      private_key: "",
    },
    validators: {
      // onDynamic: zCreateSshKeyData.shape.body,
    },
    onSubmit: async ({ value }) => {
      const result = await submitAction(
        () => db.actions.createSshKey({
          path: { workspace: Number(workspaceId) },
          body: value,
        }),
        form
      );
      if (result.success) {
        setDialogOpen(false);
        form.reset();
      }
    },
  });

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-semibold">SSH Keys</h1>
          <p className="text-muted-foreground text-sm">
            Manage SSH keys for server provisioning
          </p>
        </div>
        <Button onClick={() => setDialogOpen(true)}>
          <PlusIcon className="size-4" />
          Add SSH Key
        </Button>
      </div>

      {sshKeys.length === 0 ? (
        <Card>
          <CardContent className="py-12">
            <Empty>
              <EmptyMedia>
                <KeyRound className="size-12" />
              </EmptyMedia>
              <EmptyHeader>
                <EmptyTitle>No SSH Keys</EmptyTitle>
                <EmptyDescription>
                  Add an SSH key to provision servers in your workspace.
                </EmptyDescription>
              </EmptyHeader>
              <Button onClick={() => setDialogOpen(true)}>
                <PlusIcon className="size-4" />
                Add SSH Key
              </Button>
            </Empty>
          </CardContent>
        </Card>
      ) : (
        <Card>
          <CardHeader>
            <CardTitle>Your SSH Keys</CardTitle>
            <CardDescription>
              SSH keys are used for secure server access during provisioning
            </CardDescription>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Name</TableHead>
                  <TableHead className="w-[100px]">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {sshKeys.map((key) => (
                  <TableRow key={key.id}>
                    <TableCell className="font-medium">{key.name}</TableCell>
                    <TableCell>
                      <Button
                        variant="ghost"
                        size="icon-sm"
                        onClick={() => setKeyToDelete(key)}
                      >
                        <Trash2Icon className="size-4" />
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      )}
      <Dialog open={dialogOpen} onOpenChange={(open) => setDialogOpen(open)}>
        <form
          className="contents"
          onSubmit={(e) => {
            e.preventDefault();
            form.handleSubmit();
          }}
        >
          {/*<DialogTrigger render={<Button variant="outline">Open Dialog</Button>} />*/}
          <DialogContent className="sm:max-w-[425px]">
            <DialogHeader>
              <DialogTitle>Add SSH Key</DialogTitle>
              <DialogDescription>
                Add a new SSH key to use for server provisioning.
              </DialogDescription>
            </DialogHeader>
            <form.AppField
              name="name"
              validators={{
                onChange: ({ value }) => {
                  if (sshKeys.some((key) => key.name === value)) {
                    return "An SSH key with this name already exists";
                  }
                  return undefined;
                },
              }}
            >
              {(field) => (
                <field.TextField label="Key Name" placeholder="my-key" />
              )}
            </form.AppField>

            <form.AppField name="public_key">
              {(field) => (
                <field.TextareaField
                  label="Public Key"
                  placeholder="ssh-rsa AAAA..."
                  rows={3}
                />
              )}
            </form.AppField>

            <form.AppField name="private_key">
              {(field) => (
                <field.TextareaField
                  label="Private Key"
                  placeholder="-----BEGIN OPENSSH PRIVATE KEY-----"
                  rows={5}
                />
              )}
            </form.AppField>
            <DialogFooter>
              <form.AppForm>
                <form.SubmitButton>Add SSH Key</form.SubmitButton>
              </form.AppForm>
            </DialogFooter>
          </DialogContent>
        </form>
      </Dialog>

      <ConfirmDeleteDialog
        open={keyToDelete !== null}
        onOpenChange={(open) => !open && setKeyToDelete(null)}
        onConfirm={handleDelete}
        title="Delete SSH Key"
        description="This action cannot be undone. This will permanently delete the SSH key and remove it from your workspace."
        confirmPhrase={keyToDelete?.name ?? ""}
      />
    </div>
  );
}
