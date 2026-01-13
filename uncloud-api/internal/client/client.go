package client

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"

	"github.com/docker/docker/api/types/container"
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
	clusterConn, err := conn.Connect(context.Background())
	if err != nil {
		return nil, fmt.Errorf("connect to uncloud cluster: %w", err)
	}

	c, err := uncloudclient.New(context.Background(), connector.NewUnixConnector(socketPath))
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

// ListServices returns all services in the cluster.
func (c *Client) ListServices(ctx context.Context) ([]api.Service, error) {
	return c.client.ListServices(ctx)
}

// InspectService returns details about a specific service.
func (c *Client) InspectService(ctx context.Context, nameOrID string) (api.Service, error) {
	return c.client.InspectService(ctx, nameOrID)
}

// RunService deploys a new service.
func (c *Client) RunService(ctx context.Context, spec api.ServiceSpec) (api.RunServiceResponse, error) {
	return c.client.RunService(ctx, spec)
}

// RemoveService removes a service and all its containers.
func (c *Client) RemoveService(ctx context.Context, nameOrID string) error {
	return c.client.RemoveService(ctx, nameOrID)
}

// StopService stops all containers of a service.
func (c *Client) StopService(ctx context.Context, nameOrID string) error {
	return c.client.StopService(ctx, nameOrID, container.StopOptions{})
}

// StartService starts all containers of a service.
func (c *Client) StartService(ctx context.Context, nameOrID string) error {
	return c.client.StartService(ctx, nameOrID)
}

// ScaleService scales a service to the specified number of replicas.
func (c *Client) ScaleService(ctx context.Context, nameOrID string, replicas uint) error {
	if replicas == 0 {
		return fmt.Errorf("scaling to zero replicas is not supported")
	}

	svc, err := c.client.InspectService(ctx, nameOrID)
	if err != nil {
		return fmt.Errorf("inspect service: %w", err)
	}

	if svc.Mode != api.ServiceModeReplicated {
		return fmt.Errorf("scaling only supported for replicated services, got %s", svc.Mode)
	}

	if len(svc.Containers) == 0 {
		return fmt.Errorf("service has no containers")
	}

	spec := svc.Containers[0].Container.ServiceSpec
	spec.Replicas = replicas

	deployment := c.client.NewDeployment(spec, nil)
	_, err = deployment.Run(ctx)
	return err
}

// ListMachines returns all machines in the cluster.
func (c *Client) ListMachines(ctx context.Context) (api.MachineMembersList, error) {
	return c.client.ListMachines(ctx, nil)
}

// InspectMachine returns details about a specific machine.
func (c *Client) InspectMachine(ctx context.Context, nameOrID string) (any, error) {
	return c.client.InspectMachine(ctx, nameOrID)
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
