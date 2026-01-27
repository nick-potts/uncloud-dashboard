import type {ReactNode} from "react";
import {createFileRoute, Outlet, useMatchRoute, useNavigate} from "@tanstack/react-router";
import {useState} from "react";
import {Drawer, DrawerContent, DrawerDescription, DrawerHeader, DrawerTitle,} from "@/components/ui/drawer";
import {Tabs, TabsList, TabsTrigger} from "@/components/ui/tabs";
import {useLiveSuspenseQuery} from "@tanstack/react-db";
import {eq} from "@tanstack/react-db";
import type { AppDatabase } from "@/db";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
)({
	component: () => <Outlet />,
	loader: async ({context: {db}}) => {
		await db.services.preload();
	}
});

interface ServiceDrawerProps {
	serviceId: string | null;
	open: boolean;
	onClose: () => void;
	db: AppDatabase;
	params: {
		workspaceId: string;
		projectId: string;
		environmentId: string;
	};
	children: ReactNode;
}

export function ServiceDrawer({ serviceId, open, onClose, db, params, children }: ServiceDrawerProps) {
	const navigate = useNavigate();
	const matchRoute = useMatchRoute();

	const { data: service } = useLiveSuspenseQuery(
		(q) =>
			q
				.from({ service: db.services })
				.where(({ service }) => eq(service.id, serviceId ?? ""))
				.findOne(),
		[serviceId],
	);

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

		void navigate({
			to: routes[value as keyof typeof routes],
			params: { ...params, serviceId: serviceId! }
		});
	};

	return (
		<Drawer
			open={open}
			onOpenChange={(nextOpen) => {
				if (!nextOpen) onClose();
			}}
			direction="right"
			handleOnly={true}
		>
			<DrawerContent
				overlayClassName={
					"bg-black/0 supports-backdrop-filter:backdrop-blur-none"
				}
				className={"max-w-3xl min-w-3xl w-full"}
			>
				{!service ? (
					<div className="flex flex-col items-center justify-center py-16 px-6 text-center">
						<DrawerHeader>
							<DrawerTitle>Service not found</DrawerTitle>
							<DrawerDescription>
								This service may have been deleted or you don't have access to it.
							</DrawerDescription>
						</DrawerHeader>
					</div>
				) : (
					<>
						<DrawerHeader>
							<DrawerTitle>{service.name}</DrawerTitle>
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
								{children}
							</div>
						</Tabs>
					</>
				)}
			</DrawerContent>
		</Drawer>
	);
}
