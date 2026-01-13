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

type listServicesOutput struct {
	Body []unapi.Service `body:"application/json"`
}

type inspectServiceInput struct {
	ID string `path:"id"`
}

type inspectServiceOutput struct {
	Body unapi.Service `body:"application/json"`
}

type deployServiceInput struct {
	Body unapi.ServiceSpec `body:"application/json"`
}

type deployServiceOutput struct {
	Body unapi.RunServiceResponse `body:"application/json"`
}

type serviceActionInput struct {
	ID string `path:"id"`
}

type okOutput struct {
	Body models.OKResponse `body:"application/json"`
}

type scaleServiceInput struct {
	ID   string                    `path:"id"`
	Body models.ScaleServiceRequest `body:"application/json"`
}

type scaleServiceOutput struct {
	Body models.OKResponse `body:"application/json"`
}

func registerServiceRoutes(hapi huma.API, client uc.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "list-services",
		Method:        http.MethodGet,
		Path:          "/services",
		Summary:       "List services",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, _ *struct{}) (*listServicesOutput, error) {
		services, err := client.ListServices(ctx)
		if err != nil {
			return nil, huma.Error500InternalServerError("failed to list services", err)
		}

		return &listServicesOutput{Body: services}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "inspect-service",
		Method:        http.MethodGet,
		Path:          "/services/{id}",
		Summary:       "Inspect service",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *inspectServiceInput) (*inspectServiceOutput, error) {
		svc, err := client.InspectService(ctx, input.ID)
		if err != nil {
			if errors.Is(err, unapi.ErrNotFound) {
				return nil, huma.Error404NotFound("service not found")
			}
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to inspect service", err)
		}

		return &inspectServiceOutput{Body: svc}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "deploy-service",
		Method:        http.MethodPost,
		Path:          "/services",
		Summary:       "Deploy service",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusCreated,
	}, func(ctx context.Context, input *deployServiceInput) (*deployServiceOutput, error) {
		resp, err := client.RunService(ctx, input.Body)
		if err != nil {
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to deploy service", err)
		}

		return &deployServiceOutput{Body: resp}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "remove-service",
		Method:        http.MethodDelete,
		Path:          "/services/{id}",
		Summary:       "Remove service",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *serviceActionInput) (*okOutput, error) {
		if err := client.RemoveService(ctx, input.ID); err != nil {
			if errors.Is(err, unapi.ErrNotFound) {
				return nil, huma.Error404NotFound("service not found")
			}
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to remove service", err)
		}

		return &okOutput{Body: models.OKResponse{OK: true}}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "start-service",
		Method:        http.MethodPost,
		Path:          "/services/{id}/start",
		Summary:       "Start service",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *serviceActionInput) (*okOutput, error) {
		if err := client.StartService(ctx, input.ID); err != nil {
			if errors.Is(err, unapi.ErrNotFound) {
				return nil, huma.Error404NotFound("service not found")
			}
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to start service", err)
		}

		return &okOutput{Body: models.OKResponse{OK: true}}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "stop-service",
		Method:        http.MethodPost,
		Path:          "/services/{id}/stop",
		Summary:       "Stop service",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *serviceActionInput) (*okOutput, error) {
		if err := client.StopService(ctx, input.ID); err != nil {
			if errors.Is(err, unapi.ErrNotFound) {
				return nil, huma.Error404NotFound("service not found")
			}
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to stop service", err)
		}

		return &okOutput{Body: models.OKResponse{OK: true}}, nil
	})

	huma.Register(hapi, huma.Operation{
		OperationID:   "scale-service",
		Method:        http.MethodPost,
		Path:          "/services/{id}/scale",
		Summary:       "Scale service",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *scaleServiceInput) (*scaleServiceOutput, error) {
		if err := client.ScaleService(ctx, input.ID, input.Body.Replicas); err != nil {
			if errors.Is(err, unapi.ErrNotFound) {
				return nil, huma.Error404NotFound("service not found")
			}
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to scale service", err)
		}

		return &scaleServiceOutput{Body: models.OKResponse{OK: true}}, nil
	})
}
