import { useState, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { FormField } from '../../components/ui/FormField';
import { StatusBanner } from '../../components/ui/StatusBanner';
import {
  ApiClientError,
  createFoodLog,
  deleteFoodLog,
  fetchFoodLogsByDate,
  fetchFoods,
} from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

function todayIsoDate(): string {
  return new Date().toISOString().slice(0, 10);
}

export function FoodLogPage() {
  const { token } = useAuth();
  const queryClient = useQueryClient();

  const [selectedDate, setSelectedDate] = useState(todayIsoDate);
  const [mode, setMode] = useState<'catalog' | 'custom'>('catalog');
  const [selectedFoodId, setSelectedFoodId] = useState('');
  const [portionG, setPortionG] = useState('250');
  const [customName, setCustomName] = useState('');
  const [customKcal, setCustomKcal] = useState('350');
  const [customProtein, setCustomProtein] = useState('18');
  const [feedback, setFeedback] = useState<{ tone: 'success' | 'error'; message: string } | null>(
    null,
  );
  const [isSaving, setIsSaving] = useState(false);

  const logsQuery = useQuery({
    queryKey: ['food-logs', selectedDate],
    queryFn: ({ signal }) => fetchFoodLogsByDate(token!, selectedDate, signal),
    enabled: Boolean(token),
  });

  const foodsQuery = useQuery({
    queryKey: ['foods-catalog'],
    queryFn: ({ signal }) => fetchFoods(token!, '', signal),
    enabled: Boolean(token),
  });

  async function handleLogSubmit(event: FormEvent) {
    event.preventDefault();
    if (!token) return;
    setFeedback(null);
    setIsSaving(true);

    try {
      const eatenAt = `${selectedDate}T12:00:00Z`;
      if (mode === 'catalog') {
        if (!selectedFoodId) {
          setFeedback({ tone: 'error', message: 'Select a food from the catalog first.' });
          setIsSaving(false);
          return;
        }
        await createFoodLog(token, {
          food_id: selectedFoodId,
          portion_g: Number(portionG),
          eaten_at: eatenAt,
        });
      } else {
        await createFoodLog(token, {
          custom_name: customName.trim(),
          portion_g: Number(portionG),
          eaten_at: eatenAt,
          kcal: Number(customKcal),
          protein_g: Number(customProtein),
        });
      }

      await queryClient.invalidateQueries({ queryKey: ['food-logs', selectedDate] });
      await queryClient.invalidateQueries({ queryKey: ['progress-summary'] });
      setCustomName('');
      setFeedback({
        tone: 'success',
        message: 'Meal logged. Your planned meals remain untouched for honest comparison.',
      });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Could not record food log.',
      });
    } finally {
      setIsSaving(false);
    }
  }

  async function handleDelete(logId: string) {
    if (!token) return;
    try {
      await deleteFoodLog(token, logId);
      await queryClient.invalidateQueries({ queryKey: ['food-logs', selectedDate] });
      await queryClient.invalidateQueries({ queryKey: ['progress-summary'] });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Could not delete food log.',
      });
    }
  }

  const comparison = logsQuery.data?.comparison;

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Food Log</p>
          <h1 className="mt-1 text-2xl font-semibold text-[#252824]">Planned vs. Actual</h1>
          <p className="mt-1 text-sm text-[#5D625A]">
            Record what you actually ate without guilt. Missing logs are never assumed to be
            skipped meals.
          </p>
        </div>

        <label className="text-xs font-medium text-[#5D625A]">
          Date
          <input
            type="date"
            value={selectedDate}
            onChange={(e) => setSelectedDate(e.target.value)}
            className="mt-1 block min-h-10 rounded-2xl border border-[#D8D1C4] bg-[#FFFDF8] px-3 text-sm text-[#252824]"
          />
        </label>
      </div>

      {comparison ? (
        <div className="grid gap-4 sm:grid-cols-2">
          <Card className="p-5">
            <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">
              Planned Totals
            </p>
            <p className="mt-2 text-2xl font-semibold text-[#252824]">
              {comparison.planned_totals.kcal} kcal
            </p>
            <p className="mt-1 text-xs text-[#5D625A]">
              Protein {comparison.planned_totals.protein_g}g · Carbs{' '}
              {comparison.planned_totals.carbs_g}g · Fiber {comparison.planned_totals.fiber_g}g
            </p>
          </Card>

          <Card className="bg-[#E6EDE5]/55 p-5">
            <p className="text-xs font-semibold tracking-wide text-[#30483A] uppercase">
              Actual Logged Totals
            </p>
            <p className="mt-2 text-2xl font-semibold text-[#252824]">
              {comparison.actual_totals.kcal} kcal
            </p>
            <p className="mt-1 text-xs text-[#5D625A]">
              Protein {comparison.actual_totals.protein_g}g · Carbs{' '}
              {comparison.actual_totals.carbs_g}g · Fiber {comparison.actual_totals.fiber_g}g
            </p>
          </Card>
        </div>
      ) : null}

      <Card>
        <div className="mb-4 flex items-center gap-2">
          <Button
            type="button"
            variant={mode === 'catalog' ? 'primary' : 'secondary'}
            onClick={() => setMode('catalog')}
          >
            From Catalog
          </Button>
          <Button
            type="button"
            variant={mode === 'custom' ? 'primary' : 'secondary'}
            onClick={() => setMode('custom')}
          >
            Custom / Off-Plan Meal
          </Button>
        </div>

        <form onSubmit={handleLogSubmit} className="space-y-4">
          {feedback ? <StatusBanner tone={feedback.tone} message={feedback.message} /> : null}

          {mode === 'catalog' ? (
            <div className="space-y-1.5">
              <label htmlFor="log-food-select" className="block text-sm font-medium text-[#252824]">
                Catalog Food
              </label>
              <select
                id="log-food-select"
                value={selectedFoodId}
                onChange={(e) => setSelectedFoodId(e.target.value)}
                className="min-h-11 w-full rounded-2xl border border-[#D8D1C4] bg-[#FFFDF8] px-4 text-sm"
              >
                <option value="">Choose a food...</option>
                {(foodsQuery.data?.foods ?? []).map((food) => (
                  <option key={food.id} value={food.id}>
                    {food.name} [{food.safety.verdict}] ({food.serving_nutrition.kcal} kcal /{' '}
                    {food.serving_g}g)
                  </option>
                ))}
              </select>
            </div>
          ) : (
            <div className="grid gap-4 sm:grid-cols-3">
              <FormField
                id="custom-food-name"
                label="Meal name"
                type="text"
                required
                value={customName}
                onChange={(e) => setCustomName(e.target.value)}
                placeholder="e.g. Nasi Padang Ayam Pop"
              />
              <FormField
                id="custom-food-kcal"
                label="Estimated kcal"
                type="number"
                min="0"
                value={customKcal}
                onChange={(e) => setCustomKcal(e.target.value)}
              />
              <FormField
                id="custom-food-protein"
                label="Estimated protein (g)"
                type="number"
                min="0"
                value={customProtein}
                onChange={(e) => setCustomProtein(e.target.value)}
              />
            </div>
          )}

          <div className="flex flex-wrap items-end gap-4">
            <div className="w-44">
              <FormField
                id="log-portion-g"
                label="Portion (g)"
                type="number"
                min="1"
                required
                value={portionG}
                onChange={(e) => setPortionG(e.target.value)}
              />
            </div>
            <Button type="submit" isLoading={isSaving}>
              Log Meal
            </Button>
          </div>
        </form>
      </Card>

      <div className="grid gap-5 lg:grid-cols-2">
        <Card className="p-5">
          <h2 className="text-sm font-semibold text-[#252824]">Planned Meals ({selectedDate})</h2>
          {(logsQuery.data?.planned_meals.length ?? 0) === 0 ? (
            <p className="mt-3 text-xs text-[#5D625A]">No active planned meals for this date.</p>
          ) : (
            <ul className="mt-3 divide-y divide-[#E5DFD3] text-sm">
              {logsQuery.data?.planned_meals.map((meal) => (
                <li key={meal.id} className="py-2.5 first:pt-0 last:pb-0">
                  <p className="text-xs font-semibold text-[#526B58] uppercase">{meal.meal_type}</p>
                  <p className="font-medium text-[#252824]">{meal.nutrition_snapshot.food_name}</p>
                  <p className="text-xs text-[#5D625A]">
                    {meal.portion_g}g · {meal.nutrition_snapshot.kcal} kcal
                  </p>
                </li>
              ))}
            </ul>
          )}
        </Card>

        <Card className="p-5">
          <h2 className="text-sm font-semibold text-[#252824]">Actual Logged ({selectedDate})</h2>
          {(logsQuery.data?.logs.length ?? 0) === 0 ? (
            <p className="mt-3 text-xs text-[#5D625A]">{comparison?.note}</p>
          ) : (
            <ul className="mt-3 divide-y divide-[#E5DFD3] text-sm">
              {logsQuery.data?.logs.map((log) => (
                <li
                  key={log.id}
                  className="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0"
                >
                  <div>
                    <p className="font-medium text-[#252824]">
                      {log.nutrition_snapshot.food_name}
                    </p>
                    <p className="text-xs text-[#5D625A]">
                      {log.portion_g}g · {log.nutrition_snapshot.kcal} kcal · {log.source}
                    </p>
                  </div>
                  <Button variant="ghost" onClick={() => handleDelete(log.id)}>
                    Remove
                  </Button>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </div>
  );
}
