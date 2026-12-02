import {
  API_BASE_PATH,
  type AIChatResponse,
  type AIUsageResponse,
  type AdaptationProposalResponse,
  type AllergensResponse,
  type ApiErrorEnvelope,
  type AssessmentAnswers,
  type AssessmentResponse,
  type AssessmentsListResponse,
  type AuthResponse,
  type CreateFoodLogPayload,
  type CurrentPlanResponse,
  type EntitlementsResponse,
  type FoodLogItem,
  type FoodLogsByDateResponse,
  type FoodsListResponse,
  type HealthResponse,
  type LoginPayload,
  type MeResponse,
  type PlanHistoryResponse,
  type PlanVersionResponse,
  type ProgressSummaryResponse,
  type RegisterPayload,
  type UpdateProfilePayload,
} from '@rezella/shared';

export const API_BASE_URL =
  import.meta.env.VITE_API_BASE_URL ?? `http://127.0.0.1:8000${API_BASE_PATH}`;

export class ApiClientError extends Error {
  public readonly status: number;
  public readonly code: string;
  public readonly details: Record<string, unknown> | null;
  public readonly requestId: string;

  constructor(status: number, envelope: Partial<ApiErrorEnvelope>, fallbackMessage: string) {
    super(envelope.message ?? fallbackMessage);
    this.name = 'ApiClientError';
    this.status = status;
    this.code = envelope.code ?? 'REQUEST_FAILED';
    this.details = envelope.details ?? null;
    this.requestId = envelope.request_id ?? '';
  }
}

async function requestJson<T>(
  path: string,
  options: {
    method?: 'GET' | 'POST' | 'PATCH' | 'DELETE';
    token?: string | null;
    body?: unknown;
    headers?: Record<string, string>;
    signal?: AbortSignal;
  } = {},
): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...(options.headers ?? {}),
  };

  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  if (options.token) {
    headers.Authorization = `Bearer ${options.token}`;
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    method: options.method ?? 'GET',
    headers,
    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    signal: options.signal,
  });

  const isJson = response.headers.get('content-type')?.includes('application/json');
  const payload = isJson ? ((await response.json()) as unknown) : null;

  if (!response.ok) {
    const envelope = (payload && typeof payload === 'object' ? payload : {}) as Partial<ApiErrorEnvelope>;
    throw new ApiClientError(
      response.status,
      envelope,
      `Request failed with status ${response.status}`,
    );
  }

  return payload as T;
}

export function fetchApiHealth(signal?: AbortSignal): Promise<HealthResponse> {
  return requestJson<HealthResponse>('/health', { signal });
}

export function registerAccount(payload: RegisterPayload): Promise<AuthResponse> {
  return requestJson<AuthResponse>('/auth/register', {
    method: 'POST',
    body: payload,
  });
}

export function loginAccount(payload: LoginPayload): Promise<AuthResponse> {
  return requestJson<AuthResponse>('/auth/login', {
    method: 'POST',
    body: payload,
  });
}

export function logoutAccount(token: string): Promise<{ status: string; request_id: string }> {
  return requestJson('/auth/logout', {
    method: 'POST',
    token,
  });
}

export function fetchCurrentUser(token: string, signal?: AbortSignal): Promise<MeResponse> {
  return requestJson<MeResponse>('/me', {
    token,
    signal,
  });
}

export function updateCurrentProfile(
  token: string,
  payload: UpdateProfilePayload,
): Promise<MeResponse> {
  return requestJson<MeResponse>('/me', {
    method: 'PATCH',
    token,
    body: payload,
  });
}

export function fetchAllergens(token: string, signal?: AbortSignal): Promise<AllergensResponse> {
  return requestJson<AllergensResponse>('/allergens', { token, signal });
}

export function fetchAssessments(
  token: string,
  signal?: AbortSignal,
): Promise<AssessmentsListResponse> {
  return requestJson<AssessmentsListResponse>('/assessments', { token, signal });
}

export function createAssessmentDraft(token: string): Promise<AssessmentResponse> {
  return requestJson<AssessmentResponse>('/assessments', {
    method: 'POST',
    token,
  });
}

export function updateAssessmentAnswers(
  token: string,
  assessmentId: string,
  answers: AssessmentAnswers,
): Promise<AssessmentResponse> {
  return requestJson<AssessmentResponse>(`/assessments/${assessmentId}`, {
    method: 'PATCH',
    token,
    body: { answers },
  });
}

export function confirmAssessment(
  token: string,
  assessmentId: string,
  consentAccepted: boolean,
): Promise<AssessmentResponse> {
  return requestJson<AssessmentResponse>(`/assessments/${assessmentId}/confirm`, {
    method: 'POST',
    token,
    body: { consent_accepted: consentAccepted },
  });
}

