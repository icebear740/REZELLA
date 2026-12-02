import { Link } from 'react-router-dom';
import { Card } from '../../components/ui/Card';

const loopSteps = [
  { step: '01', title: 'Understand', desc: 'Share goals, routine, budget, and hard dietary boundaries.' },
  { step: '02', title: 'Plan', desc: 'Generate a realistic 7-day meal plan checked by deterministic rules.' },
  { step: '03', title: 'Live', desc: 'Eat in the real world without rigid diet guilt or streak resets.' },
  { step: '04', title: 'Log', desc: 'Record what you actually ate separately from what was planned.' },
  { step: '05', title: 'Learn', desc: 'See clear nutrition patterns across calories, protein, and fiber.' },
  { step: '06', title: 'Adapt', desc: 'Review safe meal substitutions and approve updates on your terms.' },
];

export function LandingPage() {
  return (
    <div>
      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
        <div className="max-w-3xl">
          <span className="inline-flex rounded-full bg-[#E6EDE5] px-4 py-1.5 text-xs font-semibold tracking-wide text-[#30483A] uppercase">
            Adaptive Nutrition &amp; Lifestyle Coach
          </span>
          <h1 className="mt-5 text-4xl font-semibold tracking-tight text-[#252824] sm:text-6xl">
            Health that fits your life.
          </h1>
          <p className="mt-5 text-lg leading-relaxed text-[#5D625A]">
            Your life isn&apos;t perfect. Your plan shouldn&apos;t have to be. REZELLA combines
            vetted nutrition rules with contextual AI coaching so your meal plan adapts to real
            schedules, budgets, and allergies.
          </p>
          <div className="mt-8 flex flex-wrap gap-3">
            <Link
              to="/register"
              className="inline-flex min-h-12 items-center rounded-full bg-[#30483A] px-7 text-sm font-medium text-[#FFFDF8] transition hover:bg-[#24372C]"
            >
              Start free on Web
            </Link>
            <Link
              to="/how-it-works"
              className="inline-flex min-h-12 items-center rounded-full border border-[#D8D1C4] bg-[#FFFDF8] px-7 text-sm font-medium text-[#252824] transition hover:bg-[#EFE9DD]"
            >
              See how it works
            </Link>
          </div>
          <p className="mt-4 text-xs text-[#5D625A]">
            Free includes meal planning, food logging, rule-based safety checks, and 5 AI Coach
            prompts/day.
          </p>
        </div>
      </section>

      <section className="border-y border-[#E5DFD3] bg-[#FFFDF8] py-16">
        <div className="mx-auto max-w-6xl px-4 sm:px-6">
          <div className="max-w-2xl">
            <h2 className="text-2xl font-semibold tracking-tight text-[#252824] sm:text-3xl">
              Built around real habits, not perfection
            </h2>
            <p className="mt-3 text-sm leading-relaxed text-[#5D625A]">
              Planned meals and actual food logs stay separate so you can see honest progress
              without punishment or lost history.
            </p>
          </div>

          <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {loopSteps.map((item) => (
              <Card key={item.step} className="p-6">
                <span className="text-xs font-semibold text-[#526B58]">{item.step}</span>
                <h3 className="mt-2 text-lg font-semibold text-[#252824]">{item.title}</h3>
                <p className="mt-2 text-sm leading-relaxed text-[#5D625A]">{item.desc}</p>
              </Card>
            ))}
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <div className="grid gap-6 lg:grid-cols-2">
          <Card>
            <h2 className="text-xl font-semibold text-[#252824]">Safety-first nutrition rules</h2>
            <p className="mt-3 text-sm leading-relaxed text-[#5D625A]">
              Allergies and dietary restrictions are hard constraints enforced by deterministic
              server-side rules. Foods with unknown or incomplete allergen metadata are never
              auto-certified safe.
            </p>
          </Card>
          <Card>
            <h2 className="text-xl font-semibold text-[#252824]">You approve every plan change</h2>
            <p className="mt-3 text-sm leading-relaxed text-[#5D625A]">
              AI explains options and proposes swaps, deterministic services validate them, and
              nothing changes your active plan without your explicit approval. Previous plan
              versions stay preserved.
            </p>
          </Card>
        </div>
      </section>
    </div>
  );
}
