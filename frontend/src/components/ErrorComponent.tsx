import type { ErrorComponentProps } from "@tanstack/react-router";
import { Link, useRouter } from "@tanstack/react-router";
import { AlertCircle, Home, RefreshCcw } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import {
	Empty,
	EmptyContent,
	EmptyDescription,
	EmptyHeader,
	EmptyMedia,
	EmptyTitle,
} from "@/components/ui/empty";

export function ErrorComponent({ error, reset }: ErrorComponentProps) {
	const router = useRouter();

	const handleRetry = () => {
		if (reset) {
			reset();
		} else {
			router.invalidate();
		}
	};

	return (
		<div className="flex min-h-full items-center justify-center p-4">
			<Empty className="max-w-2xl border-border">
				<EmptyHeader>
					<EmptyMedia variant="icon">
						<AlertCircle />
					</EmptyMedia>
					<EmptyTitle>Something Went Wrong</EmptyTitle>
					<EmptyDescription>
						An unexpected error occurred. Please try again or contact support if
						the problem persists.
					</EmptyDescription>
				</EmptyHeader>
				<EmptyContent>
					{error && (
						<Card className="w-full border-destructive/20 bg-destructive/5">
							<CardContent>
								<div className="space-y-2">
									<p className="font-medium text-destructive-foreground text-sm">
										Error Details:
									</p>
									<pre className="overflow-x-auto rounded-md bg-destructive/10 font-mono text-destructive-foreground text-xs">
										{error.message || String(error)}
									</pre>
									{import.meta.env.DEV && (
										<pre className="overflow-x-auto rounded-md bg-destructive/10 font-mono text-destructive-foreground text-xs">
											{error.stack}
										</pre>
									)}
								</div>
							</CardContent>
						</Card>
					)}
					<div className="flex flex-wrap gap-2">
						<Button onClick={handleRetry} variant="default">
							<RefreshCcw />
							Try Again
						</Button>
						<Button variant="outline">
							<Link to="/">
								<Home />
								Go Home
							</Link>
						</Button>
					</div>
				</EmptyContent>
			</Empty>
		</div>
	);
}
