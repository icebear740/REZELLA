import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { FormField } from '../../components/ui/FormField';
import { StatusBanner } from '../../components/ui/StatusBanner';
import {
  ApiClientError,
  deleteAccount,
  exportAccountData,
  updateCurrentProfile,
} from '../../lib/apiClient';
import { useAuth } from '../../lib/useAuth';

export function AccountPage() {
  const { user, token, logout, refreshUser } = useAuth();
  const navigate = useNavigate();

  const [displayName, setDisplayName] = useState(user?.profile?.display_name ?? '');
  const [birthDate, setBirthDate] = useState(user?.profile?.birth_date ?? '');
  const [heightCm, setHeightCm] = useState(user?.profile?.height_cm ?? '');
  const [timezone, setTimezone] = useState(user?.profile?.timezone ?? 'Asia/Jakarta');
  const [feedback, setFeedback] = useState<{ tone: 'success' | 'error'; message: string } | null>(
    null,
  );
  const [isSaving, setIsSaving] = useState(false);

  const [isExporting, setIsExporting] = useState(false);
  const [deletePassword, setDeletePassword] = useState('');
  const [deleteError, setDeleteError] = useState<string | null>(null);
  const [isDeleting, setIsDeleting] = useState(false);

  async function handleSave(event: FormEvent) {
    event.preventDefault();
    if (!token) return;

    setFeedback(null);
    setIsSaving(true);
    try {
      await updateCurrentProfile(token, {
        display_name: displayName.trim(),
        birth_date: birthDate || null,
        height_cm: heightCm ? Number(heightCm) : null,
        timezone: timezone.trim() || 'Asia/Jakarta',
      });
      await refreshUser();
      setFeedback({ tone: 'success', message: 'Your profile has been updated.' });
    } catch (error) {
      if (error instanceof ApiClientError) {
        setFeedback({ tone: 'error', message: error.message });
      } else {
        setFeedback({ tone: 'error', message: 'Could not save profile changes.' });
      }
    } finally {
      setIsSaving(false);
    }
  }

  async function handleExport() {
    if (!token) return;
    setFeedback(null);
    setIsExporting(true);
    try {
      const data = await exportAccountData(token);
      const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const anchor = document.createElement('a');
      anchor.href = url;
      anchor.download = `rezella-export-${new Date().toISOString().slice(0, 10)}.json`;
      anchor.click();
      URL.revokeObjectURL(url);
      setFeedback({ tone: 'success', message: 'Your personal data export has been downloaded.' });
    } catch (error) {
      setFeedback({
        tone: 'error',
        message: error instanceof ApiClientError ? error.message : 'Could not export account data.',
      });
    } finally {
      setIsExporting(false);
    }
  }

  async function handleDeleteAccount(event: FormEvent) {
    event.preventDefault();
    if (!token || !deletePassword) return;
    setDeleteError(null);
    setIsDeleting(true);
    try {
      await deleteAccount(token, deletePassword);
      await logout();
      navigate('/', { replace: true });
    } catch (error) {
      setDeleteError(
        error instanceof ApiClientError ? error.message : 'Could not initiate account deletion.',
      );
    } finally {
      setIsDeleting(false);
    }
  }

  async function handleLogout() {
    await logout();
    navigate('/login', { replace: true });
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p className="text-xs font-semibold tracking-wide text-[#526B58] uppercase">Account</p>
          <h1 className="mt-1 text-2xl font-semibold text-[#252824]">Your Profile &amp; Privacy</h1>
          <p className="mt-1 text-sm text-[#5D625A]">Signed in as {user?.email}</p>
        </div>
        <Link
          to="/app/subscription"
          className="inline-flex min-h-10 items-center rounded-full border border-[#D8D1C4] bg-[#FFFDF8] px-4 text-xs font-medium text-[#252824] hover:bg-[#EFE9DD]"
        >
          Plan &amp; Quota
        </Link>
      </div>

      <Card>
        <form onSubmit={handleSave} className="space-y-4">
          {feedback ? <StatusBanner tone={feedback.tone} message={feedback.message} /> : null}

          <FormField
            id="profile-display-name"
            label="Display name"
            type="text"
            required
            value={displayName}
            onChange={(e) => setDisplayName(e.target.value)}
          />

          <div className="grid gap-4 sm:grid-cols-2">
            <FormField
              id="profile-birth-date"
              label="Birth date (optional)"
              type="date"
              value={birthDate}
              onChange={(e) => setBirthDate(e.target.value)}
            />

            <FormField
              id="profile-height"
              label="Height in cm (optional)"
              type="number"
              step="0.5"
              min="50"
              max="300"
              value={heightCm}
              onChange={(e) => setHeightCm(e.target.value)}
            />
          </div>

          <FormField
            id="profile-timezone"
            label="Timezone"
            type="text"
            value={timezone}
            onChange={(e) => setTimezone(e.target.value)}
            helperText="IANA timezone, e.g. Asia/Jakarta"
          />

          <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
            <Button type="submit" isLoading={isSaving}>
              Save profile
            </Button>
            <Button type="button" variant="ghost" onClick={handleLogout}>
              Log out
            </Button>
          </div>
        </form>
      </Card>

      <Card className="space-y-4">
        <h2 className="text-base font-semibold text-[#252824]">Your Data &amp; Privacy Rights</h2>
        <p className="text-sm text-[#5D625A]">
          Download a JSON copy of your profile, confirmed assessments, goals, measurements, and
          food logs at any time.
        </p>
        <div>
          <Button type="button" variant="secondary" isLoading={isExporting} onClick={handleExport}>
            Export My Data (JSON)
          </Button>
        </div>

        <form
          onSubmit={handleDeleteAccount}
          className="space-y-3 border-t border-[#E5DFD3] pt-5"
        >
          <h3 className="text-sm font-semibold text-[#7D2424]">Delete Account</h3>
          <p className="text-xs text-[#5D625A]">
            Re-enter your password to revoke all sessions and initiate account deletion.
          </p>
          {deleteError ? <StatusBanner tone="error" message={deleteError} /> : null}
          <div className="flex flex-wrap items-end gap-3">
            <div className="w-64">
              <FormField
                id="delete-account-password"
                label="Confirm password"
                type="password"
                required
                value={deletePassword}
                onChange={(e) => setDeletePassword(e.target.value)}
              />
            </div>
            <Button type="submit" variant="ghost" isLoading={isDeleting}>
              Delete Account
            </Button>
          </div>
        </form>
      </Card>
    </div>
  );
}
