import { projectsShowOptions, workspacesServicesIndexOptions } from '@/api/@tanstack/react-query.gen'
import Header from '@/components/Header'
import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, Outlet, redirect } from '@tanstack/react-router'
import {
    ReactFlow,
    addEdge,
    Background,
    Controls,
    Panel,
    useNodesState,
    useEdgesState,
    useReactFlow,
    type Connection,
    type Node,
    type Edge,
    type NodeProps,
    ReactFlowProvider,
} from "@xyflow/react";
import { useEffect } from 'react';
import dagre from '@dagrejs/dagre';
import reactFlowCss from  "@xyflow/react/dist/style.css?url";
import { Button } from '@/components/ui/button';
import { Settings } from 'lucide-react';
import z from 'zod';
import { Card, CardContent } from '@/components/ui/card';
import {setSelectedWorkspace} from "@/data/workspace-cookie.ts";

// Custom node component without handles
function ServiceNode({ data }: NodeProps) {
  return (
    <Card>
      <CardContent>
        <div className="text-sm font-medium">{String(data.label)}</div>
      </CardContent>
    </Card>
  );
}

const nodeTypes = {
  service: ServiceNode,
};

const dagreGraph = new dagre.graphlib.Graph().setDefaultEdgeLabel(() => ({}));

const nodeWidth = 172;
const nodeHeight = 36;

const getLayoutedElements = (nodes: any[], edges: any[], direction = 'TB') => {
  const isHorizontal = direction === 'LR';
  dagreGraph.setGraph({ rankdir: direction });

  nodes.forEach((node) => {
    dagreGraph.setNode(node.id, { width: nodeWidth, height: nodeHeight });
  });

  edges.forEach((edge) => {
    dagreGraph.setEdge(edge.source, edge.target);
  });

  dagre.layout(dagreGraph);

  const newNodes = nodes.map((node) => {
    const nodeWithPosition = dagreGraph.node(node.id);
    const newNode = {
      ...node,
      targetPosition: isHorizontal ? 'left' : 'top',
      sourcePosition: isHorizontal ? 'right' : 'bottom',
      position: {
        x: nodeWithPosition.x - nodeWidth / 2,
        y: nodeWithPosition.y - nodeHeight / 2,
      },
    };

    return newNode;
  });

  return { nodes: newNodes, edges };
};

const schema = () => z.object({
  environment_id: z.string().optional().catch(undefined),
})

export const Route = createFileRoute('/_auth/_main/projects/$projectId')({
  validateSearch: schema(),
  component: RouteComponent,
  head: () => ({
    links: [
      {
        rel: "stylesheet",
        href: reactFlowCss,
      },
    ],
  }),
  loaderDeps: ({search}) => search,
  loader: async ({params, deps, context: {queryClient}}) => {
    const data = await queryClient.ensureQueryData(projectsShowOptions({
        path: {
          project: Number(params.projectId)
        }
    }))

      // keep selected workspace in sync
      await setSelectedWorkspace(data.workspace_id, queryClient, '$projectId/route:loader')

    if (data.environments.length === 0) {
      throw new Error('No environments found')
    }

    if (!deps.environment_id) {
      throw redirect({
        to:'/projects/$projectId',
        params: {
          projectId: params.projectId
        },
        search: {
          environment_id: data.environments[0].id
        }
      })
    }

    // Preload services for this workspace
    await queryClient.ensureQueryData(workspacesServicesIndexOptions({
      path: { workspace: Number(data.workspace_id) }
    }))

    return {
      workspaceId: data.workspace_id.toString(),
      environmentId: deps.environment_id!
    };
  }
})

function FlowContent() {
    const {workspaceId, environmentId} = Route.useLoaderData();
    const navigate = Route.useNavigate();
    const projectId = Route.useParams().projectId;
    const flow = useReactFlow()

    const { data: allServices } = useSuspenseQuery(workspacesServicesIndexOptions({
      path: { workspace: Number(workspaceId) }
    }))

    const services = allServices.filter(service => service.environment_id === environmentId)

    const [nodes, setNodes, onNodesChange] = useNodesState<Node>([]);
    const [edges, setEdges, onEdgesChange] = useEdgesState<Edge>([]);

    useEffect(() => {
        // Generate nodes from services
        const serviceNodes: Node[] = services.map(service => ({
          id: service.id.toString(),
          type: 'service',
          position: { x: 0, y: 0 },
          data: { label: service.name || `Service ${service.id}` },
        }));

        // TODO: Generate edges based on service dependencies
        const serviceEdges: Edge[] = [];

        setNodes(serviceNodes);
        setEdges(serviceEdges);

        flow.fitView();

    }, [services, setNodes, setEdges, flow]);

    // Apply horizontal layout whenever nodes or edges change
    const layoutedNodes = getLayoutedElements(nodes, edges, 'LR').nodes;

    const onConnect = (params: Connection) => setEdges((edgesSnapshot) => addEdge(params, edgesSnapshot));

    const onNodeClick = (_event: React.MouseEvent, node: Node) => {
      navigate({
        to: '/projects/$projectId/services/$serviceId',
        params: {
          projectId,
          serviceId: node.id
        },
        search: {
          environment_id: environmentId
        }
      });
    };

  return (
    <div style={{ width: "100vw", height: "calc(100vh - 56px)" }}>
      <ReactFlow
        nodes={layoutedNodes}
        edges={edges}
        nodeTypes={nodeTypes}
        onNodesChange={onNodesChange}
        onEdgesChange={onEdgesChange}
        onConnect={onConnect}
        onNodeClick={onNodeClick}
        onPaneContextMenu={(event) => {
          event.preventDefault();
          // This event is exposed from the parent Outlet
          window.dispatchEvent(new CustomEvent('reactflow-contextmenu', {
            detail: { clientX: event.clientX, clientY: event.clientY }
          }));
        }}
        nodesDraggable={false}
        nodesConnectable={false}
        elementsSelectable={true}
        connectOnClick={false}
        fitView
        width={1920}
        height={1080}
      >
        <Background />
        <Controls />
        <Panel position='top-right'>
          <div className="p-4 bg-background">
            <div className="flex items-center justify-between">
              <Button variant="ghost" size="icon" className="h-9 w-9">
                <Settings className="h-5 w-5" />
              </Button>
            </div>
          </div>
        </Panel>
      </ReactFlow>
    </div>
  );
}

function RouteComponent() {
    const projectId = Route.useParams().projectId
    useSuspenseQuery(projectsShowOptions({path: {
        project: Number(projectId)
    }}))

    const flowId = 'flow-root';

  return (<>
        <Header leftContent={
            <>

            </>
        } />

        <div id={flowId} className="relative">
          <ReactFlowProvider>
            <FlowContent />
            <Outlet />
          </ReactFlowProvider>
        </div>
  </>)
}
