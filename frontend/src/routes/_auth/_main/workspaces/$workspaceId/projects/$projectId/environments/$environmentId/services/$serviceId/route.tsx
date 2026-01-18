import {isServer} from "@tanstack/react-query";
import {createFileRoute, Outlet, useMatchRoute} from "@tanstack/react-router";
import {useReactFlow} from "@xyflow/react";
import {useLayoutEffect, useState} from "react";
import {Drawer, DrawerContent, DrawerDescription, DrawerHeader, DrawerTitle,} from "@/components/ui/drawer";
import {Tabs, TabsList, TabsTrigger} from "@/components/ui/tabs";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
)({
	component: RouteComponent,
});


function RouteComponent() {
	const routeNavigate = Route.useNavigate();
		const params = Route.useParams();
	const [open, setOpen] = useState(isServer);
	const { setNodes } = useReactFlow();
	const matchRoute = useMatchRoute();

	// Determine active tab based on current route
	const getActiveTab = () => {
		if (
			matchRoute({
				to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/variables",
			})
		)
			return "variables";
		if (
			matchRoute({
				to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/metrics",
			})
		)
			return "metrics";
		if (
			matchRoute({
				to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/settings",
			})
		)
			return "settings";
		return "deployments";
	};
	const [activeTab, setActiveTab] = useState(getActiveTab());

	const handleTabChange = (value: string) => {
		const baseRoute =
			"/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId";
		const routes = {
			deployments: baseRoute,
			variables: `${baseRoute}/variables`,
			metrics: `${baseRoute}/metrics`,
			settings: `${baseRoute}/settings`,
		} as const;

		setActiveTab(value);

		routeNavigate({
			to: routes[value as keyof typeof routes],
            params
		});
	};

	const deselectNodes = () => {
		setNodes((nodes) =>
			nodes.map((node) => ({
				...node,
				selected: false,
			})),
		);
	};

	const handleCloseRequest = () => {
		deselectNodes();
		setOpen(false);
	};

	const handleCloseComplete = (isOpen: boolean) => {
		if (isOpen) return;

		routeNavigate({
			to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
            params
		});
	};

	useLayoutEffect(() => {
		setOpen(true);
		// Select the node when modal opens
		setNodes((nodes) => {
            return nodes.map((node) => ({
                ...node,
                selected: node.id === params.serviceId,
            }));
		});
	}, [params.serviceId, setNodes]);

	return (
		<Drawer
            open={open}
			onOpenChange={(nextOpen) => !nextOpen && handleCloseRequest()}
			onAnimationEnd={handleCloseComplete}
			direction="right"
            handleOnly={true}
		>
			<DrawerContent
				overlayClassName={
					"bg-black/0 supports-backdrop-filter:backdrop-blur-none"
				}
				className={"max-w-3xl min-w-3xl w-full"}
			>
				<DrawerHeader>
					<DrawerTitle>relay</DrawerTitle>
					<DrawerDescription>Unexposed service</DrawerDescription>
				</DrawerHeader>
				<Tabs
					value={activeTab}
					onValueChange={handleTabChange}
					className="flex flex-col min-h-0"
				>
					<TabsList className="mx-6 mb-2 min-h-8">
						<TabsTrigger value="deployments">Deployments</TabsTrigger>
						<TabsTrigger value="variables">Variables</TabsTrigger>
						<TabsTrigger value="metrics">Metrics</TabsTrigger>
						<TabsTrigger value="settings">Settings</TabsTrigger>
					</TabsList>
					<div className="px-6 overflow-y-auto y-4">
						<Outlet />
					</div>
				</Tabs>
			</DrawerContent>
		</Drawer>
	);
}
