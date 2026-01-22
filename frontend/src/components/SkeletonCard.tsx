import { Card, CardHeader } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";

export function SkeletonCard() {
	return (
		<Card>
			<CardHeader>
				<Skeleton className="h-5 w-32" />
				<Skeleton className="h-4 w-24 mt-1" />
			</CardHeader>
		</Card>
	);
}

interface SkeletonGridProps {
	count?: number;
}

export function SkeletonGrid({ count = 6 }: SkeletonGridProps) {
	return (
		<>
			{Array.from({ length: count }).map((_, i) => (
				<SkeletonCard key={i} />
			))}
		</>
	);
}
