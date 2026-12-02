import { useState, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { StatusBanner } from '../../components/ui/StatusBanner';
import { ApiClientError, fetchAIUsage, sendAICoachMessage } from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

interface ChatMessage {
  id: string;
  role: 'user' | 'assistant';
  text: string;
}

export function CoachPage() {
  const { token } = useAuth();
  const queryClient = useQueryClient();

  const usageQuery = useQuery({
    queryKey: ['ai-usage'],
    queryFn: ({ signal }) => fetchAIUsage(token!, signal),
    enabled: Boolean(token),
  });

  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [conversationId, setConversationId] = useState<string | null>(null);
  const [input, setInput] = useState('');
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [isSending, setIsSending] = useState(false);

  const usage = usageQuery.data;
  const isExhausted = usage !== undefined && usage.remaining <= 0;

  async function handleSend(event: FormEvent) {
    event.preventDefault();
    if (!token || !input.trim()) return;

    const text = input.trim();
    const idempotencyKey =
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `req-${Date.now()}-${Math.random().toString(36).slice(2)}`;

    setErrorMessage(null);
    setIsSending(true);
    setInput('');
    setMessages((prev) => [...prev, { id: `u-${Date.now()}`, role: 'user', text }]);

    try {
      const reply = await sendAICoachMessage(token, idempotencyKey, text, conversationId);
      if (reply.conversation_id) {
        setConversationId(reply.conversation_id);
      }
      setMessages((prev) => [
        ...prev,
        { id: `a-${Date.now()}`, role: 'assistant', text: reply.answer },
      ]);
      await queryClient.invalidateQueries({ queryKey: ['ai-usage'] });
    } catch (error) {
      if (error instanceof ApiClientError) {
        setErrorMessage(error.message);
      } else {
        setErrorMessage('AI Coach is temporarily unavailable. Your planner and food log still work.');
      }
      await queryClient.invalidateQueries({ queryKey: ['ai-usage'] });
    } finally {
      setIsSending(false);
    }
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">AI Coach</p>
          <h1 className="mt-1 text-2xl font-semibold text-[#252824]">Contextual Nutrition Coach</h1>
          <p className="mt-1 text-sm text-[#5D625A]">
            Ask about your meals, targets, or safe swaps. General wellness guidance — never medical
            diagnosis.
          </p>
        </div>

        {usage ? (
          <div className="rounded-2xl border border-[#D8D1C4] bg-[#FFFDF8] px-4 py-2.5 text-right text-xs">
            <p className="font-semibold text-[#30483A]">
              {usage.remaining} / {usage.limit} prompts left today ({usage.plan})
            </p>
            <p className="mt-0.5 text-[#5D625A]">Resets {usage.reset_at.slice(0, 16).replace('T', ' ')}</p>
          </div>
        ) : null}
      </div>

      {isExhausted ? (
        <Card className="bg-[#EFE9DD]/65">
          <h2 className="text-base font-semibold text-[#252824]">Daily AI Coach quota reached</h2>
          <p className="mt-1 text-sm text-[#5D625A]">
            Your 7-day meal planner, food log, and rule-based safety checks remain completely
            usable. Your AI Coach quota resets automatically tomorrow.
          </p>
          <div className="mt-4 flex flex-wrap gap-3">
            <Link
              to="/app/planner"
              className="inline-flex min-h-10 items-center rounded-full bg-[#30483A] px-5 text-xs font-medium text-[#FFFDF8]"
            >
              Open Meal Planner
            </Link>
            <Link
              to="/app/subscription"
              className="inline-flex min-h-10 items-center rounded-full border border-[#D8D1C4] bg-[#FFFDF8] px-5 text-xs font-medium text-[#252824]"
            >
              View Plan &amp; Quotas
            </Link>
          </div>
        </Card>
      ) : null}

      <Card className="space-y-4">
        <div className="min-h-60 space-y-3">
          {messages.length === 0 ? (
            <p className="text-sm text-[#5D625A]">
              Try asking: &ldquo;How can I balance protein on a busy weekday?&rdquo; or &ldquo;Why
              does my plan keep my allergy rules locked?&rdquo;
            </p>
          ) : (
            messages.map((msg) => (
              <div
                key={msg.id}
                className={`rounded-2xl p-4 text-sm leading-relaxed ${
                  msg.role === 'user'
                    ? 'ml-auto max-w-xl bg-[#30483A] text-[#FFFDF8]'
                    : 'mr-auto max-w-xl bg-[#E6EDE5]/65 text-[#252824]'
                }`}
              >
                {msg.text}
              </div>
            ))
          )}
        </div>

        {errorMessage ? <StatusBanner tone="error" message={errorMessage} /> : null}

        <form onSubmit={handleSend} className="flex flex-wrap gap-3 border-t border-[#E5DFD3] pt-4">
          <label htmlFor="coach-input" className="sr-only">
            Ask AI Coach
          </label>
          <input
            id="coach-input"
            type="text"
            maxLength={1000}
            value={input}
            onChange={(e) => setInput(e.target.value)}
            disabled={isSending || isExhausted}
            placeholder={
              isExhausted
                ? 'Daily quota reached — resets tomorrow'
                : 'Ask a nutrition or meal planning question...'
            }
            className="min-h-11 flex-1 rounded-full border border-[#D8D1C4] bg-[#FFFDF8] px-5 text-sm text-[#252824] placeholder:text-[#777A72] focus:border-[#526B58] focus:outline-none disabled:opacity-60"
          />
          <Button type="submit" isLoading={isSending} disabled={isExhausted || !input.trim()}>
            Send
          </Button>
        </form>
      </Card>
    </div>
  );
}
