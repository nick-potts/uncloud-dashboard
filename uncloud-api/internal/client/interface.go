package client

import (
	"context"

	"github.com/psviderski/uncloud/pkg/api"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

// UncloudClient defines the interface for uncloud operations.
// This enables mocking for HTTP handler tests.
type UncloudClient interface {
	Close() error
	Ping(ctx context.Context) error

	// Service operations
	ListServices(ctx context.Context) ([]api.Service, error)
	InspectService(ctx context.Context, nameOrID string) (api.Service, error)
	RunService(ctx context.Context, spec api.ServiceSpec) (api.RunServiceResponse, error)
	RemoveService(ctx context.Context, nameOrID string) error
	StopService(ctx context.Context, nameOrID string) error
	StartService(ctx context.Context, nameOrID string) error
	ScaleService(ctx context.Context, nameOrID string, replicas uint) error

	// Machine operations
	ListMachines(ctx context.Context) (api.MachineMembersList, error)
	InspectMachine(ctx context.Context, nameOrID string) (any, error)
	AddMachine(ctx context.Context, req *models.AddMachineRequest) (*models.AddMachineResponse, error)
}

// Ensure Client implements UncloudClient
var _ UncloudClient = (*Client)(nil)
