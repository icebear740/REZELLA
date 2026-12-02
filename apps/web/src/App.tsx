import { Route, Routes } from 'react-router-dom';
import { AppLayout } from './components/layout/AppLayout';
import { PublicLayout } from './components/layout/PublicLayout';
import { AccountPage } from './pages/app/AccountPage';
import { AssessmentPage } from './pages/app/AssessmentPage';
import { CoachPage } from './pages/app/CoachPage';
import { DashboardPage } from './pages/app/DashboardPage';
import { FoodLogPage } from './pages/app/FoodLogPage';
import { PlannerPage } from './pages/app/PlannerPage';
import { ProgressPage } from './pages/app/ProgressPage';
import { SubscriptionPage } from './pages/app/SubscriptionPage';
import { LoginPage } from './pages/auth/LoginPage';
import { RegisterPage } from './pages/auth/RegisterPage';
import { FaqPage } from './pages/public/FaqPage';
import { HowItWorksPage } from './pages/public/HowItWorksPage';
import { LandingPage } from './pages/public/LandingPage';
import { PricingPage } from './pages/public/PricingPage';
import { PrivacyPage } from './pages/public/PrivacyPage';
import { TermsPage } from './pages/public/TermsPage';

export function App() {
  return (
    <Routes>
      <Route element={<PublicLayout />}>
        <Route path="/" element={<LandingPage />} />
        <Route path="/how-it-works" element={<HowItWorksPage />} />
        <Route path="/pricing" element={<PricingPage />} />
        <Route path="/faq" element={<FaqPage />} />
        <Route path="/privacy" element={<PrivacyPage />} />
        <Route path="/terms" element={<TermsPage />} />
        <Route path="/login" element={<LoginPage />} />
        <Route path="/register" element={<RegisterPage />} />
      </Route>

      <Route path="/app" element={<AppLayout />}>
        <Route index element={<DashboardPage />} />
        <Route path="assessment" element={<AssessmentPage />} />
        <Route path="planner" element={<PlannerPage />} />
        <Route path="log" element={<FoodLogPage />} />
        <Route path="progress" element={<ProgressPage />} />
        <Route path="coach" element={<CoachPage />} />
        <Route path="account" element={<AccountPage />} />
        <Route path="subscription" element={<SubscriptionPage />} />
      </Route>
    </Routes>
  );
}
