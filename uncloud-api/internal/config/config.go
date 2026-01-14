package config

import "os"

const (
	DefaultSocketPath = "/run/uncloud/uncloud.sock"
	DefaultPort       = "8080"
)

type Config struct {
	Port       string
	APIKey     string
	SocketPath string
	// TCPAddress is an alternative to SocketPath for connecting to uncloud via TCP (e.g., "127.0.0.1:51000").
	// Used for e2e testing with ucind clusters.
	TCPAddress string
}

func Load() (Config, error) {
	cfg := Config{
		Port:       getenvDefault("UNCLOUD_API_PORT", DefaultPort),
		APIKey:     os.Getenv("UNCLOUD_API_KEY"),
		SocketPath: getenvDefault("UNCLOUD_SOCKET_PATH", DefaultSocketPath),
		TCPAddress: os.Getenv("UNCLOUD_TCP_ADDRESS"),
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