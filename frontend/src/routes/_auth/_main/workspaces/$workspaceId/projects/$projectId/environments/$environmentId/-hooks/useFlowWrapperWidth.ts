import { useEffect, useState } from "react";
import { FLOW_WRAPPER_ID } from "../route";
import {isServer} from "@tanstack/react-query";

function getInitialWidth() {
	if (isServer) return 1920;
	return document.getElementById(FLOW_WRAPPER_ID)?.getBoundingClientRect().width ?? 1920;
}

export function useFlowWrapperWidth() {
	const [width, setWidth] = useState(getInitialWidth);

	useEffect(() => {
		const element = document.getElementById(FLOW_WRAPPER_ID);
		if (!element) return;

		let timeoutId: ReturnType<typeof setTimeout>;

		const observer = new ResizeObserver((entries) => {
			clearTimeout(timeoutId);
			timeoutId = setTimeout(() => {
				setWidth(entries[0].contentRect.width);
			}, 250);
		});

		observer.observe(element);

		return () => {
			clearTimeout(timeoutId);
			observer.disconnect();
		};
	}, []);

	return width;
}