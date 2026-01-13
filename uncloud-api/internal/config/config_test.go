package config

import (
	"os"
	"testing"

	"github.com/stretchr/testify/assert"
	"github.com/stretchr/testify/require"
)

func TestLoad(t *testing.T) {
	tests := []struct {
		name       string
		envVars    map[string]string
		wantConfig Config
	}{
		{
			name:    "uses defaults when no env vars set",
			envVars: map[string]string{},
			wantConfig: Config{
				Port:       DefaultPort,
				APIKey:     "",
				SocketPath: DefaultSocketPath,
			},
		},
		{
			name: "uses custom values from env vars",
			envVars: map[string]string{
				"UNCLOUD_API_PORT":    "9090",
				"UNCLOUD_API_KEY":     "secret-key",
				"UNCLOUD_SOCKET_PATH": "/custom/path.sock",
			},
			wantConfig: Config{
				Port:       "9090",
				APIKey:     "secret-key",
				SocketPath: "/custom/path.sock",
			},
		},
		{
			name: "partial env vars use defaults for missing",
			envVars: map[string]string{
				"UNCLOUD_API_KEY": "my-key",
			},
			wantConfig: Config{
				Port:       DefaultPort,
				APIKey:     "my-key",
				SocketPath: DefaultSocketPath,
			},
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			// Save current env vars
			savedPort := os.Getenv("UNCLOUD_API_PORT")
			savedKey := os.Getenv("UNCLOUD_API_KEY")
			savedSocket := os.Getenv("UNCLOUD_SOCKET_PATH")

			// Clear and set env vars
			os.Unsetenv("UNCLOUD_API_PORT")
			os.Unsetenv("UNCLOUD_API_KEY")
			os.Unsetenv("UNCLOUD_SOCKET_PATH")

			for k, v := range tt.envVars {
				os.Setenv(k, v)
			}

			// Test
			cfg, err := Load()
			require.NoError(t, err)
			assert.Equal(t, tt.wantConfig, cfg)

			// Restore env vars
			if savedPort != "" {
				os.Setenv("UNCLOUD_API_PORT", savedPort)
			}
			if savedKey != "" {
				os.Setenv("UNCLOUD_API_KEY", savedKey)
			}
			if savedSocket != "" {
				os.Setenv("UNCLOUD_SOCKET_PATH", savedSocket)
			}
		})
	}
}

func TestGetenvDefault(t *testing.T) {
	tests := []struct {
		name     string
		key      string
		envValue string
		def      string
		want     string
	}{
		{
			name:     "returns env value when set",
			key:      "TEST_VAR_CUSTOM",
			envValue: "custom",
			def:      "default",
			want:     "custom",
		},
		{
			name:     "returns default when not set",
			key:      "UNSET_VAR_12345",
			envValue: "",
			def:      "default",
			want:     "default",
		},
		{
			name:     "returns default for empty string value",
			key:      "EMPTY_VAR_12345",
			envValue: "",
			def:      "fallback",
			want:     "fallback",
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			os.Unsetenv(tt.key)
			if tt.envValue != "" {
				os.Setenv(tt.key, tt.envValue)
				defer os.Unsetenv(tt.key)
			}

			got := getenvDefault(tt.key, tt.def)
			assert.Equal(t, tt.want, got)
		})
	}
}
