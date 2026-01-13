package httpapi

import (
	"net/http"
	"net/http/httptest"
	"testing"

	"github.com/stretchr/testify/assert"
)

func TestAPIKeyMiddleware(t *testing.T) {
	const validAPIKey = "test-api-key-12345"

	tests := []struct {
		name             string
		path             string
		authHeader       string
		wantStatus       int
		wantBodyContains string
	}{
		// Public endpoints - no auth required
		{
			name:       "health endpoint bypasses auth",
			path:       "/health",
			authHeader: "",
			wantStatus: http.StatusOK,
		},
		{
			name:       "docs endpoint bypasses auth",
			path:       "/docs",
			authHeader: "",
			wantStatus: http.StatusOK,
		},
		{
			name:       "openapi.json endpoint bypasses auth",
			path:       "/openapi.json",
			authHeader: "",
			wantStatus: http.StatusOK,
		},
		{
			name:       "openapi subpath bypasses auth",
			path:       "/openapi/v1",
			authHeader: "",
			wantStatus: http.StatusOK,
		},
		{
			name:       "schemas endpoint bypasses auth",
			path:       "/schemas/Service",
			authHeader: "",
			wantStatus: http.StatusOK,
		},

		// Protected endpoints - auth required
		{
			name:             "missing auth header returns 401",
			path:             "/services",
			authHeader:       "",
			wantStatus:       http.StatusUnauthorized,
			wantBodyContains: "missing authorization header",
		},
		{
			name:             "invalid auth format returns 401",
			path:             "/services",
			authHeader:       "Basic dXNlcjpwYXNz",
			wantStatus:       http.StatusUnauthorized,
			wantBodyContains: "invalid authorization header format",
		},
		{
			name:             "malformed auth header returns 401",
			path:             "/machines",
			authHeader:       "InvalidFormat",
			wantStatus:       http.StatusUnauthorized,
			wantBodyContains: "invalid authorization header format",
		},
		{
			name:             "invalid api key returns 401",
			path:             "/services",
			authHeader:       "Bearer wrong-key",
			wantStatus:       http.StatusUnauthorized,
			wantBodyContains: "invalid api key",
		},
		{
			name:       "valid bearer token allows request",
			path:       "/services",
			authHeader: "Bearer " + validAPIKey,
			wantStatus: http.StatusOK,
		},
		{
			name:       "bearer lowercase is accepted",
			path:       "/services",
			authHeader: "bearer " + validAPIKey,
			wantStatus: http.StatusOK,
		},
		{
			name:       "BEARER uppercase is accepted",
			path:       "/machines",
			authHeader: "BEARER " + validAPIKey,
			wantStatus: http.StatusOK,
		},
		{
			name:       "valid auth on machines endpoint",
			path:       "/machines/123",
			authHeader: "Bearer " + validAPIKey,
			wantStatus: http.StatusOK,
		},
		{
			name:             "machines endpoint without auth returns 401",
			path:             "/machines",
			authHeader:       "",
			wantStatus:       http.StatusUnauthorized,
			wantBodyContains: "missing authorization header",
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			// Create a simple handler that returns 200 OK
			handler := http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
				w.WriteHeader(http.StatusOK)
			})

			// Wrap with middleware
			wrapped := APIKeyMiddleware(validAPIKey)(handler)

			// Create request
			req := httptest.NewRequest(http.MethodGet, tt.path, nil)
			if tt.authHeader != "" {
				req.Header.Set("Authorization", tt.authHeader)
			}

			// Record response
			rec := httptest.NewRecorder()
			wrapped.ServeHTTP(rec, req)

			assert.Equal(t, tt.wantStatus, rec.Code)
			if tt.wantBodyContains != "" {
				assert.Contains(t, rec.Body.String(), tt.wantBodyContains)
			}
		})
	}
}

func TestAPIKeyMiddleware_EmptyAPIKey(t *testing.T) {
	handler := http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.WriteHeader(http.StatusOK)
	})

	wrapped := APIKeyMiddleware("")(handler)

	req := httptest.NewRequest(http.MethodGet, "/services", nil)
	req.Header.Set("Authorization", "Bearer ")

	rec := httptest.NewRecorder()
	wrapped.ServeHTTP(rec, req)

	// Empty key should still match empty bearer value
	assert.Equal(t, http.StatusOK, rec.Code)
}
