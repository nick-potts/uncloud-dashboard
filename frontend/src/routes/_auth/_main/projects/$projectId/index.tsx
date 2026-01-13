import { createFileRoute } from '@tanstack/react-router'
import { useState, useEffect } from 'react';
import { projectsServicesStoreMutation } from '@/api/@tanstack/react-query.gen';
import { useMutation } from '@tanstack/react-query';
import { GitBranch, Layers, Database, Box, Terminal } from 'lucide-react';
import { Menu, MenuPopup, MenuItem, MenuGroup, MenuGroupLabel } from '@/components/ui/menu';

export const Route = createFileRoute("/_auth/_main/projects/$projectId/")({
  component: RouteComponent,
});

function RouteComponent() {
    const { environment_id } = Route.useSearch();
    const { projectId } = Route.useParams();

    const createServiceMutation = useMutation(projectsServicesStoreMutation());

    const [menuOpen, setMenuOpen] = useState(false);
    const [menuPosition, setMenuPosition] = useState({ x: 0, y: 0 });

      useEffect(() => {
        const handleContextMenu = (event: CustomEvent) => {
          setMenuPosition({ x: event.detail.clientX, y: event.detail.clientY });
          setMenuOpen(true);
        };

        window.addEventListener('reactflow-contextmenu', handleContextMenu as EventListener);
        return () => window.removeEventListener('reactflow-contextmenu', handleContextMenu as EventListener);
      }, []);

      const handleCreateBlankService = async () => {
        if (!environment_id) return;

        try {
          await createServiceMutation.mutateAsync({
            path: {
              user: Number(projectId),
            },
            body: {
              environment_id,
            }
          });
          setMenuOpen(false);
        } catch (error) {
          console.error('Failed to create service:', error);
        }
      };

  return (
    <>
      <Menu open={menuOpen} onOpenChange={(open) => setMenuOpen(open)}>
        <MenuPopup
          style={{
            position: 'fixed',
            top: menuPosition.y,
            left: menuPosition.x,
            width: 200,
          }}
        >
          <MenuGroup>
            <MenuGroupLabel>Add New Service</MenuGroupLabel>
            <MenuItem onClick={() => console.log('GitHub Repo')}>
              <GitBranch />
              GitHub Repo
            </MenuItem>
            <MenuItem onClick={() => console.log('Template')}>
              <Layers />
              Template
            </MenuItem>
            <MenuItem onClick={() => console.log('Database')}>
              <Database />
              Database
            </MenuItem>
            <MenuItem onClick={() => console.log('Docker Image')}>
              <Box />
              Docker Image
            </MenuItem>
            <MenuItem onClick={handleCreateBlankService} disabled={createServiceMutation.isPending}>
              <Terminal />
              Empty Service
            </MenuItem>
          </MenuGroup>
        </MenuPopup>
      </Menu>
    </>
  );
}
