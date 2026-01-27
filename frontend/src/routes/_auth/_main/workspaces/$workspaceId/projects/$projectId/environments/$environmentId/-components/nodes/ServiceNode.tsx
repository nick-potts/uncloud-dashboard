import type { NodeProps } from "@xyflow/react";
import { TerminalIcon, AlertCircleIcon } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { cn } from "@/lib/utils";
import type { ServiceNodeType } from "./index";

export function ServiceNode({ data, selected, width, height }: NodeProps<ServiceNodeType>) {
  // const isNew = data.service.status === "pending" || !data.service.created_at;
    const isNew = true

  return (
    <div
      className={cn(
        "rounded-lg border border-border bg-card p-4",
        selected && "ring-2 ring-ring"
      )}
      style={{ width, height }}
    >
      <div className="flex flex-col gap-4">
        {/* Header with icon, name, and badge */}
        <div className="flex items-center gap-3">
          <TerminalIcon className="size-5 text-muted-foreground" />
          <span className="text-base font-medium text-foreground">
            {data.service.name || `Service ${data.service.id}`}
          </span>
          {isNew && (
            <Badge variant="outline" className="ml-auto">
              New
            </Badge>
          )}
        </div>

        {/* Status message */}
        {isNew && (
          <div className="flex items-center gap-3 text-muted-foreground">
            <AlertCircleIcon className="size-5" />
            <span className="text-sm">Service will be created</span>
          </div>
        )}
      </div>
    </div>
  );
}
