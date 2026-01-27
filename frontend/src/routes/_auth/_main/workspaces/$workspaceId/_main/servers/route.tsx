import {createFileRoute, Outlet} from '@tanstack/react-router'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle
} from "@/components/ui/dialog.tsx";
import {eq, useLiveQuery, } from "@tanstack/react-db";
import {useAppForm, withForm} from "@/components/form";
import {zCreateProvisioningData} from "@/api/zod.gen.ts";
import {submitAction} from "@/lib/submit-action.ts";
import {formOptions} from "@tanstack/react-form";
import type {ProvisioningData} from "@/db/actions/createProvisioning.ts";
import {z} from "zod";


const serverSearchSchema = z.object({
    new: z.boolean().optional().catch(false),
});

export const Route = createFileRoute(
  '/_auth/_main/workspaces/$workspaceId/_main/servers',
)({
    validateSearch: serverSearchSchema,

    component: RouteComponent,
})

function RouteComponent() {
    const { workspaceId } = Route.useParams();
    const { db } = Route.useRouteContext();

    const { new: dialogOpen = false } = Route.useSearch();
    const navigate = Route.useNavigate();
    const setDialogOpen = (open: boolean) => {
        navigate({
            search: open ? { new: true } : undefined,
        });
    };


    const { data: sshKeys, isReady } = useLiveQuery(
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
                    replace: true
                });
            }
        },
    });

    const sshKeyOptions = sshKeys.map((key) => ({
        value: key.id,
        label: key.name,
    }));

  return <>
      <Dialog open={dialogOpen} defaultOpen={false} onOpenChange={setDialogOpen}>
          <DialogContent className="sm:max-w-[425px]">
              <DialogHeader>
                  <DialogTitle>Add Server</DialogTitle>
                  <DialogDescription>
                      Provision a new server using SSH.
                  </DialogDescription>
              </DialogHeader>
              <AddServerDialogForm form={form} sshKeyOptions={sshKeyOptions} loadingKeys={!isReady} />
          </DialogContent>
      </Dialog>
      <Outlet/>
  </>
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
        loadingKeys: false as boolean
    },
    render: function Render({ form, sshKeyOptions, loadingKeys }) {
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
                            loading={loadingKeys}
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