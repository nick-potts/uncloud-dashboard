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

	uncloudclient "github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/client"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/config"
	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/httpapi"
)

func main() {
	openAPIFlag := flag.Bool("openapi", false, "Output OpenAPI spec to stdout and exit")
	flag.Parse()

	// Load config early so we can set up middleware before routes
	cfg, err := config.Load()
	if err != nil && !*openAPIFlag {
		log.Fatalf("failed to load config: %v", err)
	}

	router := chi.NewRouter()

	// Middleware must be defined before any routes (including huma's internal routes)
	if !*openAPIFlag {
		if cfg.APIKey == "" {
			log.Fatal("UNCLOUD_API_KEY environment variable is required")
		}
		router.Use(middleware.RequestID)
		router.Use(middleware.Recoverer)
		router.Use(middleware.Logger)
		router.Use(httpapi.APIKeyMiddleware(cfg.APIKey))
	}

	humaConfig := huma.DefaultConfig("Uncloud API", "1.0.0")
	humaConfig.Components.Schemas = huma.NewMapRegistry("#/components/schemas/", httpapi.SchemaNamer)
	humaConfig.Components.SecuritySchemes = map[string]*huma.SecurityScheme{
		"bearerAuth": {
			Type:         "http",
			Scheme:       "bearer",
			BearerFormat: "API Key",
		},
	}
	humaConfig.Components.Responses = map[string]*huma.Response{
		"Unauthorized": {
			Description: "Unauthorized",
		},
	}
	humaConfig.Security = []map[string][]string{{"bearerAuth": {}}}
	humaConfig.OnAddOperation = append(humaConfig.OnAddOperation, func(_ *huma.OpenAPI, op *huma.Operation) {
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
	})

	api := humachi.New(router, humaConfig)

	// For OpenAPI output, register routes with nil client and output spec
	if *openAPIFlag {
		httpapi.RegisterRoutes(api, nil)
		spec, err := json.MarshalIndent(api.OpenAPI(), "", "  ")
		if err != nil {
			log.Fatalf("Failed to marshal OpenAPI spec: %v", err)
		}
		fmt.Println(string(spec))
		return
	}

	// Server mode - connect via TCP if configured, otherwise Unix socket
	var client *uncloudclient.Client
	if cfg.TCPAddress != "" {
		log.Printf("Connecting to uncloud via TCP: %s", cfg.TCPAddress)
		client, err = uncloudclient.NewTCP(cfg.TCPAddress)
	} else {
		log.Printf("Connecting to uncloud via socket: %s", cfg.SocketPath)
		client, err = uncloudclient.New(cfg.SocketPath)
	}
	if err != nil {
		log.Fatalf("Failed to create uncloud client: %v", err)
	}
	defer func() {
		if err := client.Close(); err != nil {
			log.Printf("Error closing uncloud client: %v", err)
		}
	}()

	httpapi.RegisterRoutes(api, client)

	srv := &http.Server{
		Addr:    ":" + cfg.Port,
		Handler: router,
	}

	done := make(chan bool)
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

	log.Printf("Starting server on :%s", cfg.Port)
	if err := srv.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
		log.Fatalf("Server error: %v", err)
	}

	<-done
	log.Println("Server stopped")
}