export function fetchFoods(
  token: string,
  query = '',
  signal?: AbortSignal,
): Promise<FoodsListResponse> {
  const suffix = query.trim() ? `?query=${encodeURIComponent(query.trim())}` : '';
  return requestJson<FoodsListResponse>(`/foods${suffix}`, { token, signal });
}

export function fetchCurrentPlan(
  token: string,
  signal?: AbortSignal,
): Promise<CurrentPlanResponse> {
  return requestJson<CurrentPlanResponse>('/plans/current', { token, signal });
}

export function fetchPlanHistory(
  token: string,
  signal?: AbortSignal,
): Promise<PlanHistoryResponse> {
  return requestJson<PlanHistoryResponse>('/plans/history', { token, signal });
}

export function generatePlanDraft(token: string, days = 7): Promise<PlanVersionResponse> {
  return requestJson<PlanVersionResponse>('/plans/generate', {
    method: 'POST',
    token,
    body: { days },
  });
}

export function approvePlanVersion(
  token: string,
  mealPlanId: string,
  versionNumber: number,
): Promise<PlanVersionResponse> {
  return requestJson<PlanVersionResponse>(
    `/plans/${mealPlanId}/versions/${versionNumber}/approve`,
    {
      method: 'POST',
      token,
    },
  );
}

export function proposeMealAdaptation(
  token: string,
  mealPlanId: string,
  plannedMealId: string,
  replacementFoodId: string,
): Promise<AdaptationProposalResponse> {
  return requestJson<AdaptationProposalResponse>(`/plans/${mealPlanId}/adaptations`, {
    method: 'POST',
    token,
    body: {
      planned_meal_id: plannedMealId,
      replacement_food_id: replacementFoodId,
      reason_code: 'user_preference_swap',
    },
  });
}

export function approveMealAdaptation(
  token: string,
  adaptationId: string,
): Promise<PlanVersionResponse> {
  return requestJson<PlanVersionResponse>(`/adaptations/${adaptationId}/approve`, {
    method: 'POST',
    token,
  });
}

export function fetchFoodLogsByDate(
  token: string,
  date: string,
  signal?: AbortSignal,
): Promise<FoodLogsByDateResponse> {
  return requestJson<FoodLogsByDateResponse>(`/food-logs?date=${encodeURIComponent(date)}`, {
    token,
    signal,
  });
}

export function createFoodLog(
  token: string,
  payload: CreateFoodLogPayload,
): Promise<{ food_log: FoodLogItem; request_id: string }> {
  return requestJson('/food-logs', {
    method: 'POST',
    token,
    body: payload,
  });
}

export function deleteFoodLog(
  token: string,
  foodLogId: string,
): Promise<{ status: string; request_id: string }> {
  return requestJson(`/food-logs/${foodLogId}`, {
    method: 'DELETE',
    token,
  });
}

export function fetchProgressSummary(
  token: string,
  signal?: AbortSignal,
): Promise<ProgressSummaryResponse> {
  return requestJson<ProgressSummaryResponse>('/progress/summary', { token, signal });
}

export function recordWeightMeasurement(
  token: string,
  weightKg: number,
): Promise<{ measurement: { id: string; weight_kg: number; measured_at: string }; request_id: string }> {
  return requestJson('/measurements', {
    method: 'POST',
    token,
    body: { weight_kg: weightKg },
  });
}

export function fetchAIUsage(token: string, signal?: AbortSignal): Promise<AIUsageResponse> {
  return requestJson<AIUsageResponse>('/ai/usage', { token, signal });
}

export function fetchEntitlements(
  token: string,
  signal?: AbortSignal,
): Promise<EntitlementsResponse> {
  return requestJson<EntitlementsResponse>('/entitlements', { token, signal });
}

export function sendAICoachMessage(
  token: string,
  idempotencyKey: string,
  message: string,
  conversationId?: string | null,
): Promise<AIChatResponse> {
  return requestJson<AIChatResponse>('/ai/chat', {
    method: 'POST',
    token,
    headers: { 'Idempotency-Key': idempotencyKey },
    body: {
      message,
      conversation_id: conversationId ?? null,
    },
  });
}

export function exportAccountData(token: string): Promise<Record<string, unknown>> {
  return requestJson<Record<string, unknown>>('/account/export', { token });
}

export function deleteAccount(
  token: string,
  currentPassword: string,
): Promise<{ status: string; request_id: string }> {
  return requestJson('/account', {
    method: 'DELETE',
    token,
    body: { current_password: currentPassword },
  });
}
