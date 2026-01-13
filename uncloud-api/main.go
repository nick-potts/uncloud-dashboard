package main

import (
	"context"
	"errors"
	"log"
	"net/http"
	"os"
	"os/signal"
	"reflect"
	"strings"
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
	cfg, err := config.Load()
	if err != nil {
		log.Fatalf("failed to load config: %v", err)
	}

	if cfg.APIKey == "" {
		log.Fatal("UNCLOUD_API_KEY environment variable is required")
	}

	client, err := uncloudclient.New(cfg.SocketPath)

	if err != nil {
		log.Fatalf("Failed to create uncloud client: %v", err)
	}
	defer func() {
		if err := client.Close(); err != nil {
			log.Printf("Error closing uncloud client: %v", err)
		}
	}()

	router := chi.NewRouter()
	router.Use(middleware.RequestID)
	router.Use(middleware.Recoverer)
	router.Use(middleware.Logger)

	// Allow chi-level auth middleware for non-Huma callers (keeps parity) and as a safety net.
	router.Use(httpapi.APIKeyMiddleware(cfg.APIKey))

	config := huma.DefaultConfig("Uncloud API", "1.0.0")
	config.Components.Schemas = huma.NewMapRegistry("#/components/schemas/", func(t reflect.Type, hint string) string {
		name := huma.DefaultSchemaNamer(t, hint)
		base := t
		for base.Kind() == reflect.Pointer || base.Kind() == reflect.Slice || base.Kind() == reflect.Array {
			base = base.Elem()
		}
		if base.Name() == "" || base.PkgPath() == "" {
			return name
		}
		parts := strings.Split(base.PkgPath(), "/")
		pkg := parts[len(parts)-1]
		pkgPrefix := strings.Title(pkg)
		listPrefix := "List" + base.Name()
		if strings.HasPrefix(name, listPrefix) {
			return "List" + pkgPrefix + base.Name()
		}
		return pkgPrefix + name
	})
	config.Components.SecuritySchemes = map[string]*huma.SecurityScheme{
		"bearerAuth": {
			Type:         "http",
			Scheme:       "bearer",
			BearerFormat: "API Key",
		},
	}
	config.Components.Responses = map[string]*huma.Response{
		"Unauthorized": {
			Description: "Unauthorized",
		},
	}
	config.Security = []map[string][]string{{"bearerAuth": {}}}
	config.OnAddOperation = append(config.OnAddOperation, func(_ *huma.OpenAPI, op *huma.Operation) {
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

	api := humachi.New(router, config)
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
