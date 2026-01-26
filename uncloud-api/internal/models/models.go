package models

// HealthResponse is the response from the health check endpoint.
type HealthResponse struct {
	Status  string `json:"status"`
	Version string `json:"version,omitempty"`
	Error   string `json:"error,omitempty"`
}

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
	Volumes  []VolumeConfig    `json:"volumes,omitempty"`
}

// VolumeConfig defines a volume mount for a service container.
// Supports bind mounts (host_path), named volumes (volume_name), and tmpfs.
type VolumeConfig struct {
	// ContainerPath is the absolute path inside the container (required)
	ContainerPath string `json:"container_path"`

	// Type: bind, volume, or tmpfs (auto-detected if not specified)
	Type string `json:"type,omitempty"`

	// For bind mounts: absolute path on the host filesystem
	HostPath string `json:"host_path,omitempty"`

	// For named volumes: Docker volume name
	VolumeName string `json:"volume_name,omitempty"`

	// For tmpfs: size limit in bytes (optional)
	TmpfsSize int64 `json:"tmpfs_size,omitempty"`

	// ReadOnly indicates whether the volume should be mounted read-only
	ReadOnly bool `json:"read_only,omitempty"`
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

// ProvisionMachineRequest is the request body for provisioning a new machine.
// This orchestrates the full flow: SSH connect, get token, add to cluster, join.
type ProvisionMachineRequest struct {
	// SSH connection details
	Host    string `json:"host" doc:"SSH host address"`
	Port    int    `json:"port,omitempty" doc:"SSH port (default: 22)"`
	User    string `json:"user,omitempty" doc:"SSH username (default: root)"`
	SSHKey  string `json:"sshKey,omitempty" doc:"SSH private key content (PEM format)"`
	KeyPath string `json:"keyPath,omitempty" doc:"Path to SSH private key on the API server"`

	// Machine configuration
	Name     string `json:"name,omitempty" doc:"Name to assign to the machine"`
	PublicIP string `json:"publicIP,omitempty" doc:"Public IP: 'auto', empty for none, or specific IP"`
}

// MachineInfo contains information about a machine.
type MachineInfo struct {
	ID           string `json:"id"`
	Name         string `json:"name"`
	Subnet       string `json:"subnet,omitempty"`
	ManagementIP string `json:"managementIp,omitempty"`
	PublicIP     string `json:"publicIp,omitempty"`
}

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
