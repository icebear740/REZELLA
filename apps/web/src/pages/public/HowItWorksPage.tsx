import { Link } from 'react-router-dom';
import { Card } from '../../components/ui/Card';

export function HowItWorksPage() {
  return (
    <div className="mx-auto max-w-4xl px-4 py-14 sm:px-6">
      <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">How it works</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#252824] sm:text-4xl">
        Structured nutrition logic + adaptive AI coaching
      </h1>
      <p className="mt-4 text-base leading-relaxed text-[#5D625A]">
        REZELLA separates what you planned from what you actually ate, then helps you adjust
        calmly as your schedule or budget shifts.
      </p>

      <div className="mt-10 space-y-5">
        <Card>
          <h2 className="text-lg font-semibold text-[#252824]">1. Assessment at your own pace</h2>
          <p className="mt-2 text-sm leading-relaxed text-[#5D625A]">
            You can create an account first and explore. Before generating your first 7-day plan,
            REZELLA asks you to confirm your goals, allergies, dietary rules, and routine snapshot.
          </p>
        </Card>
        <Card>
          <h2 className="text-lg font-semibold text-[#252824]">2. Vetted catalog &amp; rule validation</h2>
          <p className="mt-2 text-sm leading-relaxed text-[#5D625A]">
            Every candidate meal is checked against your hard constraints using deterministic rules.
            Missing ingredient or allergen data blocks automatic safety assertions.
          </p>
        </Card>
        <Card>
          <h2 className="text-lg font-semibold text-[#252824]">3. Planned vs. actual without guilt</h2>
          <p className="mt-2 text-sm leading-relaxed text-[#5D625A]">
            Ate something off-plan or missed a few days? Log what happened when you&apos;re ready.
            Your historical plans are never overwritten, and there are no punitive streak resets.
          </p>
        </Card>
      </div>

      <div className="mt-10">
        <Link
          to="/register"
          className="inline-flex min-h-11 items-center rounded-full bg-[#30483A] px-6 text-sm font-medium text-[#FFFDF8] hover:bg-[#24372C]"
        >
          Create your free account
        </Link>
      </div>
    </div>
  );
}
