import { Navigate, NavLink, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../../lib/useAuth';

const appTabs = [
  { to: '/app', label: 'Home', end: true },
  { to: '/app/planner', label: 'Plan', end: false },
  { to: '/app/log', label: 'Log', end: false },
  { to: '/app/progress', label: 'Progress', end: false },
  { to: '/app/account', label: 'You', end: false },
];

export function AppLayout() {
  const { isAuthenticated, isLoadingUser, user } = useAuth();
  const location = useLocation();

  if (isLoadingUser) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-[#F8F6F0] px-6">
        <p className="text-sm font-medium text-[#5D625A]">Loading your workspace...</p>
      </div>
    );
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  }

  return (
    <div className="min-h-screen bg-[#F8F6F0] pb-20 text-[#252824] md:flex md:pb-0">
      <aside className="hidden w-64 shrink-0 border-r border-[#E5DFD3] bg-[#FFFDF8] p-6 md:flex md:flex-col md:justify-between">
        <div>
          <div className="flex items-center gap-2 text-base font-semibold text-[#30483A]">
            <span className="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[#30483A] text-sm font-bold text-[#FFFDF8]">
              R
            </span>
            REZELLA
          </div>
          <nav aria-label="Workspace navigation" className="mt-8 flex flex-col gap-1.5">
            {appTabs.map((tab) => (
              <NavLink
                key={tab.to}
                to={tab.to}
                end={tab.end}
                className={({ isActive }) =>
                  `rounded-2xl px-4 py-2.5 text-sm font-medium transition ${
                    isActive
                      ? 'bg-[#E6EDE5] text-[#30483A]'
                      : 'text-[#5D625A] hover:bg-[#F8F6F0] hover:text-[#252824]'
                  }`
                }
              >
                {tab.label}
              </NavLink>
            ))}
            <NavLink
              to="/app/coach"
              className={({ isActive }) =>
                `mt-2 rounded-2xl px-4 py-2.5 text-sm font-medium transition ${
                  isActive
                    ? 'bg-[#30483A] text-[#FFFDF8]'
                    : 'border border-[#D8D1C4] text-[#30483A] hover:bg-[#EFE9DD]'
                }`
              }
            >
              AI Coach
            </NavLink>
          </nav>
        </div>

        <div className="rounded-2xl bg-[#EFE9DD]/70 p-4 text-xs text-[#5D625A]">
          <p className="font-semibold text-[#252824]">
            {user?.profile?.display_name ?? user?.email}
          </p>
          <p className="mt-0.5 truncate">{user?.email}</p>
        </div>
      </aside>

      <div className="flex-1">
        <main className="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-10">
          <Outlet />
        </main>
      </div>

      <nav
        aria-label="Mobile workspace tabs"
        className="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-[#E5DFD3] bg-[#FFFDF8] px-2 py-2 md:hidden"
      >
        {appTabs.map((tab) => (
          <NavLink
            key={tab.to}
            to={tab.to}
            end={tab.end}
            className={({ isActive }) =>
              `flex min-h-11 items-center justify-center rounded-xl text-xs font-medium ${
                isActive ? 'bg-[#E6EDE5] text-[#30483A]' : 'text-[#5D625A]'
              }`
            }
          >
            {tab.label}
          </NavLink>
        ))}
      </nav>
    </div>
  );
}
