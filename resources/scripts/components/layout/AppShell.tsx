import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import styled from 'styled-components/macro';
import { Link, NavLink, useLocation } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import {
    faBars,
    faExternalLinkAlt,
    faSignOutAlt,
    faTags,
    faThLarge,
    faTimes,
    faUserShield,
} from '@fortawesome/free-solid-svg-icons';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import http from '@/api/http';
import SearchContainer from '@/components/dashboard/search/SearchContainer';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import Avatar from '@/components/Avatar';

// XDPANEL: satu-satunya navigasi panel user. Sidebar kiri (menu global + menu konteks
// server/akun) dan bar atas tipis (judul halaman, search, avatar, logout).
// Di bawah breakpoint lg sidebar menjadi laci yang dibuka tombol ☰.

export interface ShellNavItem {
    key: string;
    label: string;
    icon?: IconDefinition;
    /** Link SPA (react-router). */
    to?: string;
    exact?: boolean;
    /** Link biasa ke halaman non-SPA (mis. /admin, /plans). */
    href?: string;
    newTab?: boolean;
}

export interface ShellSection {
    title: string;
    /** Info kecil di bawah judul section (mis. nama server). */
    caption?: React.ReactNode;
    items: ShellNavItem[];
}

interface Props {
    section?: ShellSection;
    /** Konten kiri bar atas (judul / breadcrumb). */
    header?: React.ReactNode;
    children: React.ReactNode;
}

const SIDEBAR_WIDTH = '16rem';

const NavRow = styled.div`
    & > a {
        ${tw`relative flex items-center gap-3 rounded-lg px-3 text-sm font-medium no-underline text-neutral-300 transition-colors duration-150`};
        height: 2.5rem;

        &:hover {
            ${tw`text-neutral-50`};
            background: var(--xd-card, #151520);
        }

        &:focus-visible {
            box-shadow: 0 0 0 2px rgba(139, 92, 246, 0.6);
        }

        &.active {
            ${tw`text-white`};
            background: rgba(139, 92, 246, 0.14);

            &::before {
                content: '';
                ${tw`absolute rounded-full`};
                left: -0.75rem;
                top: 0.5rem;
                bottom: 0.5rem;
                width: 3px;
                background: var(--xd-accent-500, #8b5cf6);
            }

            & svg {
                color: var(--xd-accent-400, #a78bfa);
            }
        }

        & svg {
            ${tw`flex-shrink-0 text-neutral-400 transition-colors duration-150`};
            width: 1.125rem;
            height: 1.125rem;
        }

        &:hover svg {
            ${tw`text-neutral-100`};
        }
    }
`;

const TopAction = styled.div`
    & > a,
    & > button,
    & .navigation-link {
        ${tw`flex items-center justify-center h-9 px-2 rounded-lg no-underline text-neutral-400 cursor-pointer transition-colors duration-150`};
        min-width: 2.25rem;

        &:hover {
            ${tw`text-neutral-50`};
            background: var(--xd-card, #151520);
        }

        &:focus-visible {
            box-shadow: 0 0 0 2px rgba(139, 92, 246, 0.6);
        }
    }
`;

const Item = ({ item }: { item: ShellNavItem }) => {
    const content = (
        <>
            {item.icon && <FontAwesomeIcon icon={item.icon} fixedWidth />}
            <span css={tw`truncate`}>{item.label}</span>
            {item.newTab && <FontAwesomeIcon icon={faExternalLinkAlt} css={tw`ml-auto text-2xs`} />}
        </>
    );

    return (
        <NavRow>
            {item.to ? (
                <NavLink to={item.to} exact={item.exact}>
                    {content}
                </NavLink>
            ) : (
                <a
                    href={item.href}
                    target={item.newTab ? '_blank' : undefined}
                    rel={item.newTab ? 'noreferrer' : undefined}
                >
                    {content}
                </a>
            )}
        </NavRow>
    );
};

const SectionTitle = ({ children }: { children: React.ReactNode }) => (
    <p css={tw`px-3 mb-2 text-2xs font-semibold uppercase tracking-wider text-neutral-500`}>{children}</p>
);

const Sidebar = ({ section, onNavigate }: { section?: ShellSection; onNavigate?: () => void }) => {
    const brand = useStoreState((state: ApplicationStore) => state.settings.data!.brand);
    const name = useStoreState((state: ApplicationStore) => state.settings.data!.name);
    const rootAdmin = useStoreState((state: ApplicationStore) => state.user.data!.rootAdmin);

    const global: ShellNavItem[] = [
        { key: 'dashboard', label: 'Dashboard', icon: faThLarge, to: '/dashboard', exact: true },
        { key: 'plans', label: 'Plans & Pricing', icon: faTags, href: '/plans' },
        ...(rootAdmin ? [{ key: 'admin', label: 'Admin Panel', icon: faUserShield, href: '/admin' }] : []),
    ];

    return (
        <nav
            aria-label={'Main navigation'}
            css={tw`flex flex-col h-full overflow-y-auto`}
            style={{ background: 'var(--xd-panel, #101019)' }}
            onClick={(e) => {
                if ((e.target as HTMLElement).closest('a')) onNavigate?.();
            }}
        >
            <Link
                to={'/dashboard'}
                css={tw`flex items-center gap-3 px-5 h-16 flex-shrink-0 no-underline border-b`}
                style={{ borderColor: 'var(--xd-border, #292938)' }}
            >
                {brand?.logoMark && <img src={brand.logoMark} alt={''} css={tw`h-8 w-auto rounded-lg`} />}
                <span css={tw`flex flex-col leading-tight min-w-0`}>
                    <span css={tw`text-base font-semibold text-neutral-50 truncate`}>{brand?.name || name}</span>
                    {brand?.tagline && (
                        <span css={tw`text-2xs uppercase tracking-wider text-neutral-500 truncate`}>
                            {brand.tagline}
                        </span>
                    )}
                </span>
            </Link>
            <div css={tw`flex-1 px-3 py-5 flex flex-col gap-6`}>
                <div css={tw`flex flex-col gap-0.5`}>
                    {global.map((item) => (
                        <Item key={item.key} item={item} />
                    ))}
                </div>
                {section && (
                    <div css={tw`flex flex-col gap-0.5`}>
                        <SectionTitle>{section.title}</SectionTitle>
                        {section.caption && <div css={tw`px-3 mb-2`}>{section.caption}</div>}
                        {section.items.map((item) => (
                            <Item key={item.key} item={item} />
                        ))}
                    </div>
                )}
            </div>
        </nav>
    );
};

