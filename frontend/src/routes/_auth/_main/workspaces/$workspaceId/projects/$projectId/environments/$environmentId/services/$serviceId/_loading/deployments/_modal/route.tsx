import { isServer } from "@tanstack/react-query";
import { createFileRoute, Outlet } from "@tanstack/react-router";
import { useEffect, useState } from "react";
import {
	DrawerContent,
	DrawerDescription,
	DrawerHeader,
	DrawerNestedRoot,
	DrawerTitle,
} from "@/components/ui/drawer.tsx";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/deployments/_modal",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const navigate = Route.useNavigate();
	const params = Route.useParams();
	const [open, setOpen] = useState(isServer);

	useEffect(() => {
		setOpen(true);
	}, []);

	return (
		<DrawerNestedRoot
			open={open}
			onOpenChange={(nextOpen) => !nextOpen && setOpen(false)}
			onAnimationEnd={(open) => {
				console.log(open);
				if (!open) {
					console.log(open);
					navigate({
						to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/deployments",
						params,
					})
				}
			}}
			direction="right"
		>
			<DrawerContent
				overlayClassName={
					"bg-black/40 supports-backdrop-filter:backdrop-blur-none"
				}
				className="max-w-2xl min-w-2xl w-full"
			>
				<DrawerHeader>
					<DrawerTitle>Deployments</DrawerTitle>
					<DrawerDescription>
						Manage and inspect deployments for this service.
					</DrawerDescription>
				</DrawerHeader>
				<div className="px-6 pb-6">
					<Outlet />
				</div>
			</DrawerContent>
		</DrawerNestedRoot>
	)
}
