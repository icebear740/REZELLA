import { useQuery } from '@tanstack/react-query';
import { Card } from '../../components/ui/Card';
import { fetchAIUsage, fetchEntitlements } from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

export function SubscriptionPage() {
  const { token } = useAuth();

  const entitlementsQuery = useQuery({
    queryKey: ['entitlements'],
    queryFn: ({ signal }) => fetchEntitlements(token!, signal),
    enabled: Boolean(token),
  });

  const usageQuery = useQuery({
    queryKey: ['ai-usage'],
    queryFn: ({ signal }) => fetchAIUsage(token!, signal),
    enabled: Boolean(token),
  });

  const ent = entitlementsQuery.data;
  const usage = usageQuery.data;

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">
          Plan &amp; Quota
        </p>
        <h1 className="mt-1 text-2xl font-semibold text-[#252824]">Your REZELLA Plan</h1>
        <p className="mt-1 text-sm text-[#5D625A]">
          All plan entitlements and daily AI quotas are verified and enforced server-side.
        </p>
      </div>

      <Card className="bg-[#E6EDE5]/55">
        <p className="text-xs font-semibold text-[#30483A] uppercase">Current Server Plan</p>
        <p className="mt-1 text-2xl font-semibold text-[#252824]">
          {ent ? ent.plan.toUpperCase() : 'Loading...'}
        </p>
        {usage ? (
          <p className="mt-2 text-sm text-[#5D625A]">
            AI Coach Daily Quota: <strong>{usage.used}</strong> used /{' '}
            <strong>{usage.limit}</strong> daily limit ({usage.remaining} remaining).
          </p>
        ) : null}
      </Card>

      {ent ? (
        <Card className="p-5">
          <h2 className="text-sm font-semibold text-[#252824]">Active Entitlements</h2>
          <ul className="mt-3 divide-y divide-[#E5DFD3] text-sm">
            {Object.entries(ent.features).map(([key, enabled]) => (
              <li key={key} className="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                <span className="text-[#252824]">{key}</span>
                <span
                  className={`rounded-full px-3 py-0.5 text-xs font-medium ${
                    enabled ? 'bg-[#E6EDE5] text-[#30483A]' : 'bg-[#EFE9DD] text-[#5D625A]'
                  }`}
                >
                  {enabled ? 'Enabled' : 'Plus (Post-MVP)'}
                </span>
              </li>
            ))}
          </ul>
        </Card>
      ) : null}

      <Card className="p-5 text-xs text-[#5D625A]">
        Live payment processing and Plus billing are intentionally disabled during early web beta.
        Core nutrition safety, planning, and logging are never paywalled.
      </Card>
    </div>
  );
}
