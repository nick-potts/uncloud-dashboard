import type { NodeDimentions } from "@/api/types.gen";

/**
 * Optimistic node dimensions used before server response.
 * Server is authoritative - these should match backend defaults.
 * @see app/Models/Service.php width() and height()
 */
export const NODE_DIMENSIONS = {
  service: { width: 250 satisfies NodeDimentions, height: 140 satisfies NodeDimentions },
} as const;