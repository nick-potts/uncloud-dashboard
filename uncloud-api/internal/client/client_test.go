package client

import (
	"context"
	"testing"

	"github.com/stretchr/testify/assert"
)

func TestScaleService_ZeroReplicas(t *testing.T) {
	// Create a client with nil internal clients - we only test the validation
	// that happens before any RPC calls
	c := &Client{
		client:      nil,
		clusterConn: nil,
	}

	err := c.ScaleService(context.Background(), "any-service", 0)

	assert.Error(t, err)
	assert.Contains(t, err.Error(), "scaling to zero replicas is not supported")
}
