import { createProvisioning } from "@/api/sdk.gen";
import type {
	CreateProvisioningData,
	ProvisioningResource,
} from "@/api/types.gen";
import type { ProvisioningsCollection } from "../collections/provisionings";

export type ProvisioningData = CreateProvisioningData['body'];
export function createProvisioningAction(
	provisionings: ProvisioningsCollection,
) {
	return async (
		data: Pick<CreateProvisioningData, "path" | "body">,
	): Promise<ProvisioningResource> => {
		const { data: provisioning } = await createProvisioning({
			...data,
			throwOnError: true,
		});

		// Update the provisionings collection
		provisionings.utils.writeUpsert(provisioning);

		return provisioning;
	};
}