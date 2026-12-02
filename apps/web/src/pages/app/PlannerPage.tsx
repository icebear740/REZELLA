import { useMemo, useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import type { PlannedMealItem } from '@rezella/shared';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { StatusBanner } from '../../components/ui/StatusBanner';
import {
  ApiClientError,
  approveMealAdaptation,
  approvePlanVersion,
  fetchAssessments,
  fetchCurrentPlan,
  fetchFoods,
  fetchPlanHistory,
  generatePlanDraft,
  proposeMealAdaptation,
} from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

export function PlannerPage() {
  const { token } = useAuth();
  const queryClient = useQueryClient();

  const assessmentsQuery = useQuery({
    queryKey: ['assessments'],
    queryFn: ({ signal }) => fetchAssessments(token!, signal),
    enabled: Boolean(token),
  });

  const planQuery = useQuery({
    queryKey: ['current-plan'],
    queryFn: ({ signal }) => fetchCurrentPlan(token!, signal),
    enabled: Boolean(token),
  });

  const historyQuery = useQuery({
    queryKey: ['plan-history'],
    queryFn: ({ signal }) => fetchPlanHistory(token!, signal),
    enabled: Boolean(token),
  });

  const foodsQuery = useQuery({
    queryKey: ['foods-catalog'],
    queryFn: ({ signal }) => fetchFoods(token!, '', signal),
    enabled: Boolean(token),
  });

  const [feedback, setFeedback] = useState<{ tone: 'success' | 'error'; message: string } | null>(
    null,
  );
  const [isGenerating, setIsGenerating] = useState(false);
  const [isApproving, setIsApproving] = useState(false);
  const [swapMeal, setSwapMeal] = useState<PlannedMealItem | null>(null);
  const [selectedFoodId, setSelectedFoodId] = useState('');
  const [isSwapping, setIsSwapping] = useState(false);

  const hasConfirmedAssessment = assessmentsQuery.data?.has_confirmed_assessment ?? false;
  const activeVersion = planQuery.data?.active_version ?? null;
  const draftVersion = planQuery.data?.draft_version ?? null;
  const displayVersion = draftVersion ?? activeVersion;

  const groupedMeals = useMemo(() => {
    const map = new Map<string, PlannedMealItem[]>();
    for (const meal of displayVersion?.meals ?? []) {
      const list = map.get(meal.planned_for) ?? [];
      list.push(meal);
      map.set(meal.planned_for, list);
    }
    return Array.from(map.entries());
  }, [displayVersion]);

  const safeFoods = useMemo(
    () => (foodsQuery.data?.foods ?? []).filter((f) => f.safety.verdict === 'SAFE'),
    [foodsQuery.data?.foods],
  );

  async function handleGenerate() {
    if (!token) return;
    setFeedback(null);
    setIsGenerating(true);
    try {
      await generatePlanDraft(token, 7);
      await queryClient.invalidateQueries({ queryKey: ['current-plan'] });
      await queryClient.invalidateQueries({ queryKey: ['plan-history'] });
      setFeedback({
        tone: 'success',
        message: '7-day draft generated using verified safe foods. Review and approve to activate.',
      });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Failed to generate plan draft.',
      });
    } finally {
      setIsGenerating(false);
    }
  }

  async function handleApproveDraft() {
    if (!token || !draftVersion) return;
    setFeedback(null);
    setIsApproving(true);
    try {
      await approvePlanVersion(token, draftVersion.meal_plan_id, draftVersion.version_number);
      await queryClient.invalidateQueries({ queryKey: ['current-plan'] });
      await queryClient.invalidateQueries({ queryKey: ['plan-history'] });
      setFeedback({
        tone: 'success',
        message: `Plan v${draftVersion.version_number} approved and activated. Previous versions remain preserved.`,
      });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Failed to approve draft plan.',
      });
    } finally {
      setIsApproving(false);
    }
  }

  async function handleConfirmSwap() {
    if (!token || !activeVersion || !swapMeal || !selectedFoodId) return;
    setFeedback(null);
    setIsSwapping(true);
    try {
      const proposal = await proposeMealAdaptation(
        token,
        activeVersion.meal_plan_id,
        swapMeal.id,
        selectedFoodId,
      );
      await approveMealAdaptation(token, proposal.adaptation.id);
      await queryClient.invalidateQueries({ queryKey: ['current-plan'] });
      await queryClient.invalidateQueries({ queryKey: ['plan-history'] });
      setSwapMeal(null);
      setSelectedFoodId('');
      setFeedback({
        tone: 'success',
        message: 'Safe substitution applied as a new plan version. Prior version preserved.',
      });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Substitution failed.',
      });
    } finally {
      setIsSwapping(false);
    }
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Planner</p>
          <h1 className="mt-1 text-2xl font-semibold text-[#252824]">7-Day Adaptive Meal Plan</h1>
          <p className="mt-1 text-sm text-[#5D625A]">
            Deterministic safety checks exclude your restricted allergens and unverified foods.
          </p>
        </div>

        {hasConfirmedAssessment ? (
          <Button onClick={handleGenerate} isLoading={isGenerating}>
            Generate 7-Day Draft
          </Button>
        ) : null}
      </div>

      {feedback ? <StatusBanner tone={feedback.tone} message={feedback.message} /> : null}

      {!hasConfirmedAssessment ? (
        <Card className="bg-[#EFE9DD]/60">
          <h2 className="text-lg font-semibold text-[#252824]">Confirm your assessment first</h2>
          <p className="mt-2 text-sm text-[#5D625A]">
            Before generating a meal plan, REZELLA needs your confirmed goals, allergies, and
            dietary rules so every suggestion stays safe.
          </p>
          <div className="mt-5">
            <Link
              to="/app/assessment"
              className="inline-flex min-h-11 items-center rounded-full bg-[#30483A] px-6 text-sm font-medium text-[#FFFDF8] hover:bg-[#24372C]"
            >
              Complete assessment
            </Link>
          </div>
        </Card>
      ) : null}

      {draftVersion ? (
        <Card className="border-[#526B58] bg-[#E6EDE5]/55">
          <div className="flex flex-wrap items-center justify-between gap-4">
            <div>
              <span className="rounded-full bg-[#30483A] px-3 py-1 text-xs font-medium text-[#FFFDF8]">
                Draft v{draftVersion.version_number} · Pending your approval
              </span>
              <p className="mt-2 text-sm text-[#252824]">
                Review this candidate week below. Nothing activates until you approve it.
              </p>
            </div>
            <Button onClick={handleApproveDraft} isLoading={isApproving}>
              Approve &amp; Activate v{draftVersion.version_number}
            </Button>
          </div>
        </Card>
      ) : null}

      {displayVersion?.nutrition_snapshot.targets ? (
        <Card className="p-5">
          <h2 className="text-sm font-semibold text-[#252824]">
            Daily Nutrition Targets ({displayVersion.status.toUpperCase()} v
            {displayVersion.version_number})
          </h2>
          <dl className="mt-3 grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
            <div>
              <dt className="text-xs text-[#5D625A]">Calories</dt>
              <dd className="font-semibold">{displayVersion.nutrition_snapshot.targets.daily_kcal} kcal</dd>
            </div>
            <div>
              <dt className="text-xs text-[#5D625A]">Protein</dt>
              <dd className="font-semibold">{displayVersion.nutrition_snapshot.targets.protein_g} g</dd>
            </div>
            <div>
              <dt className="text-xs text-[#5D625A]">Carbs</dt>
              <dd className="font-semibold">{displayVersion.nutrition_snapshot.targets.carbs_g} g</dd>
            </div>
            <div>
              <dt className="text-xs text-[#5D625A]">Fat</dt>
              <dd className="font-semibold">{displayVersion.nutrition_snapshot.targets.fat_g} g</dd>
            </div>
            <div>
              <dt className="text-xs text-[#5D625A]">Fiber</dt>
              <dd className="font-semibold">{displayVersion.nutrition_snapshot.targets.fiber_g} g</dd>
            </div>
          </dl>
        </Card>
      ) : null}

      {swapMeal && activeVersion ? (
        <Card className="border-[#30483A] bg-[#FFFDF8]">
          <h2 className="text-base font-semibold text-[#252824]">
            Propose Safe Substitution ({swapMeal.planned_for} · {swapMeal.meal_type})
          </h2>
          <p className="mt-1 text-xs text-[#5D625A]">
            Replacing: <strong>{swapMeal.nutrition_snapshot.food_name}</strong>. Only verified SAFE
            foods for your constraints are selectable.
          </p>
          <div className="mt-4 flex flex-wrap items-center gap-3">
            <select
              value={selectedFoodId}
              onChange={(e) => setSelectedFoodId(e.target.value)}
              className="min-h-11 flex-1 rounded-2xl border border-[#D8D1C4] bg-[#FFFDF8] px-4 text-sm"
            >
              <option value="">Select verified safe replacement...</option>
              {safeFoods.map((food) => (
                <option key={food.id} value={food.id}>
                  {food.name} ({food.serving_nutrition.kcal} kcal · {food.serving_nutrition.protein_g}g P)
                </option>
              ))}
            </select>
            <Button
              onClick={handleConfirmSwap}
              isLoading={isSwapping}
              disabled={!selectedFoodId}
            >
              Approve Swap
            </Button>
            <Button variant="ghost" onClick={() => setSwapMeal(null)}>
              Cancel
            </Button>
          </div>
        </Card>
      ) : null}

      {groupedMeals.length > 0 ? (
        <div className="space-y-4">
          {groupedMeals.map(([date, meals]) => (
            <Card key={date} className="p-5">
              <h3 className="text-sm font-semibold text-[#30483A]">{date}</h3>
              <div className="mt-3 divide-y divide-[#E5DFD3]">
                {meals.map((meal) => (
                  <div
                    key={meal.id}
                    className="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                  >
                    <div>
                      <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">
                        {meal.meal_type}
                      </p>
                      <p className="text-sm font-medium text-[#252824]">
                        {meal.nutrition_snapshot.food_name}
                      </p>
                      <p className="text-xs text-[#5D625A]">
                        {meal.portion_g}g · {meal.nutrition_snapshot.kcal} kcal ·{' '}
                        {meal.nutrition_snapshot.protein_g}g protein
                      </p>
                    </div>
                    {activeVersion && displayVersion?.id === activeVersion.id ? (
                      <Button
                        variant="secondary"
                        onClick={() => {
                          setSwapMeal(meal);
                          setSelectedFoodId('');
                        }}
                      >
                        Swap
                      </Button>
                    ) : null}
                  </div>
                ))}
              </div>
            </Card>
          ))}
        </div>
      ) : null}

      {(historyQuery.data?.versions.length ?? 0) > 0 ? (
        <Card className="p-5">
          <h2 className="text-sm font-semibold text-[#252824]">Immutable Plan Version History</h2>
          <ul className="mt-3 space-y-2 text-xs text-[#5D625A]">
            {historyQuery.data?.versions.map((v) => (
              <li key={v.id} className="flex items-center justify-between">
                <span>
                  Version {v.version_number} ({v.status})
                </span>
                <span>{v.approved_at ? `Approved ${v.approved_at}` : 'Not approved'}</span>
              </li>
            ))}
          </ul>
        </Card>
      ) : null}
    </div>
  );
}
