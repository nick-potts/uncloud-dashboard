BACKEND_DIR := backend
FRONTEND_DIR := frontend

all: build test

build:
	@echo "Building..."
	@cd $(BACKEND_DIR) && CGO_ENABLED=1 go build -o main cmd/api/main.go

run:
	@cd $(BACKEND_DIR) && go run cmd/api/main.go &
	@npm install --prefer-offline --no-fund --prefix ./$(FRONTEND_DIR)
	@npm run dev --prefix ./$(FRONTEND_DIR)

docker-run:
	@if docker compose up --build 2>/dev/null; then \
		: ; \
	else \
		echo "Falling back to Docker Compose V1"; \
		docker-compose up --build; \
	fi

docker-down:
	@if docker compose down 2>/dev/null; then \
		: ; \
	else \
		echo "Falling back to Docker Compose V1"; \
		docker-compose down; \
	fi

test:
	@echo "Testing..."
	@cd $(BACKEND_DIR) && go test ./... -v

clean:
	@echo "Cleaning..."
	@rm -f $(BACKEND_DIR)/main

watch:
	@cd $(BACKEND_DIR) && if command -v air > /dev/null; then \
            air; \
            echo "Watching...";\
        else \
            read -p "Go's 'air' is not installed on your machine. Do you want to install it? [Y/n] " choice; \
            if [ "$$choice" != "n" ] && [ "$$choice" != "N" ]; then \
                go install github.com/air-verse/air@latest; \
                air; \
                echo "Watching...";\
            else \
                echo "You chose not to install air. Exiting..."; \
                exit 1; \
            fi; \
        fi

.PHONY: all build run test clean watch
