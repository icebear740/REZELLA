import { useState, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import type { ActivityLevel, DietaryRuleCode, GoalType } from '@rezella/shared';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { FormField } from '../../components/ui/FormField';
import { StatusBanner } from '../../components/ui/StatusBanner';
import {
  ApiClientError,
  confirmAssessment,
  createAssessmentDraft,
  fetchAllergens,
  fetchAssessments,
  updateAssessmentAnswers,
} from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

const GOAL_OPTIONS: Array<{ value: GoalType; label: string; desc: string }> = [
  { value: 'maintain', label: 'Maintain & feel steady', desc: 'Keep weight stable with balanced energy' },
  { value: 'fat_loss', label: 'Gentle fat loss', desc: 'Sustainable deficit without strict deprivation' },
  { value: 'muscle_gain', label: 'Build strength & muscle', desc: 'Support training with adequate protein' },
  { value: 'energy_balance', label: 'Everyday energy & habits', desc: 'Focus on regular, realistic meals' },
];

const ACTIVITY_OPTIONS: Array<{ value: ActivityLevel; label: string }> = [
  { value: 'sedentary', label: 'Mostly desk / study' },
  { value: 'light', label: 'Light walking or 1–2x workouts/wk' },
  { value: 'moderate', label: 'Active 3–4x workouts/wk' },
  { value: 'active', label: 'Very active / daily training' },
];

const DIETARY_RULES: Array<{ code: DietaryRuleCode; label: string }> = [
  { code: 'halal', label: 'Halal' },
  { code: 'no_pork', label: 'No Pork' },
  { code: 'vegetarian', label: 'Vegetarian' },
  { code: 'vegan', label: 'Vegan' },
  { code: 'lactose_free', label: 'Lactose-free' },
  { code: 'low_sugar', label: 'Low added sugar' },
];

export function AssessmentPage() {
  const { token } = useAuth();
  const queryClient = useQueryClient();

  const allergensQuery = useQuery({
    queryKey: ['allergens'],
    queryFn: ({ signal }) => fetchAllergens(token!, signal),
    enabled: Boolean(token),
  });

  const assessmentsQuery = useQuery({
    queryKey: ['assessments'],
    queryFn: ({ signal }) => fetchAssessments(token!, signal),
    enabled: Boolean(token),
  });

  const [step, setStep] = useState<1 | 2 | 3 | 4>(1);
  const [goalType, setGoalType] = useState<GoalType>('maintain');
  const [currentWeightKg, setCurrentWeightKg] = useState('65');
  const [targetWeightKg, setTargetWeightKg] = useState('');
  const [heightCm, setHeightCm] = useState('168');
  const [activityLevel, setActivityLevel] = useState<ActivityLevel>('light');
  const [mealsPerDay, setMealsPerDay] = useState('3');
  const [cookingTimeMin, setCookingTimeMin] = useState('25');
  const [dailyBudgetIdr, setDailyBudgetIdr] = useState('60000');
  const [selectedAllergens, setSelectedAllergens] = useState<string[]>([]);
  const [selectedRules, setSelectedRules] = useState<DietaryRuleCode[]>([]);
  const [consentAccepted, setConsentAccepted] = useState(false);
  const [feedback, setFeedback] = useState<{ tone: 'success' | 'error'; message: string } | null>(
    null,
  );
  const [isSubmitting, setIsSubmitting] = useState(false);

  const latestConfirmed = assessmentsQuery.data?.assessments.find((a) => a.status === 'confirmed');

  function toggleAllergen(code: string) {
    setSelectedAllergens((prev) =>
      prev.includes(code) ? prev.filter((item) => item !== code) : [...prev, code],
    );
  }

  function toggleRule(code: DietaryRuleCode) {
    setSelectedRules((prev) =>
      prev.includes(code) ? prev.filter((item) => item !== code) : [...prev, code],
    );
  }

  async function handleConfirm(event: FormEvent) {
    event.preventDefault();
    if (!token) return;

    setFeedback(null);
    setIsSubmitting(true);
    try {
      const draft = await createAssessmentDraft(token);
      await updateAssessmentAnswers(token, draft.assessment.id, {
        goal_type: goalType,
        current_weight_kg: Number(currentWeightKg),
        target_weight_kg: targetWeightKg ? Number(targetWeightKg) : null,
        height_cm: Number(heightCm),
        activity_level: activityLevel,
        meals_per_day: Number(mealsPerDay),
        cooking_time_min: Number(cookingTimeMin),
        daily_budget_idr: Number(dailyBudgetIdr),
        allergen_codes: selectedAllergens,
        dietary_rules: selectedRules,
      });

      await confirmAssessment(token, draft.assessment.id, consentAccepted);
      await queryClient.invalidateQueries({ queryKey: ['assessments'] });
      setFeedback({
        tone: 'success',
        message: 'Assessment confirmed and saved as an immutable snapshot. You are ready for meal planning.',
      });
    } catch (error) {
      if (error instanceof ApiClientError) {
        setFeedback({ tone: 'error', message: error.message });
      } else {
        setFeedback({ tone: 'error', message: 'Could not save assessment. Please try again.' });
      }
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Assessment</p>
        <h1 className="mt-1 text-2xl font-semibold text-[#252824]">Tell REZELLA about your life</h1>
        <p className="mt-1 text-sm text-[#5D625A]">
          Allergies and dietary rules are treated as hard safety boundaries. You can create a new
          version anytime your routine changes.
        </p>
      </div>

      {latestConfirmed?.snapshot ? (
        <Card className="bg-[#E6EDE5]/55">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="text-base font-semibold text-[#252824]">
              Active Confirmed Snapshot (v{latestConfirmed.version})
            </h2>
            <span className="rounded-full bg-[#30483A] px-3 py-1 text-xs font-medium text-[#FFFDF8]">
              Confirmed
            </span>
          </div>
          <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-3">
            <div>
              <dt className="text-xs text-[#5D625A]">Goal</dt>
              <dd className="font-medium text-[#252824]">{latestConfirmed.snapshot.goal_type}</dd>
            </div>
            <div>
              <dt className="text-xs text-[#5D625A]">Weight / Height</dt>
              <dd className="font-medium text-[#252824]">
                {latestConfirmed.snapshot.current_weight_kg} kg · {latestConfirmed.snapshot.height_cm} cm
              </dd>
            </div>
            <div>
              <dt className="text-xs text-[#5D625A]">Daily Budget</dt>
              <dd className="font-medium text-[#252824]">
                Rp {latestConfirmed.snapshot.daily_budget_idr.toLocaleString('id-ID')}
              </dd>
            </div>
          </dl>
        </Card>
      ) : null}

      <Card>
        <div className="mb-6 flex items-center justify-between border-b border-[#E5DFD3] pb-4">
          <span className="text-xs font-semibold text-[#526B58] uppercase">Step {step} of 4</span>
          <div className="flex gap-1.5">
            {[1, 2, 3, 4].map((num) => (
              <span
                key={num}
                className={`h-2 w-8 rounded-full ${num <= step ? 'bg-[#30483A]' : 'bg-[#E5DFD3]'}`}
              />
            ))}
          </div>
        </div>

        <form onSubmit={handleConfirm} className="space-y-6">
          {feedback ? <StatusBanner tone={feedback.tone} message={feedback.message} /> : null}

          {step === 1 ? (
            <div className="space-y-5">
              <fieldset className="space-y-2">
                <legend className="text-sm font-medium text-[#252824]">Primary goal</legend>
                <div className="grid gap-3 sm:grid-cols-2">
                  {GOAL_OPTIONS.map((option) => (
                    <button
                      key={option.value}
                      type="button"
                      onClick={() => setGoalType(option.value)}
                      className={`rounded-2xl border p-4 text-left transition ${
                        goalType === option.value
                          ? 'border-[#30483A] bg-[#E6EDE5]/60'
                          : 'border-[#D8D1C4] bg-[#FFFDF8] hover:bg-[#EFE9DD]/50'
                      }`}
                    >
                      <p className="text-sm font-semibold text-[#252824]">{option.label}</p>
                      <p className="mt-1 text-xs text-[#5D625A]">{option.desc}</p>
                    </button>
                  ))}
                </div>
              </fieldset>

              <div className="grid gap-4 sm:grid-cols-3">
                <FormField
                  id="assess-weight"
                  label="Current weight (kg)"
                  type="number"
                  step="0.1"
                  required
                  value={currentWeightKg}
                  onChange={(e) => setCurrentWeightKg(e.target.value)}
                />
                <FormField
                  id="assess-target-weight"
                  label="Target weight (kg, optional)"
                  type="number"
                  step="0.1"
                  value={targetWeightKg}
                  onChange={(e) => setTargetWeightKg(e.target.value)}
                />
                <FormField
                  id="assess-height"
                  label="Height (cm)"
                  type="number"
                  step="0.5"
                  required
                  value={heightCm}
                  onChange={(e) => setHeightCm(e.target.value)}
                />
              </div>

              <div className="space-y-2">
                <label htmlFor="assess-activity" className="block text-sm font-medium text-[#252824]">
                  Daily activity level
                </label>
                <select
                  id="assess-activity"
                  value={activityLevel}
                  onChange={(e) => setActivityLevel(e.target.value as ActivityLevel)}
                  className="min-h-11 w-full rounded-2xl border border-[#D8D1C4] bg-[#FFFDF8] px-4 py-2.5 text-sm text-[#252824]"
                >
                  {ACTIVITY_OPTIONS.map((opt) => (
                    <option key={opt.value} value={opt.value}>
                      {opt.label}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          ) : null}

          {step === 2 ? (
            <div className="grid gap-4 sm:grid-cols-3">
              <FormField
                id="assess-meals"
                label="Meals per day"
                type="number"
                min="2"
                max="6"
                required
                value={mealsPerDay}
                onChange={(e) => setMealsPerDay(e.target.value)}
              />
              <FormField
                id="assess-cooking"
                label="Cooking time (min/meal)"
                type="number"
                min="0"
                max="180"
                value={cookingTimeMin}
                onChange={(e) => setCookingTimeMin(e.target.value)}
              />
              <FormField
                id="assess-budget"
                label="Daily food budget (IDR)"
                type="number"
                min="10000"
                step="5000"
                required
                value={dailyBudgetIdr}
                onChange={(e) => setDailyBudgetIdr(e.target.value)}
              />
            </div>
          ) : null}

          {step === 3 ? (
            <div className="space-y-6">
              <div>
                <p className="text-sm font-medium text-[#252824]">
                  Allergies (hard safety constraint)
                </p>
                <p className="mt-1 text-xs text-[#5D625A]">
                  Selected allergens are strictly excluded from meal proposals. Foods with unknown
                  allergen metadata are never marked safe.
                </p>
                <div className="mt-3 flex flex-wrap gap-2">
                  {(allergensQuery.data?.allergens ?? []).map((allergen) => {
                    const active = selectedAllergens.includes(allergen.code);
                    return (
                      <button
                        key={allergen.code}
                        type="button"
                        onClick={() => toggleAllergen(allergen.code)}
                        aria-pressed={active}
                        className={`min-h-10 rounded-full border px-4 text-xs font-medium transition ${
                          active
                            ? 'border-[#30483A] bg-[#30483A] text-[#FFFDF8]'
                            : 'border-[#D8D1C4] bg-[#FFFDF8] text-[#252824] hover:bg-[#EFE9DD]'
                        }`}
                      >
                        {allergen.name}
                      </button>
                    );
                  })}
                </div>
              </div>

              <div>
                <p className="text-sm font-medium text-[#252824]">Dietary rules</p>
                <div className="mt-3 flex flex-wrap gap-2">
                  {DIETARY_RULES.map((rule) => {
                    const active = selectedRules.includes(rule.code);
                    return (
                      <button
                        key={rule.code}
                        type="button"
                        onClick={() => toggleRule(rule.code)}
                        aria-pressed={active}
                        className={`min-h-10 rounded-full border px-4 text-xs font-medium transition ${
                          active
                            ? 'border-[#30483A] bg-[#30483A] text-[#FFFDF8]'
                            : 'border-[#D8D1C4] bg-[#FFFDF8] text-[#252824] hover:bg-[#EFE9DD]'
                        }`}
                      >
                        {rule.label}
                      </button>
                    );
                  })}
                </div>
              </div>
            </div>
          ) : null}

          {step === 4 ? (
            <div className="space-y-5">
              <div>
                <h2 className="text-lg font-semibold text-[#252824]">This Is You</h2>
                <p className="mt-1 text-sm text-[#5D625A]">
                  Review your snapshot before confirming. Confirmed versions are preserved for
                  transparency and safety.
                </p>
              </div>

              <dl className="grid gap-4 rounded-2xl bg-[#EFE9DD]/55 p-5 text-sm sm:grid-cols-2">
                <div>
                  <dt className="text-xs text-[#5D625A]">Goal</dt>
                  <dd className="font-medium text-[#252824]">{goalType}</dd>
                </div>
                <div>
                  <dt className="text-xs text-[#5D625A]">Metrics</dt>
                  <dd className="font-medium text-[#252824]">
                    {currentWeightKg} kg · {heightCm} cm ({activityLevel})
                  </dd>
                </div>
                <div>
                  <dt className="text-xs text-[#5D625A]">Routine &amp; Budget</dt>
                  <dd className="font-medium text-[#252824]">
                    {mealsPerDay} meals/day · Rp {Number(dailyBudgetIdr).toLocaleString('id-ID')}/day
                  </dd>
                </div>
                <div>
                  <dt className="text-xs text-[#5D625A]">Hard Constraints</dt>
                  <dd className="font-medium text-[#252824]">
                    Allergies: {selectedAllergens.length > 0 ? selectedAllergens.join(', ') : 'None'} ·
                    Rules: {selectedRules.length > 0 ? selectedRules.join(', ') : 'None'}
                  </dd>
                </div>
              </dl>

              <label className="flex items-start gap-3 rounded-2xl border border-[#D8D1C4] bg-[#FFFDF8] p-4 text-sm text-[#252824]">
                <input
                  type="checkbox"
                  checked={consentAccepted}
                  onChange={(e) => setConsentAccepted(e.target.checked)}
                  className="mt-1 h-4 w-4 accent-[#30483A]"
                />
                <span>
                  I understand REZELLA provides general wellness guidance, not medical diagnosis or
                  treatment, and I confirm these details to lock my assessment snapshot.
                </span>
              </label>
            </div>
          ) : null}

          <div className="flex items-center justify-between border-t border-[#E5DFD3] pt-4">
            <Button
              type="button"
              variant="ghost"
              disabled={step === 1}
              onClick={() => setStep((s) => (s > 1 ? ((s - 1) as 1 | 2 | 3 | 4) : s))}
            >
              Back
            </Button>

            {step < 4 ? (
              <Button
                type="button"
                onClick={() => setStep((s) => (s < 4 ? ((s + 1) as 1 | 2 | 3 | 4) : s))}
              >
                Continue
              </Button>
            ) : (
              <Button type="submit" isLoading={isSubmitting} disabled={!consentAccepted}>
                Confirm &ldquo;This Is You&rdquo;
              </Button>
            )}
          </div>
        </form>
      </Card>
    </div>
  );
}
