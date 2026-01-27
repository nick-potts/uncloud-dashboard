import { createFileRoute } from "@tanstack/react-router";
import { useLiveSuspenseQuery } from "@tanstack/react-db";
import { eq } from "@tanstack/react-db";
import { Separator } from "@/components/ui/separator.tsx";
import {
  Field,
  FieldContent,
  FieldDescription,
  FieldGroup,
  FieldLegend,
  FieldSet,
  FieldTitle,
} from "@/components/ui/field.tsx";
import { ButtonGroup } from "@/components/ui/button-group";
import { Button } from "@/components/ui/button";
import { Container } from "lucide-react";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/settings",
)({
  component: RouteComponent,
});

function RouteComponent() {
  const { db } = Route.useRouteContext();
  const { serviceId } = Route.useParams();

  const { data: service } = useLiveSuspenseQuery(
    (q) =>
      q
        .from({ service: db.services })
        .where(({ service }) => eq(service.id, serviceId))
        .findOne(),
    [serviceId],
  );

  return (
    <div className="space-y-8">
      <FieldSet>
        <FieldLegend>Source</FieldLegend>
        <FieldGroup>
          <div className="flex-row gap-3 flex">
            <Button disabled>Git Repo</Button>
            <Button>Image</Button>
          </div>
          <Field orientation="horizontal">
            <Container className="size-8 text-muted-foreground" />
            <FieldContent>
              <FieldTitle>Source Image</FieldTitle>
              <FieldDescription>
                ghcr.io/cashdash-pro/postsell:latest
              </FieldDescription>
            </FieldContent>
          </Field>
        </FieldGroup>
      </FieldSet>

      <Separator />

      <FieldSet>
        <FieldLegend>Networking</FieldLegend>
        <FieldGroup></FieldGroup>
      </FieldSet>
    </div>
  );
}
