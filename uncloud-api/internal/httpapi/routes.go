package httpapi

import (
	"github.com/danielgtaylor/huma/v2"

	uc "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
)

// RegisterRoutes wires all Huma routes.
func RegisterRoutes(api huma.API, client uc.UncloudClient) {
	registerServiceRoutes(api, client)
	registerMachineRoutes(api, client)
}
