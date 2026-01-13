package httpapi

import (
	"bytes"
	"encoding/json"
	"errors"
	"net/http"
	"net/http/httptest"
	"reflect"
	"strings"
	"testing"

	"github.com/danielgtaylor/huma/v2"
	"github.com/danielgtaylor/huma/v2/adapters/humachi"
	"github.com/go-chi/chi/v5"
	"github.com/psviderski/uncloud/pkg/api"
	"github.com/stretchr/testify/assert"
	"github.com/stretchr/testify/mock"
	"github.com/stretchr/testify/require"
	"google.golang.org/grpc/codes"
	"google.golang.org/grpc/status"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

// setupTestAPI creates a test API with mock client
func setupTestAPI(t *testing.T, mockClient *MockUncloudClient) *chi.Mux {
	t.Helper()
	router := chi.NewRouter()
	config := huma.DefaultConfig("Test API", "1.0.0")

	// Use custom schema namer to avoid type name collisions (same as main.go)
	config.Components.Schemas = huma.NewMapRegistry("#/components/schemas/", func(typ reflect.Type, hint string) string {
		name := huma.DefaultSchemaNamer(typ, hint)
		base := typ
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

	humaAPI := humachi.New(router, config)

	RegisterRoutes(humaAPI, mockClient)

	return router
}

func TestListServices(t *testing.T) {
	tests := []struct {
		name         string
		mockSetup    func(*MockUncloudClient)
		wantStatus   int
		wantServices int
	}{
		{
			name: "returns empty list when no services",
			mockSetup: func(m *MockUncloudClient) {
				m.On("ListServices", mock.Anything).Return([]api.Service{}, nil)
			},
			wantStatus:   http.StatusOK,
			wantServices: 0,
		},
		{
			name: "returns services list",
			mockSetup: func(m *MockUncloudClient) {
				services := []api.Service{
					{ID: "svc-1", Name: "web"},
					{ID: "svc-2", Name: "api"},
				}
				m.On("ListServices", mock.Anything).Return(services, nil)
			},
			wantStatus:   http.StatusOK,
			wantServices: 2,
		},
		{
			name: "returns 500 on client error",
			mockSetup: func(m *MockUncloudClient) {
				m.On("ListServices", mock.Anything).Return(nil, errors.New("connection failed"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodGet, "/services", nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)

			if tt.wantStatus == http.StatusOK {
				var services []api.Service
				err := json.Unmarshal(rec.Body.Bytes(), &services)
				require.NoError(t, err)
				assert.Len(t, services, tt.wantServices)
			}

			mockClient.AssertExpectations(t)
		})
	}
}

func TestInspectService(t *testing.T) {
	tests := []struct {
		name       string
		serviceID  string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name:      "returns service details",
			serviceID: "svc-123",
			mockSetup: func(m *MockUncloudClient) {
				svc := api.Service{
					ID:   "svc-123",
					Name: "web-app",
				}
				m.On("InspectService", mock.Anything, "svc-123").Return(svc, nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name:      "returns 404 for not found",
			serviceID: "nonexistent",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectService", mock.Anything, "nonexistent").
					Return(api.Service{}, api.ErrNotFound)
			},
			wantStatus: http.StatusNotFound,
		},
		{
			name:      "returns 500 on internal error",
			serviceID: "svc-123",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectService", mock.Anything, "svc-123").
					Return(api.Service{}, errors.New("internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name:      "returns 500 on gRPC status error",
			serviceID: "svc-grpc",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectService", mock.Anything, "svc-grpc").
					Return(api.Service{}, status.Error(codes.Internal, "grpc internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodGet, "/services/"+tt.serviceID, nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}

func TestDeployService(t *testing.T) {
	// Valid service spec with required empty objects initialized
	validSpec := api.ServiceSpec{
		Name: "my-service",
		Container: api.ContainerSpec{
			Image: "nginx:latest",
			Env:   map[string]string{},
			LogDriver: &api.LogDriver{
				Options: map[string]string{},
			},
		},
	}

	tests := []struct {
		name       string
		body       api.ServiceSpec
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name: "successfully deploys service",
			body: validSpec,
			mockSetup: func(m *MockUncloudClient) {
				m.On("RunService", mock.Anything, mock.AnythingOfType("api.ServiceSpec")).
					Return(api.RunServiceResponse{ID: "new-svc", Name: "my-service"}, nil)
			},
			wantStatus: http.StatusCreated,
		},
		{
			name: "returns 500 on deploy failure",
			body: validSpec,
			mockSetup: func(m *MockUncloudClient) {
				m.On("RunService", mock.Anything, mock.AnythingOfType("api.ServiceSpec")).
					Return(api.RunServiceResponse{}, errors.New("image not found"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name: "returns 500 on gRPC status error",
			body: validSpec,
			mockSetup: func(m *MockUncloudClient) {
				m.On("RunService", mock.Anything, mock.AnythingOfType("api.ServiceSpec")).
					Return(api.RunServiceResponse{}, status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			bodyBytes, err := json.Marshal(tt.body)
			require.NoError(t, err)

			req := httptest.NewRequest(http.MethodPost, "/services", bytes.NewReader(bodyBytes))
			req.Header.Set("Content-Type", "application/json")
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			if rec.Code != tt.wantStatus {
				t.Logf("Response body: %s", rec.Body.String())
			}
			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}

func TestRemoveService(t *testing.T) {
	tests := []struct {
		name       string
		serviceID  string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
		wantOK     bool
	}{
		{
			name:      "successfully removes service",
			serviceID: "svc-to-remove",
			mockSetup: func(m *MockUncloudClient) {
				m.On("RemoveService", mock.Anything, "svc-to-remove").Return(nil)
			},
			wantStatus: http.StatusOK,
			wantOK:     true,
		},
		{
			name:      "returns 404 when service not found",
			serviceID: "nonexistent",
			mockSetup: func(m *MockUncloudClient) {
				m.On("RemoveService", mock.Anything, "nonexistent").Return(api.ErrNotFound)
			},
			wantStatus: http.StatusNotFound,
		},
		{
			name:      "returns 500 on internal error",
			serviceID: "svc-error",
			mockSetup: func(m *MockUncloudClient) {
				m.On("RemoveService", mock.Anything, "svc-error").Return(errors.New("internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name:      "returns 500 on gRPC status error",
			serviceID: "svc-grpc",
			mockSetup: func(m *MockUncloudClient) {
				m.On("RemoveService", mock.Anything, "svc-grpc").Return(status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodDelete, "/services/"+tt.serviceID, nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)

			if tt.wantOK {
				var resp models.OKResponse
				err := json.Unmarshal(rec.Body.Bytes(), &resp)
				require.NoError(t, err)
				assert.True(t, resp.OK)
			}

			mockClient.AssertExpectations(t)
		})
	}
}

func TestStartService(t *testing.T) {
	tests := []struct {
		name       string
		serviceID  string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name:      "successfully starts service",
			serviceID: "svc-1",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StartService", mock.Anything, "svc-1").Return(nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name:      "returns 404 for not found",
			serviceID: "nonexistent",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StartService", mock.Anything, "nonexistent").Return(api.ErrNotFound)
			},
			wantStatus: http.StatusNotFound,
		},
		{
			name:      "returns 500 on internal error",
			serviceID: "svc-error",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StartService", mock.Anything, "svc-error").Return(errors.New("internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name:      "returns 500 on gRPC status error",
			serviceID: "svc-grpc",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StartService", mock.Anything, "svc-grpc").Return(status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodPost, "/services/"+tt.serviceID+"/start", nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}

func TestStopService(t *testing.T) {
	tests := []struct {
		name       string
		serviceID  string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name:      "successfully stops service",
			serviceID: "svc-1",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StopService", mock.Anything, "svc-1").Return(nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name:      "returns 404 for not found",
			serviceID: "nonexistent",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StopService", mock.Anything, "nonexistent").Return(api.ErrNotFound)
			},
			wantStatus: http.StatusNotFound,
		},
		{
			name:      "returns 500 on internal error",
			serviceID: "svc-error",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StopService", mock.Anything, "svc-error").Return(errors.New("internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name:      "returns 500 on gRPC status error",
			serviceID: "svc-grpc",
			mockSetup: func(m *MockUncloudClient) {
				m.On("StopService", mock.Anything, "svc-grpc").Return(status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodPost, "/services/"+tt.serviceID+"/stop", nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}

func TestScaleService(t *testing.T) {
	tests := []struct {
		name       string
		serviceID  string
		replicas   uint
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name:      "successfully scales service",
			serviceID: "svc-1",
			replicas:  3,
			mockSetup: func(m *MockUncloudClient) {
				m.On("ScaleService", mock.Anything, "svc-1", uint(3)).Return(nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name:      "returns 404 for unknown service",
			serviceID: "unknown",
			replicas:  2,
			mockSetup: func(m *MockUncloudClient) {
				m.On("ScaleService", mock.Anything, "unknown", uint(2)).Return(api.ErrNotFound)
			},
			wantStatus: http.StatusNotFound,
		},
		{
			name:      "returns 500 on internal error",
			serviceID: "svc-error",
			replicas:  5,
			mockSetup: func(m *MockUncloudClient) {
				m.On("ScaleService", mock.Anything, "svc-error", uint(5)).Return(errors.New("internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name:      "returns 500 on gRPC status error",
			serviceID: "svc-grpc",
			replicas:  4,
			mockSetup: func(m *MockUncloudClient) {
				m.On("ScaleService", mock.Anything, "svc-grpc", uint(4)).Return(status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			body := models.ScaleServiceRequest{Replicas: tt.replicas}
			bodyBytes, _ := json.Marshal(body)

			req := httptest.NewRequest(http.MethodPost, "/services/"+tt.serviceID+"/scale", bytes.NewReader(bodyBytes))
			req.Header.Set("Content-Type", "application/json")
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}
