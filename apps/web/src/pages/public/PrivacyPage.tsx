import { Card } from '../../components/ui/Card';

export function PrivacyPage() {
  return (
    <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
      <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Privacy</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#252824]">
        Privacy Notice (Pre-Launch Draft)
      </h1>
      <Card className="mt-6 space-y-4 text-sm leading-relaxed text-[#5D625A]">
        <p>
          REZELLA collects only the information needed to provide personalized nutrition planning,
          food logging, and coaching features. Sensitive health-related preferences and constraints
          are minimized before any AI provider call and are never exposed in public logs.
        </p>
        <p>
          You remain in control of your account data, including reviewing, updating, exporting, and
          requesting deletion of your personal data. Final legal terms and regional data protection
          disclosures (including Indonesia UU PDP review) are completed prior to public launch.
        </p>
      </Card>
    </div>
  );
}
