import type { ReactNode } from 'react';

interface CardProps {
  children: ReactNode;
  className?: string;
}

export function Card({ children, className = '' }: CardProps) {
  return (
    <div
      className={`rounded-3xl border border-[#E5DFD3] bg-[#FFFDF8] p-6 shadow-xs sm:p-8 ${className}`}
    >
      {children}
    </div>
  );
}
