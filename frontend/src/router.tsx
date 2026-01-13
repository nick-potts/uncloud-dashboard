import { createRouter } from '@tanstack/react-router'
import { setupRouterSsrQueryIntegration } from '@tanstack/react-router-ssr-query'

// Import the generated route tree
import { routeTree } from './routeTree.gen'
import { client } from './api/client.gen'
import { NotFound } from './components/NotFound'
import { ErrorComponent } from './components/ErrorComponent'
import { QueryClient } from '@tanstack/react-query'

// Create a new router instance
export const getRouter = () => {
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 1000 * 60, // 1 minute
      refetchOnWindowFocus: false,
    },
  },
});

  client.setConfig({
    headers: {
      'Accept': 'application/json',
    }
  })

  const router = createRouter({
    routeTree,
    context: { queryClient },
    defaultPreload: 'render',
    defaultNotFoundComponent: NotFound,
    defaultErrorComponent: ErrorComponent,
  })

  setupRouterSsrQueryIntegration({ router, queryClient: queryClient, wrapQueryClient: true })

  return router
}
