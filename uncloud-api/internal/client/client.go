package client

import (
	"context"
	"fmt"
	"net/netip"

	"github.com/docker/docker/api/types/container"
	"github.com/docker/docker/api/types/mount"
	"github.com/psviderski/uncloud/pkg/api"
	uncloudclient "github.com/psviderski/uncloud/pkg/client"
	"github.com/psviderski/uncloud/pkg/client/connector"
	adoptClient "github.com/psviderski/uncloud/pkg/client/ployz"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

// Client wraps the uncloud client for HTTP API use.
type Client struct {
	client *uncloudclient.Client
}

// New creates a new client connected via Unix socket.
func New(socketPath string) (*Client, error) {
	return newWithConnector(connector.NewUnixConnector(socketPath))
}

// NewTCP creates a new client connected via TCP.
// Used for e2e testing with ucind clusters.
func NewTCP(address string) (*Client, error) {
	addr, err := netip.ParseAddrPort(address)
	if err != nil {
		return nil, fmt.Errorf("parse TCP address: %w", err)
	}
	return newWithConnector(connector.NewTCPConnector(addr))
}

func newWithConnector(conn uncloudclient.Connector) (*Client, error) {
	c, err := uncloudclient.New(context.Background(), conn)
	if err != nil {
		return nil, fmt.Errorf("connect to uncloud daemon: %w", err)
	}
	return &Client{client: c}, nil
}

// Close closes the client connection.
func (c *Client) Close() error {
	return c.client.Close()
}

// Ping checks if the daemon is reachable.
func (c *Client) Ping(ctx context.Context) error {
	_, err := c.client.ListMachines(ctx, nil)
	return err
}

// ListMachines returns all machines in the cluster.
func (c *Client) ListMachines(ctx context.Context) (api.MachineMembersList, error) {
	return c.client.ListMachines(ctx, nil)
}

// Deploy deploys multiple services to the cluster and returns the updated service list.
func (c *Client) Deploy(ctx context.Context, req *models.DeployRequest) (*models.ListServicesResponse, error) {
	for _, svc := range req.Services {
		spec := toServiceSpec(svc)
		deployment := c.client.NewDeployment(spec, nil)
		if _, err := deployment.Run(ctx); err != nil {
			return nil, fmt.Errorf("deploy service %s: %w", svc.Name, err)
		}
	}
	return c.ListServices(ctx)
}

// ProvisionMachine orchestrates adding a new machine to the cluster using the typed AdoptMachine API.
func (c *Client) ProvisionMachine(ctx context.Context, req *models.ProvisionMachineRequest) error {
	if err := adoptClient.AddMachine(ctx, adoptClient.AddOptions{
		Destination: req.Host,
		Name:        req.Name,
		PublicIP:    req.PublicIP,
		SSHKey:      req.SSHKey,
	}); err != nil {
		return fmt.Errorf("provision machine: %w", err)
	}

	// deploy uncloud-api

	return nil
}

// CleanupExitedContainers removes exited containers for the specified service.
// Returns the number of currently running containers for the service.
// This is useful when deploying a service that replaces itself (e.g., uncloud-api),
// where the old container gets killed before it can clean up after itself.
func (c *Client) CleanupExitedContainers(ctx context.Context, serviceName string) (int, error) {
	svc, err := c.client.InspectService(ctx, serviceName)
	if err != nil {
		return 0, fmt.Errorf("inspect service: %w", err)
	}

	running := 0
	for _, mc := range svc.Containers {
		state := mc.Container.State
		if state == nil || state.Running || state.Paused {
			running++
			continue
		}

		// Container is exited/dead - remove it
		if err := c.client.RemoveContainer(ctx, svc.ID, mc.Container.ID, container.RemoveOptions{
			RemoveVolumes: true,
		}); err != nil {
			return running, fmt.Errorf("remove container %s: %w", mc.Container.ID, err)
		}
	}

	return running, nil
}

// ListServices returns all services in the cluster.
func (c *Client) ListServices(ctx context.Context) (*models.ListServicesResponse, error) {
	services, err := c.client.ListServices(ctx)
	if err != nil {
		return nil, fmt.Errorf("list services: %w", err)
	}

	result := &models.ListServicesResponse{
		Services: make([]models.ServiceInfo, 0, len(services)),
	}

	for _, svc := range services {
		info := convertServiceInfo(svc)
		result.Services = append(result.Services, info)
	}

	return result, nil
}

// convertServiceInfo converts an api service to a models.ServiceInfo.
func convertServiceInfo(svc api.Service) models.ServiceInfo {
	info := models.ServiceInfo{
		ID:         svc.ID,
		Name:       svc.Name,
		Mode:       svc.Mode,
		Containers: make([]models.Container, 0, len(svc.Containers)),
	}

	for _, mc := range svc.Containers {
		container := models.Container{
			ID:        mc.Container.ID,
			MachineID: mc.MachineID,
			Image:     mc.Container.Image,
		}
		if mc.Container.State != nil {
			container.State = string(mc.Container.State.Status)
		}
		info.Containers = append(info.Containers, container)

		// Extract ports from first container's service spec
		if len(info.Ports) == 0 {
			ports, _ := mc.Container.ServicePorts()
			for _, p := range ports {
				info.Ports = append(info.Ports, models.PortConfig{
					ContainerPort: int(p.ContainerPort),
					Protocol:      p.Protocol,
					Hostname:      p.Hostname,
					PublishedPort: int(p.PublishedPort),
				})
			}
		}
	}

	return info
}

// toServiceSpec converts a ServiceConfig to an api.ServiceSpec.
func toServiceSpec(svc models.ServiceConfig) api.ServiceSpec {
	replicas := uint(svc.Replicas)
	if replicas == 0 {
		replicas = 1
	}

	spec := api.ServiceSpec{
		Name:     svc.Name,
		Replicas: replicas,
		Mode:     api.ServiceModeReplicated,
		Container: api.ContainerSpec{
			Image:      svc.Image,
			Env:        svc.Env,
			PullPolicy: api.PullPolicyAlways,
		},
	}

	for _, port := range svc.Ports {
		spec.Ports = append(spec.Ports, api.PortSpec{
			ContainerPort: uint16(port.ContainerPort),
			Protocol:      port.Protocol,
			Mode:          api.PortModeIngress,
			Hostname:      port.Hostname,
			PublishedPort: uint16(port.PublishedPort),
		})
	}

	for i, vol := range svc.Volumes {
		volName := fmt.Sprintf("vol-%d", i)
		volSpec := buildVolumeSpec(volName, vol)

		spec.Volumes = append(spec.Volumes, volSpec)
		spec.Container.VolumeMounts = append(spec.Container.VolumeMounts, api.VolumeMount{
			VolumeName:    volName,
			ContainerPath: vol.ContainerPath,
			ReadOnly:      vol.ReadOnly,
		})
	}

	return spec
}

// buildVolumeSpec creates an api.VolumeSpec from a VolumeConfig.
func buildVolumeSpec(name string, vol models.VolumeConfig) api.VolumeSpec {
	volType := vol.Type
	if volType == "" {
		volType = detectVolumeType(vol)
	}

	spec := api.VolumeSpec{
		Name: name,
		Type: volType,
	}

	switch volType {
	case "bind":
		spec.BindOptions = &api.BindOptions{HostPath: vol.HostPath}
	case "volume":
		spec.VolumeOptions = &api.VolumeOptions{Name: vol.VolumeName}
	case "tmpfs":
		spec.TmpfsOptions = &mount.TmpfsOptions{SizeBytes: vol.TmpfsSize}
	}

	return spec
}

// detectVolumeType auto-detects the volume type from the config fields.
func detectVolumeType(vol models.VolumeConfig) string {
	switch {
	case vol.HostPath != "":
		return "bind"
	case vol.VolumeName != "":
		return "volume"
	case vol.TmpfsSize > 0:
		return "tmpfs"
	default:
		return "bind"
	}
}
