import { useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../../lib/useAuth';

const publicNav = [
  { to: '/how-it-works', label: 'How it works' },
  { to: '/pricing', label: 'Pricing' },
  { to: '/faq', label: 'FAQ' },
];

export function PublicLayout() {
  const [menuOpen, setMenuOpen] = useState(false);
  const { isAuthenticated } = useAuth();

  return (
    <div className="flex min-h-screen flex-col bg-[#F8F6F0] text-[#252824]">
      <header className="sticky top-0 z-30 border-b border-[#E5DFD3] bg-[#F8F6F0]/95 backdrop-blur">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6">
          <Link
            to="/"
            className="flex items-center gap-2 text-lg font-semibold tracking-tight text-[#30483A]"
          >
            <span className="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[#30483A] text-sm font-bold text-[#FFFDF8]">
              R
            </span>
            REZELLA
          </Link>

          <nav aria-label="Primary" className="hidden items-center gap-6 md:flex">
            {publicNav.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                className={({ isActive }) =>
                  `text-sm font-medium transition ${
                    isActive ? 'text-[#30483A] underline underline-offset-4' : 'text-[#5D625A] hover:text-[#252824]'
                  }`
                }
              >
                {item.label}
              </NavLink>
            ))}
          </nav>

          <div className="hidden items-center gap-3 md:flex">
            {isAuthenticated ? (
              <Link
                to="/app"
                className="inline-flex min-h-10 items-center rounded-full bg-[#30483A] px-5 text-sm font-medium text-[#FFFDF8] transition hover:bg-[#24372C]"
              >
                Open App
              </Link>
            ) : (
              <>
                <Link
                  to="/login"
                  className="inline-flex min-h-10 items-center rounded-full px-4 text-sm font-medium text-[#30483A] transition hover:bg-[#EFE9DD]"
                >
                  Log in
                </Link>
                <Link
                  to="/register"
                  className="inline-flex min-h-10 items-center rounded-full bg-[#30483A] px-5 text-sm font-medium text-[#FFFDF8] transition hover:bg-[#24372C]"
                >
                  Get started free
                </Link>
              </>
            )}
          </div>

          <button
            type="button"
            aria-expanded={menuOpen}
            aria-label="Toggle navigation menu"
            onClick={() => setMenuOpen((prev) => !prev)}
            className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-[#D8D1C4] bg-[#FFFDF8] text-sm font-medium text-[#252824] md:hidden"
          >
            {menuOpen ? 'Close' : 'Menu'}
          </button>
        </div>

        {menuOpen ? (
          <div className="border-t border-[#E5DFD3] bg-[#FFFDF8] px-4 py-4 md:hidden">
            <nav aria-label="Mobile" className="flex flex-col gap-3">
              {publicNav.map((item) => (
                <NavLink
                  key={item.to}
                  to={item.to}
                  onClick={() => setMenuOpen(false)}
                  className="rounded-xl px-3 py-2 text-sm font-medium text-[#252824] hover:bg-[#EFE9DD]"
                >
                  {item.label}
                </NavLink>
              ))}
              <div className="mt-2 flex flex-col gap-2 border-t border-[#E5DFD3] pt-3">
                {isAuthenticated ? (
                  <Link
                    to="/app"
                    onClick={() => setMenuOpen(false)}
                    className="inline-flex min-h-11 items-center justify-center rounded-full bg-[#30483A] px-5 text-sm font-medium text-[#FFFDF8]"
                  >
                    Open App
                  </Link>
                ) : (
                  <>
                    <Link
                      to="/login"
                      onClick={() => setMenuOpen(false)}
                      className="inline-flex min-h-11 items-center justify-center rounded-full border border-[#D8D1C4] px-5 text-sm font-medium text-[#252824]"
                    >
                      Log in
                    </Link>
                    <Link
                      to="/register"
                      onClick={() => setMenuOpen(false)}
                      className="inline-flex min-h-11 items-center justify-center rounded-full bg-[#30483A] px-5 text-sm font-medium text-[#FFFDF8]"
                    >
                      Get started free
                    </Link>
                  </>
                )}
              </div>
            </nav>
          </div>
        ) : null}
      </header>

      <main className="flex-1">
        <Outlet />
      </main>

      <footer className="border-t border-[#E5DFD3] bg-[#EFE9DD]/60">
        <div className="mx-auto flex max-w-6xl flex-col justify-between gap-6 px-4 py-10 sm:flex-row sm:items-center sm:px-6">
          <div>
            <p className="text-sm font-semibold text-[#30483A]">REZELLA</p>
            <p className="mt-1 text-xs text-[#5D625A]">
              Health that fits your life. General wellness guidance — not medical diagnosis or
              treatment.
            </p>
          </div>
          <div className="flex flex-wrap gap-5 text-xs font-medium text-[#5D625A]">
            <Link to="/how-it-works" className="hover:text-[#252824]">
              How it works
            </Link>
            <Link to="/pricing" className="hover:text-[#252824]">
              Pricing
            </Link>
            <Link to="/faq" className="hover:text-[#252824]">
              FAQ
            </Link>
            <Link to="/privacy" className="hover:text-[#252824]">
              Privacy
            </Link>
            <Link to="/terms" className="hover:text-[#252824]">
              Terms
            </Link>
          </div>
        </div>
      </footer>
    </div>
  );
}
