import {QueryClient} from "@tanstack/react-query";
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
