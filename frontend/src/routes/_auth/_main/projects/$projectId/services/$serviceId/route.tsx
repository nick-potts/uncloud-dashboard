import { createFileRoute, Outlet, useMatchRoute } from '@tanstack/react-router'
import { Sheet, SheetHeader, SheetTitle, SheetDescription, SheetPopup } from '@/components/ui/sheet'
import { useLayoutEffect, useState } from 'react';
import { useReactFlow } from '@xyflow/react';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { isServer } from '@tanstack/react-query';

export const Route = createFileRoute(
  '/_auth/_main/projects/$projectId/services/$serviceId',
)({
  component: RouteComponent,
  ssr: false,
})

function RouteComponent() {
  const routeNavigate = Route.useNavigate();
  const { serviceId, projectId } = Route.useParams();
  const { environment_id } = Route.useSearch();
  const [open, setOpen] = useState(isServer);
  const { setNodes } = useReactFlow();
  const matchRoute = useMatchRoute();
  
  // Determine active tab based on current route
  const getActiveTab = () => {
    if (matchRoute({ to: '/projects/$projectId/services/$serviceId/variables' })) return 'variables';
    if (matchRoute({ to: '/projects/$projectId/services/$serviceId/metrics' })) return 'metrics';
    if (matchRoute({ to: '/projects/$projectId/services/$serviceId/settings' })) return 'settings';
    return 'deployments';
  };
  const [activeTab, setActiveTab] = useState(getActiveTab())

  const handleTabChange = (value: string) => {
    const routes = {
      deployments: '/projects/$projectId/services/$serviceId',
      variables: '/projects/$projectId/services/$serviceId/variables',
      metrics: '/projects/$projectId/services/$serviceId/metrics',
      settings: '/projects/$projectId/services/$serviceId/settings',
    };

    setActiveTab(value);

    routeNavigate({
      to: routes[value as keyof typeof routes],
      params: { projectId, serviceId },
      search: { environment_id }
    });
  };

  const deselectNodes = () => {
    setNodes((nodes) => nodes.map((node) => ({
      ...node,
      selected: false,
    })));
  };

  const handleCloseRequest = () => {
    deselectNodes();
    setOpen(false);
  };

  const handleCloseComplete = (isOpen: boolean) => {
    if (isOpen) return;

    routeNavigate({
      to: '/projects/$projectId',
      params: { projectId },
      search: { environment_id }
    });
  };

  useLayoutEffect(() => {
    setOpen(true);
    // Select the node when modal opens
    setNodes((nodes) => {
      const newNodes = nodes.map((node) => ({
        ...node,
        selected: node.id === serviceId
      }));
      return newNodes;
    });
  }, [serviceId, setNodes])

  const container = document.getElementById('flow-root');

  return (
    <Sheet
      open={open}
      onOpenChange={(nextOpen) => !nextOpen && handleCloseRequest()}
      onOpenChangeComplete={handleCloseComplete}
      disablePointerDismissal
    >
      <SheetPopup
        inset
        contained
        className={'max-w-3xl min-w-3xl w-full'}
        container={container ?? undefined}
      >
        <SheetHeader>
          <SheetTitle>relay</SheetTitle>
          <SheetDescription>
            Unexposed service
          </SheetDescription>
        </SheetHeader>
        <Tabs value={activeTab} onValueChange={handleTabChange} className="flex flex-col min-h-0">
          <TabsList className="mx-6 mb-2">
            <TabsTrigger value="deployments">Deployments</TabsTrigger>
            <TabsTrigger value="variables">Variables</TabsTrigger>
            <TabsTrigger value="metrics">Metrics</TabsTrigger>
            <TabsTrigger value="settings">Settings</TabsTrigger>
          </TabsList>
          <div className='px-6'>
          <Outlet />
          </div>
        </Tabs>
      </SheetPopup>
    </Sheet>
  )
}
