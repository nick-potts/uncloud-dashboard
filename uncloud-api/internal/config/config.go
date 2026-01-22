package config

import "os"

// Version is set at build time via ldflags.
var Version = "dev"

const (
	DefaultSocketPath  = "/run/uncloud/uncloud.sock"
	DefaultPort        = "8080"
	DefaultServiceName = "uncloud-api"
)

type Config struct {
	Port       string
	APIKey     string
	SocketPath string
	// TCPAddress is an alternative to SocketPath for connecting to uncloud via TCP (e.g., "127.0.0.1:51000").
	// Used for e2e testing with ucind clusters.
	TCPAddress string
	// ServiceName is the name of this service in the cluster.
	// Used to clean up exited containers on startup (when the service deploys itself).
	ServiceName string
}

func Load() (Config, error) {
	cfg := Config{
		Port:        getenvDefault("UNCLOUD_API_PORT", DefaultPort),
		APIKey:      os.Getenv("UNCLOUD_API_KEY"),
		SocketPath:  getenvDefault("UNCLOUD_SOCKET_PATH", DefaultSocketPath),
		TCPAddress:  os.Getenv("UNCLOUD_TCP_ADDRESS"),
		ServiceName: getenvDefault("UNCLOUD_SERVICE_NAME", DefaultServiceName),
	}
	return cfg, nil
}

func getenvDefault(key, def string) string {
	val := os.Getenv(key)
	if val == "" {
		return def
	}
	return val
}
