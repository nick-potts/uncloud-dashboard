package httpapi

import (
	"context"
	"net/http"

	"github.com/danielgtaylor/huma/v2"
	"google.golang.org/grpc/status"

	uc "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

type listServicesOutput struct {
	Body models.ListServicesResponse `body:"application/json"`
}

func registerServiceRoutes(hapi huma.API, client uc.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "listServices",
		Method:        http.MethodGet,
		Path:          "/services",
		Summary:       "List all services in the cluster",
		Tags:          []string{"services"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *struct{}) (*listServicesOutput, error) {
		resp, err := client.ListServices(ctx)
		if err != nil {
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to list services", err)
		}

		return &listServicesOutput{Body: *resp}, nil
	})
}