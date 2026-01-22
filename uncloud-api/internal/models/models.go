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

// AddMachineRequest is the request body for adding a machine to the cluster.
type AddMachineRequest struct {
	Name     string         `json:"name,omitempty"`
	Network  *NetworkConfig `json:"network,omitempty"`
	PublicIP *IP            `json:"publicIp,omitempty"`
}

// AddMachineResponse is the response from adding a machine.
type AddMachineResponse struct {
	Machine *MachineInfo `json:"machine,omitempty"`
}

// MachineInfo contains information about a machine.
type MachineInfo struct {
	ID       string         `json:"id,omitempty"`
	Name     string         `json:"name,omitempty"`
	Network  *NetworkConfig `json:"network,omitempty"`
	PublicIP *IP            `json:"publicIp,omitempty"`
}

// NetworkConfig contains network configuration for a machine.
type NetworkConfig struct {
	Subnet       *IPPrefix `json:"subnet,omitempty"`
	ManagementIP *IP       `json:"managementIp,omitempty"`
	Endpoints    []IPPort  `json:"endpoints,omitempty"`
	PublicKey    string    `json:"publicKey,omitempty"`
}

// IP represents an IP address.
type IP struct {
	IP string `json:"ip,omitempty"`
}

// IPPort represents an IP address and port combination.
type IPPort struct {
	IP   *IP    `json:"ip,omitempty"`
	Port uint32 `json:"port,omitempty"`
}

// IPPrefix represents an IP prefix (CIDR).
type IPPrefix struct {
	IP   *IP    `json:"ip,omitempty"`
	Bits uint32 `json:"bits,omitempty"`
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
