import { createFormHook, createFormHookContexts } from "@tanstack/react-form";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/button";
import { Field, FieldError, FieldLabel } from "@/components/ui/field";
import type { InputProps } from "@/components/ui/input";
import {
	InputGroup,
	InputGroupAddon,
	InputGroupInput,
} from "@/components/ui/input-group";
import {
	Select,
	SelectItem,
	SelectPopup,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import { Textarea, type TextareaProps } from "@/components/ui/textarea";

type LaravelValidationError = {
	message: string;
	errors: Record<string, string[]>;
};

export function isLaravelValidationError(error: unknown): error is LaravelValidationError {
	return (
		typeof error === "object" &&
		error !== null &&
		"errors" in error &&
		typeof (error as LaravelValidationError).errors === "object"
	);
}

export function setFormErrors(form: any, error: unknown): boolean {
	if (!isLaravelValidationError(error)) return false;

	const fields: Record<string, string> = {};
	for (const [field, messages] of Object.entries(error.errors)) {
		fields[field] = messages.join(", ");
	}

	form.setErrorMap({
		onDynamic: { fields },
	});

	return true;
}

export const { fieldContext, useFieldContext, formContext, useFormContext } =
	createFormHookContexts();

function TextField({
	label,
	...props
}: { label: string } & Omit<InputProps, "value" | "onChange" | "onBlur">) {
	const field = useFieldContext<string>();
	const errors = field.state.meta.errors.join(", ");
	const isValidating = field.state.meta.isValidating;
	return (
		<Field>
			<FieldLabel>{label}</FieldLabel>
			<InputGroup>
				<InputGroupInput
					value={field.state.value}
					onChange={(e) => field.handleChange(e.target.value)}
					onBlur={field.handleBlur}
					{...props}
				/>
				{isValidating && (
					<InputGroupAddon align="inline-end">
						<Spinner />
					</InputGroupAddon>
				)}
			</InputGroup>
			{errors && <FieldError match>{errors}</FieldError>}
		</Field>
	);
}

function TextareaField({
	label,
	...props
}: { label: string } & Omit<TextareaProps, "value" | "onChange" | "onBlur">) {
	const field = useFieldContext<string>();
	const errors = field.state.meta.errors.join(", ");
	return (
		<Field>
			<FieldLabel>{label}</FieldLabel>
			<Textarea
				value={field.state.value}
				onChange={(e) => field.handleChange(e.target.value)}
				onBlur={field.handleBlur}
				{...props}
			/>
			{errors && <FieldError match>{errors}</FieldError>}
		</Field>
	);
}

function NumberField({
	label,
	...props
}: { label: string } & Omit<
	InputProps,
	"value" | "onChange" | "onBlur" | "type"
>) {
	const field = useFieldContext<number>();
	const errors = field.state.meta.errors.join(", ");
	const isValidating = field.state.meta.isValidating;
	return (
		<Field>
			<FieldLabel>{label}</FieldLabel>
			<InputGroup>
				<InputGroupInput
					type="number"
					value={field.state.value}
					onChange={(e) => field.handleChange(Number(e.target.value))}
					onBlur={field.handleBlur}
					{...props}
				/>
				{isValidating && (
					<InputGroupAddon align="inline-end">
						<Spinner />
					</InputGroupAddon>
				)}
			</InputGroup>
			{errors && <FieldError match>{errors}</FieldError>}
		</Field>
	);
}

function SelectField<T extends string>({
	label,
	options,
	placeholder,
}: {
	label: string;
	options: { value: T; label: string }[];
	placeholder?: string;
}) {
	const field = useFieldContext<T>();
	const errors = field.state.meta.errors.join(", ");
	const items = [
		...(placeholder ? [{ value: null, label: placeholder }] : []),
		...options,
	];
	return (
		<Field>
			<FieldLabel>{label}</FieldLabel>
			<Select
				value={field.state.value ?? null}
				onValueChange={(value) => value && field.handleChange(value as T)}
				items={items}
			>
				<SelectTrigger onBlur={field.handleBlur}>
					<SelectValue />
				</SelectTrigger>
				<SelectPopup>
					{items.map((item) => (
						<SelectItem key={item.value} value={item.value}>
							{item.label}
						</SelectItem>
					))}
				</SelectPopup>
			</Select>
			{errors && <FieldError match>{errors}</FieldError>}
		</Field>
	);
}

function SubmitButton({ children }: { children: ReactNode }) {
	const form = useFormContext();
	return (
		<form.Subscribe selector={(state) => {return {
				submitting: state.isSubmitting,
				validating: state.isValidating
		}}}>
			{({submitting, validating}) => (
				<Button type="submit" disabled={validating || submitting} className="w-full">
					{submitting ? "Submitting..."  : validating ? "Validating..." : children}
				</Button>
			)}
		</form.Subscribe>
	);
}

export const { useAppForm } = createFormHook({
	fieldContext,
	formContext,
	fieldComponents: {
		TextField,
		TextareaField,
		NumberField,
		SelectField,
	},
	formComponents: {
		SubmitButton,
	},
});
