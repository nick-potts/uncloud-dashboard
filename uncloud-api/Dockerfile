FROM golang:1.25-alpine AS builder

ARG VERSION=dev

WORKDIR /app

# Install git for fetching dependencies
RUN apk add --no-cache git

# Copy go mod files
COPY go.mod go.sum ./
RUN go mod download

# Copy source code
COPY . .

# Build the binary with version
RUN CGO_ENABLED=0 GOOS=linux go build -ldflags "-X github.com/nick-potts/uncloud-dashboard/uncloud-api/internal/version.Version=${VERSION}" -o uncloud-api .

# Final stage
FROM alpine:latest

RUN apk add --no-cache ca-certificates

COPY --from=builder /app/uncloud-api /usr/local/bin/

EXPOSE 8080

ENTRYPOINT ["uncloud-api"]
