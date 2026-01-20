package httpapi

import (
	"context"
	"testing"

	"github.com/danielgtaylor/huma/v2"
	"github.com/danielgtaylor/huma/v2/adapters/humachi"
	"github.com/go-chi/chi/v5"
	"github.com/psviderski/uncloud/pkg/api"
	"github.com/stretchr/testify/mock"

	uc "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

func setupTestAPI(t *testing.T, client uc.UncloudClient) *chi.Mux {
	t.Helper()
	router := chi.NewRouter()
	cfg := huma.DefaultConfig("Test API", "1.0.0")
	cfg.Components.Schemas = huma.NewMapRegistry("#/components/schemas/", SchemaNamer)
	humaAPI := humachi.New(router, cfg)
	RegisterRoutes(humaAPI, client)
	return router
}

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

func (m *MockUncloudClient) ListMachines(ctx context.Context) (api.MachineMembersList, error) {
	args := m.Called(ctx)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).(api.MachineMembersList), args.Error(1)
}

func (m *MockUncloudClient) AddMachine(ctx context.Context, req *models.AddMachineRequest) (*models.AddMachineResponse, error) {
	args := m.Called(ctx, req)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).(*models.AddMachineResponse), args.Error(1)
}

func (m *MockUncloudClient) Deploy(ctx context.Context, req *models.DeployRequest) (*models.ListServicesResponse, error) {
	args := m.Called(ctx, req)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).(*models.ListServicesResponse), args.Error(1)
}

func (m *MockUncloudClient) ListServices(ctx context.Context) (*models.ListServicesResponse, error) {
	args := m.Called(ctx)
	if args.Get(0) == nil {
		return nil, args.Error(1)
	}
	return args.Get(0).(*models.ListServicesResponse), args.Error(1)
}
