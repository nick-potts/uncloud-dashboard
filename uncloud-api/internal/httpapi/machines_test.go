package httpapi

import (
	"bytes"
	"encoding/json"
	"errors"
	"net/http"
	"net/http/httptest"
	"testing"

	"github.com/psviderski/uncloud/pkg/api"
	"github.com/stretchr/testify/assert"
	"github.com/stretchr/testify/mock"
	"github.com/stretchr/testify/require"
	"google.golang.org/grpc/codes"
	"google.golang.org/grpc/status"

	"github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/models"
)

func TestListMachines(t *testing.T) {
	tests := []struct {
		name       string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name: "returns machines list",
			mockSetup: func(m *MockUncloudClient) {
				m.On("ListMachines", mock.Anything).Return(api.MachineMembersList{}, nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name: "returns 500 on error",
			mockSetup: func(m *MockUncloudClient) {
				m.On("ListMachines", mock.Anything).Return(nil, errors.New("connection failed"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodGet, "/machines", nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}

func TestInspectMachine(t *testing.T) {
	tests := []struct {
		name       string
		machineID  string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name:      "returns machine details",
			machineID: "machine-1",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectMachine", mock.Anything, "machine-1").
					Return(map[string]any{"id": "machine-1", "name": "node-1"}, nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name:      "returns 404 for not found",
			machineID: "nonexistent",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectMachine", mock.Anything, "nonexistent").
					Return(nil, api.ErrNotFound)
			},
			wantStatus: http.StatusNotFound,
		},
		{
			name:      "returns 500 on internal error",
			machineID: "machine-error",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectMachine", mock.Anything, "machine-error").
					Return(nil, errors.New("internal error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name:      "returns 500 on gRPC status error",
			machineID: "machine-grpc",
			mockSetup: func(m *MockUncloudClient) {
				m.On("InspectMachine", mock.Anything, "machine-grpc").
					Return(nil, status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodGet, "/machines/"+tt.machineID, nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}

func TestHealthEndpoint(t *testing.T) {
	tests := []struct {
		name         string
		mockSetup    func(*MockUncloudClient)
		wantStatus   int
		wantHealthy  bool
		wantErrorMsg string
	}{
		{
			name: "returns healthy when ping succeeds",
			mockSetup: func(m *MockUncloudClient) {
				m.On("Ping", mock.Anything).Return(nil)
			},
			wantStatus:  http.StatusOK,
			wantHealthy: true,
		},
		{
			name: "returns unhealthy when ping fails",
			mockSetup: func(m *MockUncloudClient) {
				m.On("Ping", mock.Anything).Return(errors.New("daemon unreachable"))
			},
			wantStatus:   http.StatusOK,
			wantHealthy:  false,
			wantErrorMsg: "daemon unreachable",
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodGet, "/health", nil)
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)

			var resp models.HealthResponse
			err := json.Unmarshal(rec.Body.Bytes(), &resp)
			require.NoError(t, err)

			if tt.wantHealthy {
				assert.Equal(t, "healthy", resp.Status)
				assert.Empty(t, resp.Error)
			} else {
				assert.Equal(t, "unhealthy", resp.Status)
				assert.Equal(t, tt.wantErrorMsg, resp.Error)
			}

			mockClient.AssertExpectations(t)
		})
	}
}

func TestAddMachine(t *testing.T) {
	tests := []struct {
		name       string
		body       string
		mockSetup  func(*MockUncloudClient)
		wantStatus int
	}{
		{
			name: "successfully adds machine",
			body: `{"name":"new-node"}`,
			mockSetup: func(m *MockUncloudClient) {
				m.On("AddMachine", mock.Anything, mock.AnythingOfType("*models.AddMachineRequest")).
					Return(&models.AddMachineResponse{
						Machine: &models.MachineInfo{ID: "m-123", Name: "new-node"},
					}, nil)
			},
			wantStatus: http.StatusOK,
		},
		{
			name: "returns 500 on add failure",
			body: `{"name":"invalid"}`,
			mockSetup: func(m *MockUncloudClient) {
				m.On("AddMachine", mock.Anything, mock.AnythingOfType("*models.AddMachineRequest")).
					Return(nil, errors.New("failed to add machine"))
			},
			wantStatus: http.StatusInternalServerError,
		},
		{
			name: "returns 500 on gRPC status error",
			body: `{"name":"grpc-node"}`,
			mockSetup: func(m *MockUncloudClient) {
				m.On("AddMachine", mock.Anything, mock.AnythingOfType("*models.AddMachineRequest")).
					Return(nil, status.Error(codes.Internal, "grpc error"))
			},
			wantStatus: http.StatusInternalServerError,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			mockClient := new(MockUncloudClient)
			tt.mockSetup(mockClient)

			router := setupTestAPI(t, mockClient)

			req := httptest.NewRequest(http.MethodPost, "/machines/add", bytes.NewBufferString(tt.body))
			req.Header.Set("Content-Type", "application/json")
			rec := httptest.NewRecorder()

			router.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			mockClient.AssertExpectations(t)
		})
	}
}
