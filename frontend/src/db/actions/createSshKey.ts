import { createOptimisticAction } from "@tanstack/react-db";
import { createSshKey } from "@/api/sdk.gen";
import type { CreateSshKeyData } from "@/api/types.gen";
import { zSshKeyCreateRequest } from "@/api/zod.gen";
import type { SshKeysCollection } from "../collections/ssh-keys";

type CreateSshKeyParams = Pick<CreateSshKeyData, "path" | "body">;

export function createSshKeyAction(sshKeys: SshKeysCollection) {
  return createOptimisticAction<CreateSshKeyParams>({
    onMutate: (params) => {
      const { data: validated, error } = zSshKeyCreateRequest.safeParse(
        params.body,
      );
      if (error) {
        throw error;
      }

      sshKeys.insert({
        id: crypto.randomUUID(),
        workspace_id: params.path.workspace,
        name: validated.name,
      });
    },
    mutationFn: async (params) => {
      const key = await createSshKey({
        ...params,
        throwOnError: true,
      });
      await sshKeys.utils.refetch();
      return key.data;
    },
  });
}
