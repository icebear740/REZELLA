import { Card } from '../../components/ui/Card';

export function TermsPage() {
  return (
    <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
      <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Terms</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#252824]">
        Terms of Use (Pre-Launch Draft)
      </h1>
      <Card className="mt-6 space-y-4 text-sm leading-relaxed text-[#5D625A]">
        <p>
          REZELLA provides general wellness and nutrition planning guidance. It is not a medical
          device and does not diagnose, treat, cure, or prevent medical conditions. Always verify
          food packaging for severe allergies and consult a qualified clinician for medical diets.
        </p>
        <p>
          This web application is currently under active development. Final terms of service and
          billing terms will be published before commercial launch.
        </p>
      </Card>
    </div>
  );
}