export default ({ section, header, children }: Props) => {
    const location = useLocation();
    const user = useStoreState((state: ApplicationStore) => state.user.data!);
    const [drawer, setDrawer] = useState(false);
    const [isLoggingOut, setIsLoggingOut] = useState(false);

    useEffect(() => setDrawer(false), [location.pathname]);

    useEffect(() => {
        if (!drawer) return;
        const onKey = (e: KeyboardEvent) => e.key === 'Escape' && setDrawer(false);
        document.addEventListener('keydown', onKey);
        return () => document.removeEventListener('keydown', onKey);
    }, [drawer]);

    const onTriggerLogout = () => {
        setIsLoggingOut(true);
        http.post('/auth/logout').finally(() => {
            // @ts-expect-error this is valid
            window.location = '/';
        });
    };

    return (
        <div css={tw`min-h-screen`}>
            <SpinnerOverlay visible={isLoggingOut} fixed />

            {/* Sidebar desktop */}
            <aside
                css={tw`hidden lg:block fixed inset-y-0 left-0 z-30 border-r`}
                style={{ width: SIDEBAR_WIDTH, borderColor: 'var(--xd-border, #292938)' }}
            >
                <Sidebar section={section} />
            </aside>

            {/* Laci mobile */}
            {drawer && (
                <div css={tw`lg:hidden fixed inset-0 z-50`} role={'dialog'} aria-modal={'true'}>
                    <div
                        css={tw`absolute inset-0`}
                        style={{ background: 'rgba(5, 5, 10, 0.7)' }}
                        onClick={() => setDrawer(false)}
                    />
                    <aside
                        css={tw`absolute inset-y-0 left-0 border-r shadow-2xl`}
                        style={{ width: 'min(18rem, 85vw)', borderColor: 'var(--xd-border, #292938)' }}
                    >
                        <button
                            type={'button'}
                            aria-label={'Close menu'}
                            onClick={() => setDrawer(false)}
                            css={tw`absolute top-4 right-3 z-10 w-8 h-8 rounded-lg flex items-center justify-center text-neutral-400 hover:text-white`}
                        >
                            <FontAwesomeIcon icon={faTimes} />
                        </button>
                        <Sidebar section={section} onNavigate={() => setDrawer(false)} />
                    </aside>
                </div>
            )}

            <div css={tw`lg:pl-64 flex flex-col min-h-screen`}>
                <header
                    css={tw`sticky top-0 z-20 h-16 flex items-center gap-3 px-3 sm:px-6 border-b`}
                    style={{ background: 'var(--xd-base, #09090f)', borderColor: 'var(--xd-border, #292938)' }}
                >
                    <TopAction css={tw`lg:hidden`}>
                        <button type={'button'} aria-label={'Open menu'} onClick={() => setDrawer(true)}>
                            <FontAwesomeIcon icon={faBars} />
                        </button>
                    </TopAction>
                    <div css={tw`flex-1 min-w-0`}>{header}</div>
                    <TopAction css={tw`flex items-center gap-1`}>
                        <SearchContainer />
                        <Tooltip placement={'bottom'} content={'Account'}>
                            <Link to={'/account'} css={tw`gap-2`}>
                                <Avatar.User className={'w-7 h-7'} />
                                <span
                                    css={tw`hidden md:inline text-sm font-medium text-neutral-200 truncate`}
                                    style={{ maxWidth: '10rem' }}
                                >
                                    {user.username}
                                </span>
                            </Link>
                        </Tooltip>
                        <Tooltip placement={'bottom'} content={'Sign out'}>
                            <button type={'button'} aria-label={'Sign out'} onClick={onTriggerLogout}>
                                <FontAwesomeIcon icon={faSignOutAlt} />
                            </button>
                        </Tooltip>
                    </TopAction>
                </header>
                <main css={tw`flex-1 min-w-0`}>{children}</main>
            </div>
        </div>
    );
};

/** Judul sederhana untuk bar atas. */
export const ShellTitle = ({ title, caption }: { title: React.ReactNode; caption?: React.ReactNode }) => (
    <div css={tw`min-w-0`}>
        <p css={tw`text-sm font-semibold text-neutral-50 truncate`}>{title}</p>
        {caption && <p css={tw`text-xs text-neutral-500 truncate`}>{caption}</p>}
    </div>
);
