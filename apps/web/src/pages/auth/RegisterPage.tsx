import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { FormField } from '../../components/ui/FormField';
import { StatusBanner } from '../../components/ui/StatusBanner';
import { ApiClientError } from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

export function RegisterPage() {
  const { register } = useAuth();
  const navigate = useNavigate();

  const [displayName, setDisplayName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent) {
    event.preventDefault();
    setErrorMessage(null);

    if (!displayName.trim() || !email.trim() || password.length < 8) {
      setErrorMessage('Please enter your name, a valid email, and a password of at least 8 characters.');
      return;
    }

    setIsSubmitting(true);
    try {
      await register({
        display_name: displayName.trim(),
        email: email.trim(),
        password,
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'Asia/Jakarta',
      });
      navigate('/app', { replace: true });
    } catch (error) {
      if (error instanceof ApiClientError) {
        setErrorMessage(error.message);
      } else {
        setErrorMessage('Unable to reach the server. Please try again.');
      }
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <div className="mx-auto max-w-md px-4 py-14 sm:px-6">
      <Card>
        <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Get started</p>
        <h1 className="mt-2 text-2xl font-semibold text-[#252824]">Create your REZELLA account</h1>
        <p className="mt-2 text-sm text-[#5D625A]">
          You can skip the nutrition assessment during signup and complete it whenever you&apos;re
          ready to build your first plan.
        </p>

        <form onSubmit={handleSubmit} className="mt-6 space-y-4" noValidate>
          {errorMessage ? <StatusBanner tone="error" message={errorMessage} /> : null}

          <FormField
            id="register-name"
            label="Display name"
            type="text"
            autoComplete="name"
            required
            value={displayName}
            onChange={(e) => setDisplayName(e.target.value)}
            placeholder="How should we call you?"
          />

          <FormField
            id="register-email"
            label="Email"
            type="email"
            autoComplete="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="you@example.com"
          />

          <FormField
            id="register-password"
            label="Password"
            type="password"
            autoComplete="new-password"
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            helperText="Minimum 8 characters with letters and numbers."
          />

          <Button type="submit" isLoading={isSubmitting} className="w-full">
            Create free account
          </Button>
        </form>

        <p className="mt-6 text-center text-sm text-[#5D625A]">
          Already have an account?{' '}
          <Link to="/login" className="font-medium text-[#30483A] underline underline-offset-4">
            Log in
          </Link>
        </p>
      </Card>
    </div>
  );
}
