package httpapi

import (
	"context"

	"github.com/psviderski/uncloud/pkg/api"
	"github.com/stretchr/testify/mock"

	uc "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

// MockUncloudClient is a mock implementation of UncloudClient for testing.
type MockUncloudClient struct {
	mock.Mock
}

// Ensure MockUncloudClient implements UncloudClient
var _ uc.UncloudClient = (*MockUncloudClient)(nil)

func (m *MockUncloudClient) Close() error {
	args := m.Called()
	return args.Error(0)
}

func (m *MockUncloudClient) Ping(ctx context.Context) error {
	args := m.Called(ctx)
	return args.Error(0)
}

func (m *MockUncloudClient) ListServices(ctx context.Context) ([]api.Service, error) {
	args := m.Called(ctx)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).([]api.Service), args.Error(1)
}

func (m *MockUncloudClient) InspectService(ctx context.Context, nameOrID string) (api.Service, error) {
	args := m.Called(ctx, nameOrID)
	return args.Get(0).(api.Service), args.Error(1)
}

func (m *MockUncloudClient) RunService(ctx context.Context, spec api.ServiceSpec) (api.RunServiceResponse, error) {
	args := m.Called(ctx, spec)
	return args.Get(0).(api.RunServiceResponse), args.Error(1)
}

func (m *MockUncloudClient) RemoveService(ctx context.Context, nameOrID string) error {
	args := m.Called(ctx, nameOrID)
	return args.Error(0)
}

func (m *MockUncloudClient) StopService(ctx context.Context, nameOrID string) error {
	args := m.Called(ctx, nameOrID)
	return args.Error(0)
}

func (m *MockUncloudClient) StartService(ctx context.Context, nameOrID string) error {
	args := m.Called(ctx, nameOrID)
	return args.Error(0)
}

func (m *MockUncloudClient) ScaleService(ctx context.Context, nameOrID string, replicas uint) error {
	args := m.Called(ctx, nameOrID, replicas)
	return args.Error(0)
}

func (m *MockUncloudClient) ListMachines(ctx context.Context) (api.MachineMembersList, error) {
	args := m.Called(ctx)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).(api.MachineMembersList), args.Error(1)
}

func (m *MockUncloudClient) InspectMachine(ctx context.Context, nameOrID string) (any, error) {
	args := m.Called(ctx, nameOrID)
	return args.Get(0), args.Error(1)
}

func (m *MockUncloudClient) AddMachine(ctx context.Context, req *models.AddMachineRequest) (*models.AddMachineResponse, error) {
	args := m.Called(ctx, req)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).(*models.AddMachineResponse), args.Error(1)
}
