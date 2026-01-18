import type { NodeProps } from "@xyflow/react";
import { Card, CardContent } from "@/components/ui/card";

export function ServiceNode({ data }: NodeProps) {
	return (
		<Card>
			<CardContent>
				<div className="text-sm font-medium">{String(data.label)}</div>
			</CardContent>
		</Card>
	);
}

export const nodeTypes = {
	service: ServiceNode,
};
