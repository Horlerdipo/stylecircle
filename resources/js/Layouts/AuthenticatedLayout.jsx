import Dropdown from '@/Components/Dropdown';
import Avatar from '@/Components/ui/Avatar';
import Logo from '@/Components/ui/Logo';
import { cn } from '@/lib/cn';
import { Link, usePage } from '@inertiajs/react';

function NavItem({ href, active, children }) {
    return (
        <Link
            href={href}
            className={cn(
                'rounded-pill px-3 py-2 text-sm font-medium transition',
                active ? 'bg-lav-1 text-violet-deep' : 'text-muted hover:text-ink',
            )}
        >
            {children}
        </Link>
    );
}

function TabItem({ href, active, label, icon, accent = false }) {
    return (
        <Link
            href={href}
            className={cn(
                'flex flex-col items-center gap-1 py-2 text-[10px] font-semibold uppercase tracking-wide',
                active ? 'text-violet' : 'text-muted-2',
            )}
        >
            <span
                className={cn(
                    'grid h-9 w-9 place-items-center rounded-full',
                    accent
                        ? 'bg-violet text-white shadow-float'
                        : active
                          ? 'bg-lav-1 text-violet'
                          : 'bg-transparent',
                )}
            >
                {icon}
            </span>
            {label}
        </Link>
    );
}

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const current = route().current();

    return (
        <div className="min-h-screen bg-cream pb-24 sm:pb-0">
            <header className="sticky top-0 z-30 border-b border-line/70 bg-cream/90 backdrop-blur">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
                    <Logo href={route('dashboard')} />

                    <nav className="hidden items-center gap-1 sm:flex">
                        <NavItem href={route('dashboard')} active={current === 'dashboard'}>
                            Circles
                        </NavItem>
                        <NavItem
                            href={route('groups.create')}
                            active={current === 'groups.create'}
                        >
                            New circle
                        </NavItem>
                    </nav>

                    <Dropdown>
                        <Dropdown.Trigger>
                            <button
                                type="button"
                                className="flex items-center gap-2 rounded-pill border border-line bg-paper py-1 pl-1 pr-3 text-sm font-medium text-ink"
                            >
                                <Avatar name={user.name} size="sm" />
                                <span className="hidden max-w-[10rem] truncate sm:inline">
                                    {user.name}
                                </span>
                                <svg
                                    className="h-4 w-4 text-muted"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path
                                        fillRule="evenodd"
                                        d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 011.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z"
                                        clipRule="evenodd"
                                    />
                                </svg>
                            </button>
                        </Dropdown.Trigger>

                        <Dropdown.Content>
                            <Dropdown.Link href={route('profile.edit')}>Profile</Dropdown.Link>
                            <Dropdown.Link href={route('logout')} method="post" as="button">
                                Log out
                            </Dropdown.Link>
                        </Dropdown.Content>
                    </Dropdown>
                </div>
            </header>

            {header && (
                <div className="mx-auto max-w-6xl px-4 pt-6 sm:px-6">{header}</div>
            )}

            <main className="mx-auto max-w-6xl px-4 py-6 sm:px-6">{children}</main>

            <nav className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-paper/95 pb-[env(safe-area-inset-bottom)] backdrop-blur sm:hidden">
                <div className="mx-auto grid max-w-md grid-cols-3">
                    <TabItem
                        href={route('dashboard')}
                        active={current === 'dashboard'}
                        label="Circles"
                        icon={
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                <circle cx="8" cy="9" r="3" />
                                <circle cx="16" cy="9" r="3" />
                                <path d="M3 19c.7-3 2.4-4.5 5-4.5S12.3 16 13 19M11 19c.7-3 2.4-4.5 5-4.5s4.3 1.5 5 4.5" />
                            </svg>
                        }
                    />
                    <TabItem
                        href={route('groups.create')}
                        active={current === 'groups.create'}
                        label="New"
                        accent
                        icon={
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                <path d="M12 5v14M5 12h14" />
                            </svg>
                        }
                    />
                    <TabItem
                        href={route('profile.edit')}
                        active={current === 'profile.edit'}
                        label="You"
                        icon={
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.2" />
                                <path d="M5 20c.8-3.6 3.2-5.4 7-5.4s6.2 1.8 7 5.4" />
                            </svg>
                        }
                    />
                </div>
            </nav>
        </div>
    );
}
