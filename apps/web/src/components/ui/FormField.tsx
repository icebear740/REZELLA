import type { InputHTMLAttributes } from 'react';

interface FormFieldProps extends InputHTMLAttributes<HTMLInputElement> {
  label: string;
  id: string;
  error?: string;
  helperText?: string;
}

export function FormField({ label, id, error, helperText, className = '', ...rest }: FormFieldProps) {
  return (
    <div className="space-y-1.5">
      <label htmlFor={id} className="block text-sm font-medium text-[#252824]">
        {label}
      </label>
      <input
        id={id}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? `${id}-error` : helperText ? `${id}-help` : undefined}
        className={`min-h-11 w-full rounded-2xl border bg-[#FFFDF8] px-4 py-2.5 text-sm text-[#252824] placeholder:text-[#777A72] focus:border-[#526B58] focus:ring-2 focus:ring-[#E6EDE5] focus:outline-none ${
          error ? 'border-[#A63A3A]' : 'border-[#D8D1C4]'
        } ${className}`}
        {...rest}
      />
      {error ? (
        <p id={`${id}-error`} role="alert" className="text-xs font-medium text-[#9A2F2F]">
          {error}
        </p>
      ) : helperText ? (
        <p id={`${id}-help`} className="text-xs text-[#5D625A]">
          {helperText}
        </p>
      ) : null}
    </div>
  );
}
