import type { ButtonHTMLAttributes, ReactNode } from 'react';

type ButtonVariant = 'primary' | 'secondary' | 'ghost';

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  isLoading?: boolean;
  children: ReactNode;
}

const variantClasses: Record<ButtonVariant, string> = {
  primary:
    'bg-[#30483A] text-[#FFFDF8] hover:bg-[#24372C] focus-visible:outline-[#30483A] disabled:opacity-60',
  secondary:
    'bg-[#E6EDE5] text-[#252824] hover:bg-[#D8E4D6] focus-visible:outline-[#526B58] disabled:opacity-60',
  ghost:
    'bg-transparent text-[#30483A] hover:bg-[#EFE9DD] focus-visible:outline-[#526B58] disabled:opacity-60',
};

export function Button({
  variant = 'primary',
  isLoading = false,
  className = '',
  disabled,
  children,
  ...rest
}: ButtonProps) {
  return (
    <button
      disabled={disabled || isLoading}
      className={`inline-flex min-h-11 items-center justify-center rounded-full px-5 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 ${variantClasses[variant]} ${className}`}
      {...rest}
    >
      {isLoading ? 'Please wait...' : children}
    </button>
  );
}
