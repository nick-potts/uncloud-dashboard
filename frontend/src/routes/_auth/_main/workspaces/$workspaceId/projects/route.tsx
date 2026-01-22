import { createFileRoute, Outlet } from "@tanstack/react-router";
import Header from "@/components/Header.tsx";
import {
	HeaderPortalProvider,
	useHeaderPortal,
} from "@/components/HeaderPortal";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects",
)({
	component: RouteComponent,
});

function RouteComponent() {
	return (
		<HeaderPortalProvider>
			<HeaderWithPortal />
			<Outlet />
		</HeaderPortalProvider>
	);
}

function HeaderWithPortal() {
	const { leftContent } = useHeaderPortal();
	return <Header leftContent={leftContent} />;
}
