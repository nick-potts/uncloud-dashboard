import { createService } from "@/api/sdk.gen";
import type { CreateServiceData, ServiceResource } from "@/api/types.gen";
import type { ServicesCollection } from "../collections/services";

export function createServiceAction(services: ServicesCollection) {
	return async (
		data: Pick<CreateServiceData, "path" | "body">,
	): Promise<ServiceResource> => {
		const { data: service } = await createService({
			...data,
			throwOnError: true,
		});

		// Update the services collection
		services.utils.writeUpsert(service);

		return service;
	};
}
