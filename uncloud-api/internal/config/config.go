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
}

func Load() (Config, error) {
	cfg := Config{
		Port:       getenvDefault("UNCLOUD_API_PORT", DefaultPort),
		APIKey:     os.Getenv("UNCLOUD_API_KEY"),
		SocketPath: getenvDefault("UNCLOUD_SOCKET_PATH", DefaultSocketPath),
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
