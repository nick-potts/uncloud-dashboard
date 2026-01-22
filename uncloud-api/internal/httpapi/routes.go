package httpapi

import (
	"github.com/danielgtaylor/huma/v2"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
)

// RegisterRoutes wires all Huma routes.
func RegisterRoutes(api huma.API, c client.UncloudClient) {
	registerMachineRoutes(api, c)
	registerServiceRoutes(api, c)
	registerDeployRoutes(api, c)
}
