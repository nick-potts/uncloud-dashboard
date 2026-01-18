"use client";

import { Bell } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuItem,
	DropdownMenuSeparator,
	DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

export default function NotificationsMenu() {
	// Mock notifications - in real app this would come from state/API
	const notifications = [
		{
			id: 1,
			title: "New message",
			description: "You have a new message from John",
			time: "5m ago",
		},
		{
			id: 2,
			title: "Update available",
			description: "Version 2.0 is now available",
			time: "1h ago",
		},
		{
			id: 3,
			title: "Task completed",
			description: "Your export task has finished",
			time: "2h ago",
		},
	];

	const unreadCount = notifications.length;

	return (
		<DropdownMenu>
			<DropdownMenuTrigger
				render={
					<Button variant="ghost" size="icon" className="relative">
						<Bell className="h-5 w-5" />
						{unreadCount > 0 && (
							<Badge
								variant="destructive"
								className="absolute -top-1 -right-1 h-4 min-w-4 flex items-center justify-center p-0 text-xs rounded-full"
							>
								{unreadCount > 99 ? "99+" : unreadCount}
							</Badge>
						)}
					</Button>
				}
			/>
			<DropdownMenuContent className="w-80" align="end">
				<div className="px-2 py-1.5">
					<p className="text-sm font-semibold">Notifications</p>
				</div>
				<DropdownMenuSeparator />
				{notifications.length > 0 ? (
					<>
						{notifications.map((notification) => (
							<DropdownMenuItem
								key={notification.id}
								className="flex-col items-start py-3"
							>
								<div className="flex flex-col gap-1 w-full">
									<p className="text-sm font-medium">{notification.title}</p>
									<p className="text-xs text-muted-foreground">
										{notification.description}
									</p>
									<p className="text-xs text-muted-foreground">
										{notification.time}
									</p>
								</div>
							</DropdownMenuItem>
						))}
						<DropdownMenuSeparator />
						<DropdownMenuItem className="justify-center text-center">
							View all notifications
						</DropdownMenuItem>
					</>
				) : (
					<div className="px-2 py-4 text-center">
						<p className="text-sm text-muted-foreground">
							No new notifications
						</p>
					</div>
				)}
			</DropdownMenuContent>
		</DropdownMenu>
	);
}
