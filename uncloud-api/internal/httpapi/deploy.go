package httpapi

import (
	"context"
	"net/http"

	"github.com/danielgtaylor/huma/v2"
	"google.golang.org/grpc/status"

	uc "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

type deployInput struct {
	Body models.DeployRequest `body:"application/json"`
}

type deployOutput struct {
	Body models.ListServicesResponse `body:"application/json"`
}

func registerDeployRoutes(hapi huma.API, client uc.UncloudClient) {
	huma.Register(hapi, huma.Operation{
		OperationID:   "deploy",
		Method:        http.MethodPost,
		Path:          "/deploy",
		Summary:       "Deploy multiple services",
		Tags:          []string{"deploy"},
		DefaultStatus: http.StatusOK,
	}, func(ctx context.Context, input *deployInput) (*deployOutput, error) {
		resp, err := client.Deploy(ctx, &input.Body)
		if err != nil {
			if st, ok := status.FromError(err); ok {
				return nil, huma.NewError(http.StatusInternalServerError, st.Message())
			}
			return nil, huma.Error500InternalServerError("failed to deploy services", err)
		}

		return &deployOutput{Body: *resp}, nil
	})
}