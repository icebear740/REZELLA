interface StatusBannerProps {
  tone: 'error' | 'success' | 'info';
  message: string;
}

const styles = {
  error: 'border-[#E6B8B8] bg-[#FDF2F2] text-[#7D2424]',
  success: 'border-[#BDD3C0] bg-[#EDF5EE] text-[#23422E]',
  info: 'border-[#D8D1C4] bg-[#EFE9DD] text-[#252824]',
};

const labels = {
  error: 'Error',
  success: 'Saved',
  info: 'Note',
};

export function StatusBanner({ tone, message }: StatusBannerProps) {
  return (
    <div
      role={tone === 'error' ? 'alert' : 'status'}
      className={`rounded-2xl border px-4 py-3 text-sm ${styles[tone]}`}
    >
      <span className="font-semibold">{labels[tone]}:</span> {message}
    </div>
  );
}
