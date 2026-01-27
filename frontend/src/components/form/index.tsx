import {
  createFormHook,
  createFormHookContexts,
  type AnyFormApi,
} from "@tanstack/react-form";
import type { ComponentProps, ReactNode } from "react";
import type { ZodError } from "zod/v4";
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

export function isZodError(error: unknown): error is ZodError {
  return (
    typeof error === "object" &&
    error !== null &&
    "name" in error &&
    (error as { name: string }).name === "ZodError" &&
    "issues" in error &&
    Array.isArray((error as ZodError).issues)
  );
}

function unwrapError(error: unknown): unknown {
  // Handle errors wrapped by react-db Transaction (may be nested)
  let current = error;
  while (current instanceof Error && "cause" in current && current.cause) {
    current = current.cause;
  }
  return current;
}

export function setFormErrors(form: AnyFormApi, error: unknown): boolean {
  const fields: Record<string, string> = {};
  const unwrapped = unwrapError(error);

  if (isLaravelValidationError(unwrapped)) {
    for (const [field, messages] of Object.entries(unwrapped.errors)) {
      fields[field] = messages.join(", ");
    }
  } else if (isZodError(unwrapped)) {
    for (const issue of unwrapped.issues) {
      const field = issue.path.join(".");
      if (fields[field]) {
        fields[field] += `, ${issue.message}`;
      } else {
        fields[field] = issue.message;
      }
    }
  } else {
    return false;
  }

  form.setErrorMap({
    onServer: { fields },
  });

  return true;
}

export const { fieldContext, useFieldContext, formContext, useFormContext } =
  createFormHookContexts();

function formatErrors(errors: unknown[]): string {
  return errors
    .map((e) =>
      typeof e === "string"
        ? e
        : ((e as { message?: string })?.message ?? String(e)),
    )
    .filter(Boolean)
    .join(", ");
}

function TextField({
  label,
  ...props
}: { label: string } & Omit<
  ComponentProps<"input">,
  "value" | "onChange" | "onBlur"
>) {
  const field = useFieldContext<string>();
  const errors = formatErrors(field.state.meta.errors);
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
  const errors = formatErrors(field.state.meta.errors);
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
  const errors = formatErrors(field.state.meta.errors);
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

function SelectField<T extends string | number>({
  label,
  options,
  placeholder,
  loading,
  ...selectProps
}: {
  label: string;
  options: { value: T; label: string }[];
  placeholder?: string;
  loading?: boolean;
} & Omit<ComponentProps<typeof Select>, "value" | "onChange" | "items">) {
  const field = useFieldContext<T>();
  const errors = formatErrors(field.state.meta.errors);
  const isValidating = field.state.meta.isValidating;
  const items: { value: T | null; label: string }[] = [
    { value: null, label: placeholder ?? "Select..." },
    ...options,
  ];
  return (
    <Field>
      <FieldLabel>{label}</FieldLabel>
      <Select
        value={field.state.value ?? null}
        onValueChange={(value) => value && field.handleChange(value as T)}
        items={items}
        disabled={loading}
        {...selectProps}
      >
        <SelectTrigger onBlur={field.handleBlur} loading={isValidating || loading}>
          <SelectValue placeholder={placeholder} />
        </SelectTrigger>
        <SelectContent>
          {items.map((item) => (
            <SelectItem key={item.value ?? "placeholder"} value={item.value}>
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
            e.preventDefault();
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
