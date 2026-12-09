import React from 'react';
import { matchPath, Route, Switch } from 'react-router-dom';
import DashboardContainer from '@/components/dashboard/DashboardContainer';
import { NotFound } from '@/components/elements/ScreenBlock';
import TransitionRouter from '@/TransitionRouter';
import { useLocation } from 'react-router';
import Spinner from '@/components/elements/Spinner';
import routes from '@/routers/routes';
import AppShell, { ShellTitle } from '@/components/layout/AppShell';
import ShopContainer from '@/components/dashboard/shop/ShopContainer';

const accountPath = (path: string) => `/account/${path}`.replace('//', '/');

export default () => {
    const location = useLocation();

    const current = routes.account.find((route) =>
        matchPath(location.pathname, { path: accountPath(route.path), exact: route.exact })
    );

    const header = location.pathname.startsWith('/account') ? (
        <ShellTitle title={current?.name || 'Account'} caption={'Account'} />
    ) : (
        <ShellTitle title={'Dashboard'} caption={'Servers you have access to'} />
    );

    return (
        <AppShell
            header={header}
            section={{
                title: 'Account',
                items: routes.account
                    .filter((route) => !!route.name)
                    .map(({ path, name, exact = false, icon }) => ({
                        key: path,
                        label: name!,
                        icon,
                        to: accountPath(path),
                        exact,
                    })),
            }}
        >
            <TransitionRouter>
                <React.Suspense fallback={<Spinner centered />}>
                    <Switch location={location}>
                        <Route path={'/dashboard'} exact>
                            <DashboardContainer />
                        </Route>
                        <Route path={'/shop'} exact>
                            <ShopContainer />
                        </Route>
                        {routes.account.map(({ path, component: Component }) => (
                            <Route key={path} path={accountPath(path)} exact>
                                <Component />
                            </Route>
                        ))}
                        <Route path={'*'}>
                            <NotFound />
                        </Route>
                    </Switch>
                </React.Suspense>
            </TransitionRouter>
        </AppShell>
    );
};
