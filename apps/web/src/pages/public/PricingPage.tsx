import { Link } from 'react-router-dom';
import { Card } from '../../components/ui/Card';

export function PricingPage() {
  return (
    <div className="mx-auto max-w-5xl px-4 py-14 sm:px-6">
      <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Pricing</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#252824] sm:text-4xl">
        Useful on Free. Deeper intelligence on Plus.
      </h1>
      <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[#5D625A]">
        Core meal planning, food logging, and allergy safety validation are never locked behind a
        paywall.
      </p>

      <div className="mt-10 grid gap-6 md:grid-cols-2">
        <Card className="flex flex-col justify-between">
          <div>
            <span className="rounded-full bg-[#E6EDE5] px-3 py-1 text-xs font-semibold text-[#30483A]">
              Available in MVP
            </span>
            <h2 className="mt-4 text-2xl font-semibold text-[#252824]">Free</h2>
            <p className="mt-1 text-sm text-[#5D625A]">Rp 0 · Core adaptive nutrition workflow</p>
            <ul className="mt-6 space-y-2.5 text-sm text-[#252824]">
              <li>• Assessment, profile, goals, and hard dietary constraints</li>
              <li>• 7-day meal planner, food logging, and planned vs. actual</li>
              <li>• Rule-based safe meal substitutions and allergy checks</li>
              <li>• 5 billable AI Coach prompts per day</li>
              <li>• Basic progress summaries and optional reminders</li>
            </ul>
          </div>
          <div className="mt-8">
            <Link
              to="/register"
              className="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-[#30483A] px-6 text-sm font-medium text-[#FFFDF8] hover:bg-[#24372C]"
            >
              Start free
            </Link>
          </div>
        </Card>

        <Card className="flex flex-col justify-between border-[#526B58]/40 bg-[#EFE9DD]/40">
          <div>
            <span className="rounded-full bg-[#EFE9DD] px-3 py-1 text-xs font-semibold text-[#5D625A]">
              Planned · Post-MVP
            </span>
            <h2 className="mt-4 text-2xl font-semibold text-[#252824]">REZELLA Plus</h2>
            <p className="mt-1 text-sm text-[#5D625A]">
              Pricing TBD · Billing is not active during early web beta
            </p>
            <ul className="mt-6 space-y-2.5 text-sm text-[#252824]">
              <li>• Everything in Free</li>
              <li>• Proposed 50 billable AI Coach prompts per day (configurable)</li>
              <li>• Root-cause coaching &amp; friction insights</li>
              <li>• Life Context advanced planning &amp; Plan Confidence</li>
              <li>• Weekly and monthly AI reviews</li>
            </ul>
          </div>
          <div className="mt-8">
            <span className="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-[#D8D1C4] bg-[#FFFDF8] px-6 text-sm font-medium text-[#5D625A]">
              Coming after web beta
            </span>
          </div>
        </Card>
      </div>
    </div>
  );
}
