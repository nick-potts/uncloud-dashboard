import type { NodeProps } from "@xyflow/react";
import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import type { LoadingNodeType } from "./index";

export function LoadingNode(_props: NodeProps<LoadingNodeType>) {
  return (
    <Card>
      <CardContent>
        <Skeleton className="h-4 w-24" />
      </CardContent>
    </Card>
  );
}
