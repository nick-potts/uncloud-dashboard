package httpapi

import (
	"context"
	"net/http"

	"github.com/danielgtaylor/huma/v2"
	unapi "github.com/psviderski/uncloud/pkg/api"
	"google.golang.org/grpc/status"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/config"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

// Request/response types for machine endpoints
type (
	listMachinesOutput struct {
		Body unapi.MachineMembersList `body:"application/json"`
	}

	provisionMachineInput struct {
		Body models.ProvisionMachineRequest `body:"application/json"`
	}

	healthOutput struct {
		Body models.HealthResponse `body:"application/json"`
	}
)

// Request/response types for service endpoints
type listServicesOutput struct {
	Body models.ListServicesResponse `body:"application/json"`
}

// Request/response types for deploy endpoints
type (
	deployInput struct {
		Body models.DeployRequest `body:"application/json"`
	}

	deployOutput struct {
		Body models.ListServicesResponse `body:"application/json"`
	}
)

// internalError converts errors to Huma errors, extracting gRPC status messages when available.
func internalError(msg string, err error) error {
	if st, ok := status.FromError(err); ok {
		return huma.NewError(http.StatusInternalServerError, st.Message())
	}
	return huma.Error500InternalServerError(msg, err)
}

func registerMachineRoutes(hapi huma.API, c client.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "list-machines",
		Method:        http.MethodGet,
		Path:          "/machines",
		Summary:       "List machines",
		Tags:          []string{"machines"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, _ *struct{}) (*listMachinesOutput, error) {
		machines, err := c.ListMachines(ctx)
		if err != nil {
			return nil, huma.Error500InternalServerError("failed to list machines", err)
		}
		return &listMachinesOutput{Body: machines}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "provision-machine",
		Method:        http.MethodPost,
		Path:          "/machines/provision",
		Summary:       "Provision and add a new machine via SSH",
		Description:   "Connects to a remote machine via SSH, gets its token, adds it to the cluster, and initiates cluster join. The machine must have uncloudd already installed and running.",
		Tags:          []string{"machines"},
		DefaultStatus: http.StatusCreated,
	}, func(ctx context.Context, input *provisionMachineInput) (*struct{}, error) {
		if err := c.ProvisionMachine(ctx, &input.Body); err != nil {
			return nil, internalError("failed to provision machine", err)
		}
		return nil, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "health",
		Method:        http.MethodGet,
		Path:          "/health",
		Summary:       "Health check",
		Tags:          []string{"health"},
		DefaultStatus: http.StatusOK,
		Security:      []map[string][]string{},
	}, func(ctx context.Context, _ *struct{}) (*healthOutput, error) {
		if err := c.Ping(ctx); err != nil {
			return &healthOutput{Body: models.HealthResponse{
				Status:  "unhealthy",
				Version: config.Version,
				Error:   err.Error(),
			}}, nil
		}
		return &healthOutput{Body: models.HealthResponse{
			Status:  "healthy",
			Version: config.Version,
		}}, nil
	})
}

func registerServiceRoutes(hapi huma.API, c client.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "listServices",
		Method:        http.MethodGet,
		Path:          "/services",
		Summary:       "List all services in the cluster",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, _ *struct{}) (*listServicesOutput, error) {
		resp, err := c.ListServices(ctx)
		if err != nil {
			return nil, internalError("failed to list services", err)
		}
		return &listServicesOutput{Body: *resp}, nil
	})
}

func registerDeployRoutes(hapi huma.API, c client.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "deploy",
		Method:        http.MethodPost,
		Path:          "/deploy",
		Summary:       "Deploy multiple services",
		Tags:          []string{"deploy"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *deployInput) (*deployOutput, error) {
		resp, err := c.Deploy(ctx, &input.Body)
		if err != nil {
			return nil, internalError("failed to deploy services", err)
		}
		return &deployOutput{Body: *resp}, nil
	})
}
