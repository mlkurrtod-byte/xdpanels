import TransferListener from '@/components/server/TransferListener';
import React, { useEffect, useMemo, useState } from 'react';
import { matchPath, Route, Switch, useRouteMatch } from 'react-router-dom';
import TransitionRouter from '@/TransitionRouter';
import WebsocketHandler from '@/components/server/WebsocketHandler';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import { NotFound, ServerError } from '@/components/elements/ScreenBlock';
import { httpErrorToHuman } from '@/api/http';
import { useStoreState } from 'easy-peasy';
import InstallListener from '@/components/server/InstallListener';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import { faUserShield } from '@fortawesome/free-solid-svg-icons';
import { useLocation } from 'react-router';
import ConflictStateRenderer from '@/components/server/ConflictStateRenderer';
import PermissionRoute from '@/components/elements/PermissionRoute';
import routes from '@/routers/routes';
import AppShell, { ShellNavItem } from '@/components/layout/AppShell';
import ServerStatusBadge from '@/components/server/ServerStatusBadge';
import tw from 'twin.macro';

/**
 * Logika izin yang sama dengan <Can matchAny> (lihat plugins/usePermissions.ts), dipakai untuk
 * menyaring menu server di sidebar tanpa memanggil hook di dalam loop.
 */
const canAny = (userPermissions: string[], action: string | string[] | null): boolean => {
    if (!action) return true;
    if (userPermissions[0] === '*') return true;

    return (Array.isArray(action) ? action : [action]).some(
        (permission) =>
            (permission.endsWith('.*') && userPermissions.some((p) => p.startsWith(permission.split('.')[0]))) ||
            userPermissions.indexOf(permission) >= 0
    );
};

const ServerHeader = ({ section }: { section?: string }) => {
    const name = ServerContext.useStoreState((state) => state.server.data?.name);

    return (
        <div css={tw`flex items-center gap-3 min-w-0`}>
            <div css={tw`min-w-0`}>
                <p css={tw`text-sm font-semibold text-neutral-50 truncate`}>{name || 'Memuat server…'}</p>
                {section && <p css={tw`text-xs text-neutral-500 truncate`}>{section}</p>}
            </div>
            {name && <ServerStatusBadge css={tw`hidden sm:inline-flex`} />}
        </div>
    );
};

export default () => {
    const match = useRouteMatch<{ id: string }>();
    const location = useLocation();

    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [error, setError] = useState('');

    const id = ServerContext.useStoreState((state) => state.server.data?.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const inConflictState = ServerContext.useStoreState((state) => state.server.inConflictState);
    const serverId = ServerContext.useStoreState((state) => state.server.data?.internalId);
    const permissions = ServerContext.useStoreState((state) => state.server.permissions);
    const getServer = ServerContext.useStoreActions((actions) => actions.server.getServer);
    const clearServerState = ServerContext.useStoreActions((actions) => actions.clearServerState);

    const to = (value: string, url = false) => {
        if (value === '/') {
            return url ? match.url : match.path;
        }
        return `${(url ? match.url : match.path).replace(/\/*$/, '')}/${value.replace(/^\/+/, '')}`;
    };

    useEffect(
        () => () => {
            clearServerState();
        },
        []
    );

    useEffect(() => {
        setError('');

        getServer(match.params.id).catch((error) => {
            console.error(error);
            setError(httpErrorToHuman(error));
        });

        return () => {
            clearServerState();
        };
    }, [match.params.id]);

    // Menu server = rute bernama yang diizinkan untuk user ini (sama seperti sub-navigasi asli).
    const items = useMemo<ShellNavItem[]>(() => {
        if (!uuid) return [];

        const list: ShellNavItem[] = routes.server
            .filter((route) => !!route.name && canAny(permissions, route.permission))
            .map((route) => ({
                key: route.path,
                label: route.name!,
                icon: route.icon,
                to: to(route.path, true),
                exact: route.exact,
            }));

        if (rootAdmin && serverId) {
            list.push({
                key: 'admin',
                label: 'Kelola di Admin',
                icon: faUserShield,
                href: `/admin/servers/view/${serverId}`,
                newTab: true,
            });
        }

        return list;
    }, [uuid, permissions, rootAdmin, serverId, match.url]);

    const currentSection = routes.server.find(
        (route) => !!route.name && matchPath(location.pathname, { path: to(route.path, true), exact: route.exact })
    )?.name;

    return (
        <AppShell
            header={<ServerHeader section={currentSection} />}
            section={items.length ? { title: 'Server', items } : undefined}
        >
            {!uuid || !id ? (
                error ? (
                    <ServerError message={error} />
                ) : (
                    <Spinner size={'large'} centered />
                )
            ) : (
                <>
                    <InstallListener />
                    <TransferListener />
                    <WebsocketHandler />
                    {inConflictState && (!rootAdmin || (rootAdmin && !location.pathname.endsWith(`/server/${id}`))) ? (
                        <ConflictStateRenderer />
                    ) : (
                        <ErrorBoundary>
                            <TransitionRouter>
                                <Switch location={location}>
                                    {routes.server.map(({ path, permission, component: Component }) => (
                                        <PermissionRoute key={path} permission={permission} path={to(path)} exact>
                                            <Spinner.Suspense>
                                                <Component />
                                            </Spinner.Suspense>
                                        </PermissionRoute>
                                    ))}
                                    <Route path={'*'} component={NotFound} />
                                </Switch>
                            </TransitionRouter>
                        </ErrorBoundary>
                    )}
                </>
            )}
        </AppShell>
    );
};
