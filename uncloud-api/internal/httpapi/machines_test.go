package httpapi

import (
	"encoding/json"
	"errors"
	"net/http"
	"net/http/httptest"
	"testing"

	"github.com/psviderski/uncloud/pkg/api"
	"github.com/stretchr/testify/assert"
	"github.com/stretchr/testify/mock"
	"github.com/stretchr/testify/require"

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

			assert.NotEmpty(t, resp.Version)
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

