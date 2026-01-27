import type { MembershipState } from "@/api/types.gen";

export function membershipStateBadgeVariant(state: MembershipState) {
	switch (state) {
		case "up":
			return "default";
		case "down":
			return "destructive";
		case "suspect":
		case "unknown":
			return "outline";
	}
}
