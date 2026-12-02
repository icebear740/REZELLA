import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Card } from '../../components/ui/Card';
import { fetchAssessments } from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

export function DashboardPage() {
  const { user, token } = useAuth();
  const displayName = user?.profile?.display_name ?? 'there';

  const assessmentsQuery = useQuery({
    queryKey: ['assessments'],
    queryFn: ({ signal }) => fetchAssessments(token!, signal),
    enabled: Boolean(token),
  });

  const hasConfirmed = assessmentsQuery.data?.has_confirmed_assessment ?? false;

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Home</p>
        <h1 className="mt-1 text-2xl font-semibold text-[#252824] sm:text-3xl">
          Hi, {displayName}
        </h1>
        <p className="mt-1 text-sm text-[#5D625A]">
          Take things one meal at a time. Here&apos;s your calm workspace.
        </p>
      </div>

      <Card className="bg-[#E6EDE5]/55">
        <h2 className="text-lg font-semibold text-[#252824]">
          {hasConfirmed
            ? 'Your assessment snapshot is confirmed'
            : 'Ready to personalize your first meal plan?'}
        </h2>
        <p className="mt-2 text-sm leading-relaxed text-[#5D625A]">
          {hasConfirmed
            ? 'Your goals, allergies, and dietary rules are locked in. You can review or create a new version anytime.'
            : 'Confirming your assessment (goals, allergies, dietary rules, and routine) unlocks personalized 7-day meal planning. You can also explore or update your profile first.'}
        </p>
        <div className="mt-5 flex flex-wrap gap-3">
          <Link
            to="/app/assessment"
            className="inline-flex min-h-11 items-center rounded-full bg-[#30483A] px-5 text-sm font-medium text-[#FFFDF8] hover:bg-[#24372C]"
          >
            {hasConfirmed ? 'Review assessment' : 'Complete assessment'}
          </Link>
          <Link
            to="/app/account"
            className="inline-flex min-h-11 items-center rounded-full border border-[#D8D1C4] bg-[#FFFDF8] px-5 text-sm font-medium text-[#252824] hover:bg-[#EFE9DD]"
          >
            Edit profile
          </Link>
        </div>
      </Card>

      <div className="grid gap-4 sm:grid-cols-2">
        <Card className="p-6">
          <h3 className="text-base font-semibold text-[#252824]">Planned vs. Actual</h3>
          <p className="mt-2 text-sm text-[#5D625A]">
            Your planned meals and real food logs will appear side by side once planning and
            logging are enabled in Milestones 4–5.
          </p>
        </Card>
        <Card className="p-6">
          <h3 className="text-base font-semibold text-[#252824]">AI Coach</h3>
          <p className="mt-2 text-sm text-[#5D625A]">
            Contextual nutrition Q&amp;A with server-enforced daily quota (5/day on Free) arrives in
            Milestone 6.
          </p>
        </Card>
      </div>
    </div>
  );
}
