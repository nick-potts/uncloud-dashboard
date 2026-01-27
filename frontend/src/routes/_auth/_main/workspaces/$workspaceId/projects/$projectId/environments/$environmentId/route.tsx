import {Suspense} from "react";
import {eq} from "@tanstack/db";
import {useLiveSuspenseQuery} from "@tanstack/react-db";
import {createFileRoute, notFound, Outlet, useMatch, useNavigate} from "@tanstack/react-router";
import {Background, Controls, Panel, ReactFlow, ReactFlowProvider, SelectionMode,} from "@xyflow/react";
import reactFlowCss from "@xyflow/react/dist/style.css?url";
import {Settings} from "lucide-react";
import {Button} from "@/components/ui/button";
import {HeaderPortalLeft} from "@/components/HeaderPortal";
import {CanvasContextMenu} from "./-components/CanvasContextMenu";
import EnvironmentHeader from "./-components/EnvironmentHeader";
import {NodeContextMenu} from "./-components/NodeContextMenu";
import {type CanvasNodeType, LOADING_NODE, nodeTypes} from "./-components/nodes";
import {useAutoZoom} from "./-hooks/useAutoZoom";
import {useLiveCanvasNodes} from "./-hooks/useLiveCanvasNodes";
import {ServiceDrawer} from "./services/$serviceId/route";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
)({
  component: RouteComponent,
  pendingComponent: PendingComponent,
  head: () => ({
    links: [
      {
        rel: "stylesheet",
        href: reactFlowCss,
      },
    ],
  }),
  beforeLoad: async ({ params, context: { db } }) => {
    await db.environments.preload();
    const environment = db.environments.get(params.environmentId);
    if (!environment) {
      console.log("env not found");
      throw notFound({});
    }

    return { environment };
  },
  loader: async ({ context: { db } }) => {
    db.services.preload();
    db.canvasNodes.preload();
  },
});

export const FLOW_WRAPPER_ID = "flow-wrapper";
function Layout({ children }: { children: React.ReactNode }) {
  const { workspaceId, projectId, environmentId } = Route.useParams();

  return (
    <>
      <HeaderPortalLeft>
        <Suspense fallback={<></>}>
          <EnvironmentHeader
            workspaceId={workspaceId}
            projectId={projectId}
            environmentId={environmentId}
          />
        </Suspense>
      </HeaderPortalLeft>
      <div id={FLOW_WRAPPER_ID} className="relative" style={{ width: "100vw", height: "calc(100vh - 56px)" }}>
        {children}
      </div>
    </>
  );
}

function FlowWrapper({ children }: { children: React.ReactNode }) {
  return <ReactFlowProvider>{children}</ReactFlowProvider>;
}

function PendingComponent() {
  return (
    <FlowWrapper>
      <Layout>
        <ReactFlow
        nodes={[LOADING_NODE]}
        edges={[]}
        nodeTypes={nodeTypes}
        fitView
        colorMode="dark"
        nodesConnectable={false}
        nodesDraggable={false}
        panOnDrag={false}
      >
          <Background />
        </ReactFlow>
      </Layout>
    </FlowWrapper>
  );
}

function RouteComponent() {
  return (
    <FlowWrapper>
      <FlowContent />
    </FlowWrapper>
  );
}

function FlowContent() {
  const { workspaceId, projectId, environmentId } = Route.useParams();
  const { db } = Route.useRouteContext();
  const navigate = useNavigate();

  const serviceMatch = useMatch({
    from: "/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
    shouldThrow: false,
  });
  const selectedServiceId = serviceMatch?.params.serviceId ?? null;

  useLiveSuspenseQuery(
    (q) =>
      q
        .from({ project: db.projects })
        .where(({ project }) => eq(project.id, projectId))
        .findOne(),
    [projectId],
  );

  const { nodes, edges, onNodesChange, onEdgesChange, onNodeDragStop } =
    useLiveCanvasNodes({ db, environmentId, selectedServiceId });

  useAutoZoom(nodes);

  const onNodeClick = (_event: React.MouseEvent, node: CanvasNodeType) => {
    if (node.type === "service") {
      void navigate({
        to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
        params: {
          workspaceId,
          projectId,
          environmentId,
          serviceId: node.data.service.id,
        },
      });
    }
  };

  const handleDrawerClose = () => {
    // Navigate immediately - don't wait for animation
    void navigate({
      to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
      params: { workspaceId, projectId, environmentId },
    });
  };

  return (
    <Layout>
      <ReactFlow
        nodes={nodes}
        edges={edges}
        nodeTypes={nodeTypes}
        onNodesChange={onNodesChange}
        onEdgesChange={onEdgesChange}
        onNodeDragStop={onNodeDragStop}
        onNodeClick={onNodeClick}
        onPaneContextMenu={(event) => {
          event.preventDefault();
          window.dispatchEvent(
            new CustomEvent("reactflow-contextmenu", {
              detail: { clientX: event.clientX, clientY: event.clientY },
            }),
          );
        }}
        onNodeContextMenu={(event, node) => {
          event.preventDefault();
          window.dispatchEvent(
            new CustomEvent("reactflow-node-contextmenu", {
              detail: { clientX: event.clientX, clientY: event.clientY, node },
            }),
          );
        }}
        fitView
        colorMode="dark"
        snapToGrid
        snapGrid={[24, 24]}
        maxZoom={1.26}
        minZoom={0.5}
        panOnDrag
        panOnScroll
        selectionMode={SelectionMode.Partial}
        nodesConnectable={false}
        connectOnClick={false}
      >
        <Background />
        <Controls style={{ backgroundColor: "black" }} />
        <Panel position="top-right">
          <div className="flex items-center gap-2 h-14 px-4 bg-background/80 backdrop-blur-sm border-b border-border/50 rounded-bl-lg">
            <Button variant="ghost" size="icon" className="size-9">
              <Settings className="size-5" />
            </Button>
          </div>
        </Panel>
      </ReactFlow>
      <NodeContextMenu />
      <CanvasContextMenu />
      <Suspense fallback={null}>
        <ServiceDrawer
          serviceId={selectedServiceId}
          open={selectedServiceId !== null}
          onClose={handleDrawerClose}
          db={db}
          params={{ workspaceId, projectId, environmentId }}
        >
          <Outlet />
        </ServiceDrawer>
      </Suspense>
    </Layout>
  );
}
