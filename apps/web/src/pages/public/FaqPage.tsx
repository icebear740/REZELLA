import { Card } from '../../components/ui/Card';

const faqs = [
  {
    q: 'Do I have to finish the assessment right when I sign up?',
    a: 'No. You can register and explore first. Completing and confirming your assessment is only required before generating a personalized meal plan.',
  },
  {
    q: 'How does REZELLA handle allergies and unknown ingredients?',
    a: 'Allergies and dietary restrictions are enforced as hard deterministic rules on the server. If ingredient or allergen data is missing or uncertain, REZELLA will not auto-certify that food as safe.',
  },
  {
    q: 'What happens if I use all 5 daily AI Coach prompts on Free?',
    a: 'Your meal planner, food logging, planned-vs-actual comparisons, and rule-based safety checks remain completely usable. AI Coach quota resets daily.',
  },
  {
    q: 'Will there be a mobile app?',
    a: 'Yes. REZELLA is launching as a responsive web app first, followed by a native React Native mobile app that shares the exact same account, data, and API.',
  },
];

export function FaqPage() {
  return (
    <div className="mx-auto max-w-4xl px-4 py-14 sm:px-6">
      <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">FAQ</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#252824] sm:text-4xl">
        Frequently asked questions
      </h1>

      <div className="mt-8 space-y-4">
        {faqs.map((item) => (
          <Card key={item.q} className="p-6">
            <h2 className="text-base font-semibold text-[#252824]">{item.q}</h2>
            <p className="mt-2 text-sm leading-relaxed text-[#5D625A]">{item.a}</p>
          </Card>
        ))}
      </div>
    </div>
  );
}
