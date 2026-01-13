import { Sheet, SheetDescription, SheetHeader, SheetPopup, SheetTitle } from '@/components/ui/sheet';
import { createFileRoute, Outlet } from '@tanstack/react-router'
import { isServer } from '@tanstack/react-query';
import { useEffect, useState } from 'react';

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId/deployments',
)({
  component: RouteComponent,
})

function RouteComponent() {
  const navigate = Route.useNavigate();
  const { projectId, serviceId } = Route.useParams();
  const { environment_id } = Route.useSearch();
  const container = document.getElementById('flow-root');
  const [open, setOpen] = useState(isServer);

  useEffect(() => {
    setOpen(true);
  }, [])

  const handleClose = () => {
    setOpen(false);
    navigate({
      to: '/projects/$projectId/services/$serviceId',
      params: { projectId, serviceId },
      search: { environment_id },
    });
  };

  return (
    <Sheet
      open={open}
      onOpenChange={(nextOpen) => !nextOpen && handleClose()}
      disablePointerDismissal
    >
      <SheetPopup
        inset
        contained
        container={container ?? undefined}
        className="max-w-3xl min-w-3xl w-full"
      >
        <SheetHeader>
          <SheetTitle>Deployments</SheetTitle>
          <SheetDescription>
            Manage and inspect deployments for this service.
          </SheetDescription>
        </SheetHeader>
        <div className="px-6 pb-6">
          <Outlet/>
          </div>
      </SheetPopup>
    </Sheet>
  )
}
