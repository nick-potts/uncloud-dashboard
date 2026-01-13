package models

// ScaleServiceRequest is the request body for scaling a service.
type ScaleServiceRequest struct {
	Replicas uint `json:"replicas"`
}

// OKResponse is a simple success response.
type OKResponse struct {
	OK bool `json:"ok"`
}

// HealthResponse is the response from the health check endpoint.
type HealthResponse struct {
	Status string `json:"status"`
	Error  string `json:"error,omitempty"`
}
