package main

import (
	"context"
	"encoding/json"
	"errors"
	"flag"
	"fmt"
	"log"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"github.com/danielgtaylor/huma/v2"
	"github.com/danielgtaylor/huma/v2/adapters/humachi"
	"github.com/go-chi/chi/v5"
	"github.com/go-chi/chi/v5/middleware"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/config"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/httpapi"
)

func main() {
	openAPIFlag := flag.Bool("openapi", false, "Output OpenAPI spec to stdout and exit")
	flag.Parse()

	cfg, err := config.Load()
	if err != nil && !*openAPIFlag {
		log.Fatalf("failed to load config: %v", err)
	}

	router := chi.NewRouter()

	if !*openAPIFlag {
		if cfg.APIKey == "" {
			log.Fatal("UNCLOUD_API_KEY environment variable is required")
		}
		router.Use(middleware.RequestID, middleware.Recoverer, middleware.Logger)
		router.Use(httpapi.APIKeyMiddleware(cfg.APIKey))
	}

	api := humachi.New(router, newHumaConfig())

	if *openAPIFlag {
		httpapi.RegisterRoutes(api, nil)
		outputOpenAPISpec(api)
		return
	}

	c, err := connectClient(cfg)
	if err != nil {
		log.Fatalf("Failed to create uncloud client: %v", err)
	}
	defer c.Close()

	// Clean up exited containers from previous deploys of this service.
	// This handles the case where uncloud-api deploys itself and gets killed
	// before it can remove its old container.
	// Run periodically for 5 minutes to catch containers that exit after startup.
	// NOTE: Early exit when running=1 only works for single-replica deploys.
	if cfg.ServiceName != "" {
		go func() {
			ticker := time.NewTicker(10 * time.Second)
			defer ticker.Stop()
			timeout := time.After(5 * time.Minute)

			for {
				select {
				case <-ticker.C:
					ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
					running, err := c.CleanupExitedContainers(ctx, cfg.ServiceName)
					cancel()
					if err != nil {
						log.Printf("Warning: failed to cleanup exited containers: %v", err)
						continue
					}
					if running == 1 {
						return
					}
				case <-timeout:
					return
				}
			}
		}()
	}

	httpapi.RegisterRoutes(api, c)
	runServer(cfg.Port, router)
}

func newHumaConfig() huma.Config {
	cfg := huma.DefaultConfig("Uncloud API", "1.0.0")
	cfg.Components.Schemas = huma.NewMapRegistry("#/components/schemas/", httpapi.SchemaNamer)
	cfg.Components.SecuritySchemes = map[string]*huma.SecurityScheme{
		"bearerAuth": {
			Type:         "http",
			Scheme:       "bearer",
			BearerFormat: "API Key",
		},
	}
	cfg.Components.Responses = map[string]*huma.Response{
		"Unauthorized": {Description: "Unauthorized"},
	}
	cfg.Security = []map[string][]string{{"bearerAuth": {}}}
	cfg.OnAddOperation = append(cfg.OnAddOperation, addUnauthorizedResponse)
	return cfg
}

func addUnauthorizedResponse(_ *huma.OpenAPI, op *huma.Operation) {
	if op.Path == "/health" {
		op.Security = []map[string][]string{}
		return
	}
	if op.Responses == nil {
		op.Responses = map[string]*huma.Response{}
	}
	if _, exists := op.Responses["401"]; !exists {
		op.Responses["401"] = &huma.Response{Ref: "#/components/responses/Unauthorized"}
	}
}

func outputOpenAPISpec(api huma.API) {
	spec, err := json.MarshalIndent(api.OpenAPI(), "", "  ")
	if err != nil {
		log.Fatalf("Failed to marshal OpenAPI spec: %v", err)
	}
	fmt.Println(string(spec))
}

func connectClient(cfg config.Config) (*client.Client, error) {
	if cfg.TCPAddress != "" {
		log.Printf("Connecting to uncloud via TCP: %s", cfg.TCPAddress)
		return client.NewTCP(cfg.TCPAddress)
	}
	log.Printf("Connecting to uncloud via socket: %s", cfg.SocketPath)
	return client.New(cfg.SocketPath)
}

func runServer(port string, handler http.Handler) {
	srv := &http.Server{
		Addr:    ":" + port,
		Handler: handler,
	}

	done := make(chan struct{})
	quit := make(chan os.Signal, 1)
	signal.Notify(quit, syscall.SIGINT, syscall.SIGTERM)

	go func() {
		<-quit
		log.Println("Shutting down server...")

		ctx, cancel := context.WithTimeout(context.Background(), 30*time.Second)
		defer cancel()

		if err := srv.Shutdown(ctx); err != nil {
			log.Fatalf("Server forced to shutdown: %v", err)
		}
		close(done)
	}()

	log.Printf("Starting server on :%s", port)
	if err := srv.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
		log.Fatalf("Server error: %v", err)
	}

	<-done
	log.Println("Server stopped")
}
