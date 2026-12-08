import { computed, type ComputedRef, type Ref, type WritableComputedRef } from 'vue'
import { useForm, useField } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import type { ZodSchema } from 'zod'

type FieldBinding<T> = {
  value: Ref<T>
  modelValue: WritableComputedRef<T>
  setValue: (value: T) => void
  handleChange: (value: unknown) => void
  handleBlur: () => void
  errorMessage: ComputedRef<string>
  hasError: ComputedRef<boolean>
  [key: string]: unknown
}

/**
 * Reusable composable for Zod form validation with VeeValidate
 *
 * @template T - The type inferred from the Zod schema
 * @param schema - Zod schema for validation
 * @param initialValues - Initial form values (optional)
 * @returns Form context with validation helpers
 */
export function useZodForm<T extends Record<string, unknown>>(
  schema: ZodSchema<T>,
  initialValues?: Partial<T>
) {
  const form = useForm<T>({
    validationSchema: toTypedSchema(schema),
    // @ts-expect-error - VeeValidate expects deep partial but we provide compatible Partial<T>
    initialValues: initialValues || {},
    validateOnMount: false,
    validateOnBlur: true,
    validateOnChange: true,
  })

  // Components bind these helpers from their templates. Cache each binding so
  // a render never registers a second vee-validate field with the same name.
  const fieldBindings = new Map<string, FieldBinding<unknown>>()

  /**
   * Create a field with automatic error mapping
   */
  const createField = <K extends keyof T>(name: K) => {
    const key = String(name)
    const cached = fieldBindings.get(key)
    if (cached) return cached as FieldBinding<T[K]>

    const field = useField(String(name), undefined, {
      validateOnValueUpdate: true,
    })

    // Create a computed property for modelValue that works with v-bind
    const modelValue = computed<T[K]>({
      get: () => field.value.value as T[K],
      set: (val: T[K]) => field.setValue(val),
    })

    // Get the original value ref - field.value is the ref itself
    const originalValueRef = field.value as Ref<T[K]>

    // Destructure to exclude properties that conflict with Vuetify components
    // Note: field.value is the ref, not a property on the field object
    const {
      name: _,
      label: __,
      value: ___,
      ...fieldWithoutConflicts
    } = field as typeof field & { name?: unknown; label?: unknown }

    const binding = {
      ...fieldWithoutConflicts,
      setValue: (value: T[K]) => field.setValue(value),
      handleChange: field.handleChange as (value: unknown) => void,
      handleBlur: field.handleBlur,
      // Use modelValue for v-model binding (Vuetify 3+ uses modelValue)
      modelValue,
      // Map VeeValidate errors to Vuetify format
      errorMessage: computed(() => field.errorMessage.value),
      hasError: computed(() => !!field.errorMessage.value),
    }

    // Keep the ref available to script consumers, but do not let v-bind pass
    // the Ref object to Vuetify as a native `value` prop.
    Object.defineProperty(binding, 'value', {
      value: originalValueRef,
      enumerable: false,
    })

    fieldBindings.set(key, binding as unknown as FieldBinding<unknown>)
    return binding as unknown as FieldBinding<T[K]>
  }

  /**
   * Set server-side validation errors
   * Useful for handling API validation errors
   */
  const setServerErrors = (errors: Record<string, string | string[]>) => {
    Object.keys(errors).forEach((key) => {
      const errorMessages = Array.isArray(errors[key])
        ? (errors[key] as string[]).join(', ')
        : errors[key]

      form.setFieldError(key as never, errorMessages as string)
    })
  }

  /**
   * Clear all server errors without resetting form values
   */
  const clearServerErrors = () => {
    // Clear errors for all fields without resetting values
    Object.keys(form.values.value || {}).forEach((key) => {
      form.setFieldError(key as never, undefined)
    })
  }

  /**
   * Reset form to initial values
   */
  const resetForm = () => {
    // @ts-expect-error - VeeValidate expects deep partial but we provide compatible Partial<T>
    form.resetForm({ values: initialValues || {} })
  }

  /**
   * Get error messages for a specific field
   * Returns an array of error messages (or empty array if no errors)
   * Useful for Vuetify's :error-messages prop
   */
  const fieldErrors = (fieldName: keyof T): string[] => {
    const error = form.errors.value[fieldName as keyof typeof form.errors.value]
    if (!error) return []
    // VeeValidate errors can be strings or arrays
    return Array.isArray(error) ? error : [error]
  }

  return {
    // Form state
    form,
    values: form.values,
    errors: form.errors,
    meta: form.meta,
    isSubmitting: form.isSubmitting,
    isValid: form.meta.value.valid,

    // Form methods - properly typed
    handleSubmit: form.handleSubmit as <TSubmit extends (values: T) => void | Promise<void>>(
      callback: TSubmit
    ) => (e?: Event) => Promise<void>,
    setFieldValue: form.setFieldValue,
    setFieldError: form.setFieldError,
    validate: form.validate,
    resetForm,

    // Helpers
    createField,
    fieldErrors,
    setServerErrors,
    clearServerErrors,
  }
}
