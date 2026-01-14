package models

// ServiceInfo represents a service running in the cluster.
type ServiceInfo struct {
	ID         string       `json:"id"`
	Name       string       `json:"name"`
	Mode       string       `json:"mode"`
	Containers []Container  `json:"containers"`
	Ports      []PortConfig `json:"ports,omitempty"`
}

// Container represents a service container.
type Container struct {
	ID        string `json:"id"`
	MachineID string `json:"machine_id"`
	State     string `json:"state"`
	Image     string `json:"image"`
}

// ListServicesResponse is the response from listing services.
type ListServicesResponse struct {
	Services []ServiceInfo `json:"services"`
}