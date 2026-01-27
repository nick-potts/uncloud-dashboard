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

	// Machine operations
	ListMachines(ctx context.Context) (api.MachineMembersList, error)
	ProvisionMachine(ctx context.Context, req *models.ProvisionMachineRequest) error

	// Deploy operations
	Deploy(ctx context.Context, req *models.DeployRequest) (*models.ListServicesResponse, error)

	// Service operations
	ListServices(ctx context.Context) (*models.ListServicesResponse, error)

	// Delete Machine
	DeleteMachine(ctx context.Context, id string) error
}

// Ensure Client implements UncloudClient
var _ UncloudClient = (*Client)(nil)
