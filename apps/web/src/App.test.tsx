import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { App } from './App';
import { AuthProvider } from './lib/authContext';

function renderAt(path: string) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
  });

  return render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <MemoryRouter initialEntries={[path]}>
          <App />
        </MemoryRouter>
      </AuthProvider>
    </QueryClientProvider>,
  );
}

afterEach(() => {
  window.sessionStorage.clear();
  vi.restoreAllMocks();
});

describe('REZELLA Web Foundation & Public Pages', () => {
  it('renders the public landing page with locked tagline and Free quota info', () => {
    renderAt('/');

    expect(
      screen.getByRole('heading', { name: /Health that fits your life\./i }),
    ).toBeInTheDocument();
    expect(screen.getByText(/5 AI Coach prompts\/day/i)).toBeInTheDocument();
  });

  it('renders pricing page with Free 5/day and Plus proposed 50/day without fabricated billing', () => {
    renderAt('/pricing');

    expect(screen.getByRole('heading', { name: /Useful on Free\./i })).toBeInTheDocument();
    expect(screen.getByText(/5 billable AI Coach prompts per day/i)).toBeInTheDocument();
    expect(screen.getByText(/Proposed 50 billable AI Coach prompts per day/i)).toBeInTheDocument();
  });

  it('renders how-it-works, faq, privacy, and terms routes', () => {
    const { unmount } = renderAt('/how-it-works');
    expect(
      screen.getByRole('heading', { name: /Structured nutrition logic/i }),
    ).toBeInTheDocument();
    unmount();

    const faq = renderAt('/faq');
    expect(screen.getByRole('heading', { name: /Frequently asked questions/i })).toBeInTheDocument();
    faq.unmount();

    const privacy = renderAt('/privacy');
    expect(screen.getByRole('heading', { name: /Privacy Notice/i })).toBeInTheDocument();
    privacy.unmount();

    renderAt('/terms');
    expect(screen.getByRole('heading', { name: /Terms of Use/i })).toBeInTheDocument();
  });

  it('redirects unauthenticated visitors from /app to /login', () => {
    renderAt('/app');

    expect(screen.getByRole('heading', { name: /Log in to REZELLA/i })).toBeInTheDocument();
  });
});
