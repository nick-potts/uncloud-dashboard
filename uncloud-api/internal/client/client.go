package client

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"net/netip"

	"github.com/psviderski/uncloud/pkg/api"
	uncloudclient "github.com/psviderski/uncloud/pkg/client"
	"github.com/psviderski/uncloud/pkg/client/connector"
	"google.golang.org/grpc"
	"google.golang.org/protobuf/encoding/protojson"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/pb"
)

// Client wraps the uncloud client for HTTP API use.
type Client struct {
	client      *uncloudclient.Client
	clusterConn *grpc.ClientConn
}

// New creates a new client connected via Unix socket.
func New(socketPath string) (*Client, error) {
	conn := connector.NewUnixConnector(socketPath)
	return newWithConnector(conn)
}

// NewTCP creates a new client connected via TCP.
// Used for e2e testing with ucind clusters.
func NewTCP(address string) (*Client, error) {
	addr, err := netip.ParseAddrPort(address)
	if err != nil {
		return nil, fmt.Errorf("parse TCP address: %w", err)
	}
	conn := connector.NewTCPConnector(addr)
	return newWithConnector(conn)
}

func newWithConnector(conn uncloudclient.Connector) (*Client, error) {
	clusterConn, err := conn.Connect(context.Background())
	if err != nil {
		return nil, fmt.Errorf("connect to uncloud cluster: %w", err)
	}

	c, err := uncloudclient.New(context.Background(), conn)
	if err != nil {
		clusterConn.Close()
		return nil, fmt.Errorf("connect to uncloud daemon: %w", err)
	}

	return &Client{
		client:      c,
		clusterConn: clusterConn,
	}, nil
}

// Close closes the client connection.
func (c *Client) Close() error {
	return errors.Join(c.client.Close(), c.clusterConn.Close())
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
		spec := c.toServiceSpec(svc)
		deployment := c.client.NewDeployment(spec, nil)
		_, err := deployment.Run(ctx)
		if err != nil {
			return nil, fmt.Errorf("deploy service %s: %w", svc.Name, err)
		}
	}

	return c.ListServices(ctx)
}

// toServiceSpec converts a ServiceConfig to an api.ServiceSpec.
func (c *Client) toServiceSpec(svc models.ServiceConfig) api.ServiceSpec {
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

	return spec
}

// AddMachine registers a machine in the cluster.
func (c *Client) AddMachine(ctx context.Context, req *models.AddMachineRequest) (*models.AddMachineResponse, error) {
	// Marshal request to JSON for protojson
	jsonData, err := json.Marshal(req)
	if err != nil {
		return nil, fmt.Errorf("marshal request: %w", err)
	}

	request, err := pb.NewAddMachineRequest()
	if err != nil {
		return nil, err
	}

	if err := (protojson.UnmarshalOptions{DiscardUnknown: true}).Unmarshal(jsonData, request); err != nil {
		return nil, fmt.Errorf("parse add machine request: %w", err)
	}

	response, err := pb.NewAddMachineResponse()
	if err != nil {
		return nil, err
	}

	if err := c.clusterConn.Invoke(ctx, "/api.Cluster/AddMachine", request, response); err != nil {
		return nil, err
	}

	encoded, err := protojson.Marshal(response)
	if err != nil {
		return nil, fmt.Errorf("marshal add machine response: %w", err)
	}

	var resp models.AddMachineResponse
	if err := json.Unmarshal(encoded, &resp); err != nil {
		return nil, fmt.Errorf("unmarshal response: %w", err)
	}

	return &resp, nil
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
		info := models.ServiceInfo{
			ID:         svc.ID,
			Name:       svc.Name,
			Mode:       svc.Mode,
			Containers: make([]models.Container, 0, len(svc.Containers)),
		}

		for _, mc := range svc.Containers {
			state := ""
			if mc.Container.State != nil {
				state = string(mc.Container.State.Status)
			}
			info.Containers = append(info.Containers, models.Container{
				ID:        mc.Container.ID,
				MachineID: mc.MachineID,
				State:     state,
				Image:     mc.Container.Image,
			})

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

		result.Services = append(result.Services, info)
	}

	return result, nil
}
