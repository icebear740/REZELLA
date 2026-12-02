import { useState, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { FormField } from '../../components/ui/FormField';
import { StatusBanner } from '../../components/ui/StatusBanner';
import { ApiClientError, fetchProgressSummary, recordWeightMeasurement } from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

export function ProgressPage() {
  const { token } = useAuth();
  const queryClient = useQueryClient();

  const summaryQuery = useQuery({
    queryKey: ['progress-summary'],
    queryFn: ({ signal }) => fetchProgressSummary(token!, signal),
    enabled: Boolean(token),
  });

  const [weightKg, setWeightKg] = useState('');
  const [feedback, setFeedback] = useState<{ tone: 'success' | 'error'; message: string } | null>(
    null,
  );
  const [isSaving, setIsSaving] = useState(false);

  async function handleWeightSubmit(event: FormEvent) {
    event.preventDefault();
    if (!token || !weightKg) return;

    setFeedback(null);
    setIsSaving(true);
    try {
      await recordWeightMeasurement(token, Number(weightKg));
      await queryClient.invalidateQueries({ queryKey: ['progress-summary'] });
      setWeightKg('');
      setFeedback({ tone: 'success', message: 'Weight check-in saved to your immutable history.' });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Could not save measurement.',
      });
    } finally {
      setIsSaving(false);
    }
  }

  const data = summaryQuery.data;

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Progress</p>
        <h1 className="mt-1 text-2xl font-semibold text-[#252824]">7-Day Habit &amp; Weight Overview</h1>
        <p className="mt-1 text-sm text-[#5D625A]">
          Calm trends over time — no streak resets, no punishment for quiet days.
        </p>
      </div>

      {data ? (
        <div className="grid gap-4 sm:grid-cols-3">
          <Card className="p-5">
            <p className="text-xs text-[#5D625A]">Days Logged (Last 7d)</p>
            <p className="mt-1 text-2xl font-semibold text-[#252824]">{data.days_logged} / 7</p>
            <p className="mt-1 text-xs text-[#5D625A]">{data.total_logs} total meal entries</p>
          </Card>

          <Card className="p-5">
            <p className="text-xs text-[#5D625A]">Avg on Logged Days</p>
            <p className="mt-1 text-2xl font-semibold text-[#252824]">
              {data.averages_on_logged_days.kcal} kcal
            </p>
            <p className="mt-1 text-xs text-[#5D625A]">
              Protein {data.averages_on_logged_days.protein_g}g · Fiber{' '}
              {data.averages_on_logged_days.fiber_g}g
            </p>
          </Card>

          <Card className="bg-[#E6EDE5]/55 p-5">
            <p className="text-xs text-[#30483A]">Latest Weight</p>
            <p className="mt-1 text-2xl font-semibold text-[#252824]">
              {data.weight_trend.latest_kg !== null ? `${data.weight_trend.latest_kg} kg` : '—'}
            </p>
            <p className="mt-1 text-xs text-[#5D625A]">
              {data.weight_trend.delta_kg !== null
                ? `Change across recent check-ins: ${data.weight_trend.delta_kg > 0 ? '+' : ''}${data.weight_trend.delta_kg} kg`
                : 'Log 2+ check-ins to see trend'}
            </p>
          </Card>
        </div>
      ) : null}

      <Card>
        <h2 className="text-base font-semibold text-[#252824]">Record a weight check-in</h2>
        <form onSubmit={handleWeightSubmit} className="mt-4 space-y-4">
          {feedback ? <StatusBanner tone={feedback.tone} message={feedback.message} /> : null}
          <div className="flex flex-wrap items-end gap-4">
            <div className="w-52">
              <FormField
                id="progress-weight-kg"
                label="Weight (kg)"
                type="number"
                step="0.1"
                min="25"
                max="350"
                required
                value={weightKg}
                onChange={(e) => setWeightKg(e.target.value)}
                placeholder="e.g. 64.5"
              />
            </div>
            <Button type="submit" isLoading={isSaving}>
              Save Check-In
            </Button>
          </div>
        </form>
      </Card>

      {(data?.weight_trend.measurements.length ?? 0) > 0 ? (
        <Card className="p-5">
          <h2 className="text-sm font-semibold text-[#252824]">Recent Weight History</h2>
          <ul className="mt-3 divide-y divide-[#E5DFD3] text-sm">
            {data?.weight_trend.measurements.map((m) => (
              <li key={m.id} className="flex items-center justify-between py-2 first:pt-0 last:pb-0">
                <span className="font-medium text-[#252824]">{m.weight_kg} kg</span>
                <span className="text-xs text-[#5D625A]">{m.measured_at.slice(0, 10)}</span>
              </li>
            ))}
          </ul>
        </Card>
      ) : null}
    </div>
  );
}
