package httpapi

import (
	"context"
	"errors"
	"net/http"

	"github.com/danielgtaylor/huma/v2"
	unapi "github.com/psviderski/uncloud/pkg/api"
	"google.golang.org/grpc/status"

	uc "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

type listMachinesOutput struct {
	Body unapi.MachineMembersList `body:"application/json"`
}

type inspectMachineInput struct {
	ID string `path:"id"`
}

type inspectMachineOutput struct {
	Body any `body:"application/json"`
}

type addMachineInput struct {
	Body models.AddMachineRequest `body:"application/json"`
}

type addMachineOutput struct {
	Body *models.AddMachineResponse `body:"application/json"`
}

type healthOutput struct {
	Body models.HealthResponse `body:"application/json"`
}

func registerMachineRoutes(hapi huma.API, client uc.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "list-machines",
		Method:        http.MethodGet,
		Path:          "/machines",
		Summary:       "List machines",
		Tags:          []string{"machines"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, _ *struct{}) (*listMachinesOutput, error) {
		machines, err := client.ListMachines(ctx)
		if err != nil {
			return nil, huma.Error500InternalServerError("failed to list machines", err)
		}

		return &listMachinesOutput{Body: machines}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "inspect-machine",
		Method:        http.MethodGet,
		Path:          "/machines/{id}",
		Summary:       "Inspect machine",
		Tags:          []string{"machines"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *inspectMachineInput) (*inspectMachineOutput, error) {
		machine, err := client.InspectMachine(ctx, input.ID)
		if err != nil {
			if errors.Is(err, unapi.ErrNotFound) {
				return nil, huma.Error404NotFound("machine not found")
			}
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to inspect machine", err)
		}

		return &inspectMachineOutput{Body: machine}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "add-machine",
		Method:        http.MethodPost,
		Path:          "/machines/add",
		Summary:       "Add machine",
		Tags:          []string{"machines"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *addMachineInput) (*addMachineOutput, error) {
		resp, err := client.AddMachine(ctx, &input.Body)
		if err != nil {
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to add machine", err)
		}

		return &addMachineOutput{Body: resp}, nil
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
		if err := client.Ping(ctx); err != nil {
			return &healthOutput{Body: models.HealthResponse{Status: "unhealthy", Error: err.Error()}}, nil
		}
		return &healthOutput{Body: models.HealthResponse{Status: "healthy"}}, nil
	})
}
