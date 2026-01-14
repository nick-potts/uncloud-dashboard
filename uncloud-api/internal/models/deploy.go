package models

// DeployRequest is the request body for deploying multiple services.
type DeployRequest struct {
	Services []ServiceConfig `json:"services"`
}

// ServiceConfig defines a service to deploy.
type ServiceConfig struct {
	Name     string            `json:"name"`
	Image    string            `json:"image"`
	Replicas int               `json:"replicas,omitempty"`
	Env      map[string]string `json:"env,omitempty"`
	Labels   map[string]string `json:"labels,omitempty"`
	Ports    []PortConfig      `json:"ports,omitempty"`
}

// PortConfig defines how a service port is exposed.
// Union type: use either HTTP/HTTPS (hostname-based) or TCP/UDP (port-based).
//
// For HTTP/HTTPS:
//   - Hostname required, PublishedPort not used
//
// For TCP/UDP:
//   - PublishedPort required, Hostname not used
type PortConfig struct {
	ContainerPort int    `json:"container_port"`
	Protocol      string `json:"protocol"` // http, https, tcp, udp

	// HTTP/HTTPS only: the hostname that routes to this service
	Hostname string `json:"hostname,omitempty"`

	// TCP/UDP only: the port exposed on the load balancer
	PublishedPort int `json:"published_port,omitempty"`
}

// DeployResponse is the response from deploying multiple services.
type DeployResponse struct {
	Services []ServiceResult `json:"services"`
}

// ServiceResult contains the result of deploying a single service.
type ServiceResult struct {
	Name   string `json:"name"`
	ID     string `json:"id,omitempty"`
	Status string `json:"status"` // created, updated, failed
	Error  string `json:"error,omitempty"`
}