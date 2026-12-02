export const API_VERSION = 'v1' as const;
export const API_BASE_PATH = `/api/${API_VERSION}` as const;

export type ServiceStatus = 'ok' | 'degraded' | 'unavailable';

export interface HealthResponse {
  status: ServiceStatus;
  service: string;
  version: string;
  timestamp: string;
  request_id: string;
}

export interface ReadinessResponse extends HealthResponse {
  checks: {
    database: 'ok' | 'error';
  };
}

export interface ApiErrorEnvelope {
  code: string;
  message: string;
  details?: Record<string, unknown> | null;
  request_id: string;
}

export interface UserProfile {
  id: string;
  display_name: string;
  birth_date: string | null;
  height_cm: string | null;
  timezone: string;
  updated_at: string | null;
}

export interface AuthUser {
  id: string;
  email: string;
  email_verified_at: string | null;
  status: string;
  created_at: string | null;
  profile: UserProfile | null;
}

export interface RegisterPayload {
  email: string;
  password: string;
  display_name: string;
  timezone?: string;
}

export interface LoginPayload {
  email: string;
  password: string;
  device_name?: string;
}

export interface UpdateProfilePayload {
  display_name?: string;
  birth_date?: string | null;
  height_cm?: number | null;
  timezone?: string;
}

export interface AuthResponse {
  user: AuthUser;
  token: string;
  token_type: 'Bearer';
  request_id: string;
}

export interface MeResponse {
  user: AuthUser;
  request_id: string;
}

export interface AllergenItem {
  id: string;
  code: string;
  name: string;
}

export interface AllergensResponse {
  allergens: AllergenItem[];
  request_id: string;
}

export type AssessmentStatus = 'draft' | 'confirmed' | 'superseded';

export type GoalType = 'maintain' | 'fat_loss' | 'muscle_gain' | 'energy_balance';
export type ActivityLevel = 'sedentary' | 'light' | 'moderate' | 'active';
export type DietaryRuleCode =
  | 'halal'
  | 'vegetarian'
  | 'vegan'
  | 'no_pork'
  | 'lactose_free'
  | 'low_sugar';

export interface AssessmentAnswers {
  goal_type?: GoalType;
  current_weight_kg?: number;
  target_weight_kg?: number | null;
  height_cm?: number;
  activity_level?: ActivityLevel;
  meals_per_day?: number;
  cooking_time_min?: number;
  daily_budget_idr?: number;
  allergen_codes?: string[];
  dietary_rules?: DietaryRuleCode[];
}

export interface AssessmentSnapshot {
  version: number;
  confirmed_at: string;
  goal_type: GoalType;
  current_weight_kg: number;
  target_weight_kg: number | null;
  height_cm: number;
  activity_level: ActivityLevel;
  meals_per_day: number;
  cooking_time_min: number;
  daily_budget_idr: number;
  allergen_codes: string[];
  dietary_rules: DietaryRuleCode[];
}

export interface AssessmentRecord {
  id: string;
  version: number;
  status: AssessmentStatus;
  confirmed_at: string | null;
  consent_accepted_at: string | null;
  answers: AssessmentAnswers;
  snapshot: AssessmentSnapshot | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface AssessmentsListResponse {
  assessments: AssessmentRecord[];
  has_confirmed_assessment: boolean;
  request_id: string;
}

export interface AssessmentResponse {
  assessment: AssessmentRecord;
  request_id: string;
}

export type SafetyVerdict = 'SAFE' | 'UNSAFE' | 'UNKNOWN';

export interface FoodSafetyEvaluation {
  verdict: SafetyVerdict;
  reasons: string[];
}

export interface MealNutritionSnapshot {
  food_name: string;
  portion_g: number;
  kcal: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  fiber_g: number;
  sodium_mg: number;
  source_name: string;
  source_revision: string;
}

export interface CatalogFoodItem {
  id: string;
  name: string;
  serving_g: number;
  estimated_price_idr: number | null;
  prep_time_min: number | null;
  meal_categories: string[];
  dietary_tags: string[];
  ingredient_completeness: string;
  verified: boolean;
  safety: FoodSafetyEvaluation;
  serving_nutrition: MealNutritionSnapshot;
  source: {
    name: string | null;
    revision: string | null;
  };
}

export interface FoodsListResponse {
  foods: CatalogFoodItem[];
  request_id: string;
}

export interface PlannedMealItem {
  id: string;
  planned_for: string;
  meal_type: string;
  food_id: string;
  portion_g: number;
  nutrition_snapshot: MealNutritionSnapshot;
  notes: string | null;
}

export interface PlanVersionRecord {
  id: string;
  meal_plan_id: string;
  version_number: number;
  assessment_id: string;
  status: 'draft' | 'active' | 'superseded' | 'rejected';
  approved_at: string | null;
  nutrition_snapshot: {
    targets?: {
      daily_kcal: number;
      protein_g: number;
      carbs_g: number;
      fat_g: number;
      fiber_g: number;
      methodology: string;
    };
    applied_allergen_exclusions?: string[];
    applied_dietary_rules?: string[];
    start_date?: string;
    end_date?: string;
  };
  created_at: string | null;
  meals: PlannedMealItem[];
}

export interface CurrentPlanResponse {
  meal_plan_id: string | null;
  active_version: PlanVersionRecord | null;
  draft_version: PlanVersionRecord | null;
  request_id: string;
}

export interface PlanVersionResponse {
  plan_version: PlanVersionRecord;
  request_id: string;
}

export interface PlanHistoryResponse {
  versions: PlanVersionRecord[];
  request_id: string;
}

export interface AdaptationProposalResponse {
  adaptation: {
    id: string;
    status: string;
    reason_code: string;
    proposal: Record<string, unknown>;
  };
  request_id: string;
}

export interface MacroTotals {
  kcal: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  fiber_g: number;
}

export interface FoodLogItem {
  id: string;
  planned_meal_id: string | null;
  food_id: string | null;
  portion_g: number;
  eaten_at: string;
  source: 'catalog' | 'planned_meal' | 'custom';
  status: string;
  nutrition_snapshot: MealNutritionSnapshot;
}

export interface FoodLogsByDateResponse {
  date: string;
  logs: FoodLogItem[];
  planned_meals: PlannedMealItem[];
  comparison: {
    planned_totals: MacroTotals;
    actual_totals: MacroTotals;
    note: string;
  };
  request_id: string;
}

export interface CreateFoodLogPayload {
  food_id?: string;
  planned_meal_id?: string;
  custom_name?: string;
  portion_g: number;
  eaten_at?: string;
  kcal?: number;
  protein_g?: number;
  carbs_g?: number;
  fat_g?: number;
  fiber_g?: number;
}

export interface ProgressSummaryResponse {
  window_days: number;
  days_logged: number;
  total_logs: number;
  averages_on_logged_days: {
    kcal: number;
    protein_g: number;
    fiber_g: number;
  };
  weight_trend: {
    latest_kg: number | null;
    delta_kg: number | null;
    measurements: Array<{
      id: string;
      weight_kg: number;
      measured_at: string;
    }>;
  };
  request_id: string;
}

export interface AIUsageResponse {
  feature: string;
  plan: string;
  used: number;
  limit: number;
  remaining: number;
  reset_at: string;
  request_id?: string;
}

export interface EntitlementsResponse {
  plan: string;
  features: Record<string, boolean>;
  quotas: Record<string, number>;
  request_id: string;
}

export interface AIChatResponse {
  request_id: string;
  conversation_id: string | null;
  answer: string;
  usage: AIUsageResponse;
  remaining: number;
  billable?: boolean;
  idempotent_replay?: boolean;
}
