import {createFormHook, createFormHookContexts} from "@tanstack/react-form";
import type { ComponentProps, ReactNode } from "react";
import { Button } from "@/components/ui/button";
import { Field, FieldError, FieldLabel } from "@/components/ui/field";
import {
	InputGroup,
	InputGroupAddon,
	InputGroupInput,
} from "@/components/ui/input-group";
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import { Textarea } from "@/components/ui/textarea";

type LaravelValidationError = {
	message: string;
	errors: Record<string, string[]>;
};

export function isLaravelValidationError(
	error: unknown,
): error is LaravelValidationError {
	return (
		typeof error === "object" &&
		error !== null &&
		"errors" in error &&
		typeof (error as LaravelValidationError).errors === "object"
	);
}

export function setFormErrors(form: { setErrorMap: (errorMap: { onDynamic: { fields: Record<string, string> } }) => void }, error: unknown): boolean {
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
}: { label: string } & Omit<
	ComponentProps<"input">,
	"value" | "onChange" | "onBlur"
>) {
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
			{errors && <FieldError>{errors}</FieldError>}
		</Field>
	);
}

function TextareaField({
	label,
	...props
}: { label: string } & Omit<
	ComponentProps<"textarea">,
	"value" | "onChange" | "onBlur"
>) {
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
			{errors && <FieldError>{errors}</FieldError>}
		</Field>
	);
}

function NumberField({
	label,
	...props
}: { label: string } & Omit<
	ComponentProps<"input">,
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
			{errors && <FieldError>{errors}</FieldError>}
		</Field>
	);
}

function SelectField<T extends string|number>({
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
				<SelectContent>
					{items.map((item) => (
						<SelectItem key={item.value} value={item.value}>
							{item.label}
						</SelectItem>
					))}
				</SelectContent>
			</Select>
			{errors && <FieldError>{errors}</FieldError>}
		</Field>
	);
}

function SubmitButton({ children }: { children: ReactNode }) {
	const form = useFormContext();
	return (
		<form.Subscribe
			selector={(state) => {
				return {
					submitting: state.isSubmitting,
					validating: state.isValidating,
				};
			}}
		>
			{({ submitting, validating }) => (
				<Button
					type="submit"
					disabled={validating || submitting}
					className="w-full"
                    onClick={(e) => {
                        e.preventDefault()
                        return form.handleSubmit();
                    }}
				>
					{submitting
						? "Submitting..."
						: validating
							? "Validating..."
							: children}
				</Button>
			)}
		</form.Subscribe>
	);
}

export const { useAppForm, withForm } = createFormHook({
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
