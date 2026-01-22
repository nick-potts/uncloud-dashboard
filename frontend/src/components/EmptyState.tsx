import { PlusIcon } from "lucide-react";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import {
	Empty,
	EmptyDescription,
	EmptyHeader,
	EmptyMedia,
	EmptyTitle,
} from "@/components/ui/empty";

interface EmptyStateProps {
	icon: ReactNode;
	title: string;
	description: string;
	actionLabel: string;
	onAction: () => void;
}

export function EmptyState({
	icon,
	title,
	description,
	actionLabel,
	onAction,
}: EmptyStateProps) {
	return (
		<Card>
			<CardContent className="py-12">
				<Empty>
					<EmptyMedia>{icon}</EmptyMedia>
					<EmptyHeader>
						<EmptyTitle>{title}</EmptyTitle>
						<EmptyDescription>{description}</EmptyDescription>
					</EmptyHeader>
					<Button onClick={onAction}>
						<PlusIcon className="size-4" />
						{actionLabel}
					</Button>
				</Empty>
			</CardContent>
		</Card>
	);
}
