import { QueryClient } from "@tanstack/react-query";
import { createRouter } from "@tanstack/react-router";
import { setupRouterSsrQueryIntegration } from "@tanstack/react-router-ssr-query";
import { client } from "./api/client.gen";
import { ErrorComponent } from "./components/ErrorComponent";
import { NotFound } from "./components/NotFound";
import { createDB } from "./db";
// Import the generated route tree
import { routeTree } from "./routeTree.gen";

// Create a new router instance
export const getRouter = () => {
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 1000 * 60, // 1 minute
        refetchOnWindowFocus: false,
      },
      mutations: {
        onSuccess: () => {
          queryClient.invalidateQueries();
        },
      },
    },
  });

  client.setConfig({
    headers: {
      Accept: "application/json",
    },
  });

  // Debug: log all requests
  client.interceptors.request.use((request) => {
    console.log("[API Request]", request.method, request.url);
    return request;
  });

  // Debug: log all responses
  client.interceptors.response.use((response) => {
    console.log("[API Response]", response.url, response.status, response.data);
    return response;
  });

  // Wrap API errors in proper Error objects so the cause survives TanStack DB
  client.interceptors.error.use((error) => {
    if (error instanceof Error) {
      return error;
    }
    const message =
      typeof error === "object" && error !== null && "message" in error
        ? String((error as { message: unknown }).message)
        : "Request failed";
    const wrapped = new Error(message, { cause: error });
    return wrapped;
  });

  const db = createDB(queryClient, globalThis.Echo);

  const router = createRouter({
    routeTree,
    context: { queryClient, db, echo: globalThis.Echo },
    defaultPreload: "render",
    defaultNotFoundComponent: NotFound,
    defaultErrorComponent: ErrorComponent,
  });

  setupRouterSsrQueryIntegration({
    router,
    queryClient: queryClient,
    wrapQueryClient: true,
  });

  return router;
};
