import { Link } from "@tanstack/react-router";
import { ArrowLeft } from "lucide-react";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/button";
import type {LinkProps} from '@tanstack/react-router'

type PageHeaderProps = {
	title: string;
	description?: string;
	actions?: ReactNode;
} & LinkProps

export function PageHeader({
	title,
	description,
	actions,
    ...linkProps
}: PageHeaderProps) {
	return (
		<div className="flex items-center gap-4">
			{linkProps.to && (
				<Link {...linkProps}>
					<Button variant="ghost" size="icon">
						<ArrowLeft className="size-4" />
					</Button>
				</Link>
			)}
			<div className="flex-1">
				<h1 className="text-2xl font-semibold">{title}</h1>
				{description && (
					<p className="text-muted-foreground text-sm">{description}</p>
				)}
			</div>
			{actions}
		</div>
	);
}
