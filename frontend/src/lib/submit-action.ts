import type { AnyFormApi } from "@tanstack/react-form";
import type { ZodError } from "zod/v4";
import { toast } from "sonner";
import type { Transaction } from "@tanstack/db";

type LaravelValidationError = {
  message: string;
  errors: Record<string, string[]>;
};

function isLaravelValidationError(
  error: unknown,
): error is LaravelValidationError {
  return (
    typeof error === "object" &&
    error !== null &&
    "errors" in error &&
    typeof (error as LaravelValidationError).errors === "object"
  );
}

function isZodError(error: unknown): error is ZodError {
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
  // Handle TanStack DB transaction error shape: { message: string, error: Error }
  if (
    typeof error === "object" &&
    error !== null &&
    "error" in error &&
    (error as { error: unknown }).error instanceof Error
  ) {
    error = (error as { error: Error }).error;
  }

  // Unwrap nested Error.cause chain
  let current = error;
  while (current instanceof Error && "cause" in current && current.cause) {
    current = current.cause;
  }
  return current;
}

function setFormErrors(form: AnyFormApi, error: unknown): boolean {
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

  form.setErrorMap({ onServer: { fields } });
  return true;
}

function getErrorMessage(error: unknown): string {
  const unwrapped = unwrapError(error);

  if (isLaravelValidationError(unwrapped)) {
    return unwrapped.message;
  }

  if (isZodError(unwrapped)) {
    return unwrapped.issues.map((i) => i.message).join(", ");
  }

  if (unwrapped instanceof Error) {
    return unwrapped.message;
  }

  return "Something went wrong";
}

type SubmitResultWithData<T> = { success: true; data: T } | { success: false };
type SubmitResultOptimistic = { success: true } | { success: false };

/**
 * Submit a database action with automatic error handling.
 *
 * @param action - A function that creates and returns the transaction
 * @param form - Optional form to set errors on. If not provided, errors are toasted.
 * @param options.optimistic - If true, returns immediately and toasts on error.
 *                             If false (default), awaits persistence and sets form errors.
 *
 * @example
 * // Non-optimistic (default) - waits for server, sets form errors
 * const result = await submitAction(
 *   () => db.actions.createSshKey({ path, body }),
 *   form
 * );
 * if (result.success) {
 *   closeDialog();
 *   form.reset();
 * }
 *
 * @example
 * // Optimistic - returns immediately, toasts on background error
 * submitAction(
 *   () => db.actions.deleteSshKey({ path }),
 *   null,
 *   { optimistic: true }
 * );
 * // UI already updated optimistically
 */
export async function submitAction<T extends object>(
  action: () => Transaction<T>,
  form: AnyFormApi | null,
  options: { optimistic: true },
): Promise<SubmitResultOptimistic>;
export async function submitAction<T extends object>(
  action: () => Transaction<T>,
  form?: AnyFormApi | null,
  options?: { optimistic?: false },
): Promise<SubmitResultWithData<T>>;
export async function submitAction<T extends object>(
  action: () => Transaction<T>,
  form?: AnyFormApi | null,
  options?: { optimistic?: boolean },
): Promise<SubmitResultWithData<T> | SubmitResultOptimistic> {
  const { optimistic = false } = options ?? {};

  let txn: Transaction<T>;
  try {
    txn = action();
  } catch (error) {
    // Handle synchronous errors from onMutate
    if (!form || !setFormErrors(form, error)) {
      toast.error(getErrorMessage(error));
    }
    return { success: false };
  }

  if (optimistic) {
    // Fire and forget - toast on background error
    txn.isPersisted.promise.catch((error) => {
      toast.error(getErrorMessage(error));
    });
    return { success: true };
  }

  // Non-optimistic - await and set form errors
  try {
    const data = (await txn.isPersisted.promise).mutations[0].modified;
    return { success: true, data };
  } catch (error) {
    // Try to set form errors, fall back to toast
    if (!form || !setFormErrors(form, error)) {
      toast.error(getErrorMessage(error));
    }
    return { success: false };
  }
}
