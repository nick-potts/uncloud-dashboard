import {
  createFileRoute,
  Link,
  Outlet,
  useMatches,
} from "@tanstack/react-router";
import { KeyRound, Settings } from "lucide-react";
import { listSshKeysOptions } from "@/api/@tanstack/react-query.gen";
import {
  Sidebar,
  SidebarContent,
  SidebarGroup,
  SidebarGroupLabel,
  SidebarHeader,
  SidebarInset,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarProvider,
} from "@/components/ui/sidebar";
import WorkspaceSelector from "@/routes/_auth/_main/workspaces/$workspaceId/-components/WorkspaceSelector.tsx";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/_main/settings",
)({
  component: SettingsLayout,
  loader: async ({ params, context: { queryClient } }) => {
    await queryClient.ensureQueryData(
      listSshKeysOptions({
        path: { workspace: params.workspaceId },
      }),
    );
  },
});

const navItems = [
  {
    label: "General",
    to: "/workspaces/$workspaceId/settings/general",
    icon: Settings,
  },
  {
    label: "SSH Keys",
    to: "/workspaces/$workspaceId/settings/ssh-keys",
    icon: KeyRound,
  },
] as const;

function SettingsLayout() {
  const { workspaceId } = Route.useParams();
  const matches = useMatches();

  const isActive = (to: string) => {
    return matches.some((m) =>
      m.fullPath.includes(to.replace("$workspaceId", workspaceId)),
    );
  };

  return (
    <SidebarProvider>
      <Sidebar variant="sidebar" collapsible="none">
        <SidebarHeader className="border-b border-sidebar-border">
          <WorkspaceSelector currentWorkspaceId={workspaceId} />
        </SidebarHeader>
        <SidebarContent>
          <SidebarGroup>
            <SidebarGroupLabel>Workspace</SidebarGroupLabel>
            <SidebarMenu>
              {navItems.map((item) => (
                <SidebarMenuItem key={item.to}>
                  <SidebarMenuButton
                    isActive={isActive(item.to)}
                    render={<Link to={item.to} params={{ workspaceId }} />}
                  >
                    <item.icon className="size-4" />
                    <span>{item.label}</span>
                  </SidebarMenuButton>
                </SidebarMenuItem>
              ))}
            </SidebarMenu>
          </SidebarGroup>
        </SidebarContent>
      </Sidebar>
      <SidebarInset>
        <div className="p-6">
          <Outlet />
        </div>
      </SidebarInset>
    </SidebarProvider>
  );
}
