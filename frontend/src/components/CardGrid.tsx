import type { ReactNode } from "react";
import { cn } from "@/lib/utils";

interface CardGridProps {
	children: ReactNode;
	className?: string;
}

export function CardGrid({ children, className }: CardGridProps) {
	return (
		<div
			className={cn(
				"grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4",
				className,
			)}
		>
			{children}
		</div>
	);
}
