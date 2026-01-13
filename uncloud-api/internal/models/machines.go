package models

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
