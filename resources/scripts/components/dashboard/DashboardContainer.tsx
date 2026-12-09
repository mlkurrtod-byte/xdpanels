import React, { useEffect, useState } from 'react';
import { Server } from '@/api/server/getServer';
import getServers from '@/api/getServers';
import ServerRow from '@/components/dashboard/ServerRow';
import Spinner from '@/components/elements/Spinner';
import PageContentBlock from '@/components/elements/PageContentBlock';
import useFlash from '@/plugins/useFlash';
import { useStoreState } from 'easy-peasy';
import { usePersistedState } from '@/plugins/usePersistedState';
import Switch from '@/components/elements/Switch';
import tw from 'twin.macro';
import useSWR from 'swr';
import { PaginatedResult } from '@/api/http';
import Pagination from '@/components/elements/Pagination';
import { Link, useLocation } from 'react-router-dom';
import { Button } from '@/components/elements/button/index';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faServer } from '@fortawesome/free-solid-svg-icons';
import DashboardStats from '@/components/dashboard/DashboardStats';
import PlanAlert from '@/components/dashboard/account/PlanAlert';

export default () => {
    const { search } = useLocation();
    const defaultPage = Number(new URLSearchParams(search).get('page') || '1');

    const [page, setPage] = useState(!isNaN(defaultPage) && defaultPage > 0 ? defaultPage : 1);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const uuid = useStoreState((state) => state.user.data!.uuid);
    const username = useStoreState((state) => state.user.data!.username);
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [showOnlyAdmin, setShowOnlyAdmin] = usePersistedState(`${uuid}:show_all_servers`, false);

    const { data: servers, error } = useSWR<PaginatedResult<Server>>(
        ['/api/client/servers', showOnlyAdmin && rootAdmin, page],
        () => getServers({ page, type: showOnlyAdmin && rootAdmin ? 'admin' : undefined })
    );

    useEffect(() => {
        setPage(1);
    }, [showOnlyAdmin]);

    useEffect(() => {
        if (!servers) return;
        if (servers.pagination.currentPage > 1 && !servers.items.length) {
            setPage(1);
        }
    }, [servers?.pagination.currentPage]);

    useEffect(() => {
        // Don't use react-router to handle changing this part of the URL, otherwise it
        // triggers a needless re-render. We just want to track this in the URL incase the
        // user refreshes the page.
        window.history.replaceState(null, document.title, `/dashboard${page <= 1 ? '' : `?page=${page}`}`);
    }, [page]);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'dashboard', error });
        if (!error) clearFlashes('dashboard');
    }, [error]);

    return (
        <PageContentBlock title={'Dashboard'} showFlashKey={'dashboard'}>
            <div css={tw`mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4`}>
                <div>
                    <p css={tw`text-xs uppercase tracking-widest text-primary-300 mb-1`}>Dashboard</p>
                    <h1 css={tw`text-2xl sm:text-3xl font-semibold text-white`}>Halo, {username} 👋</h1>
                    <p css={tw`text-sm text-neutral-400 mt-1`}>Kelola semua server kamu dari sini.</p>
                </div>
                <div css={tw`flex gap-2`}>
                    <a href={'/plans'} css={tw`no-underline`}>
                        <Button.Text css={tw`whitespace-nowrap`}>Lihat Paket</Button.Text>
                    </a>
                    <Link to={'/account'} css={tw`no-underline`}>
                        <Button.Text css={tw`whitespace-nowrap`}>Akun Saya</Button.Text>
                    </Link>
                </div>
            </div>
            <PlanAlert />
            <DashboardStats servers={servers} showingOthers={!!(showOnlyAdmin && rootAdmin)} />
            <div css={tw`flex items-center justify-between mb-3 mt-8`}>
                <h2 css={tw`text-lg font-semibold text-white`}>
                    {showOnlyAdmin && rootAdmin ? 'Server pengguna lain' : 'Server kamu'}
                </h2>
            </div>
            {rootAdmin && (
                <div css={tw`mb-3 flex justify-end items-center`}>
                    <p css={tw`uppercase text-xs text-neutral-400 mr-2`}>
                        {showOnlyAdmin ? 'Menampilkan server pengguna lain' : 'Menampilkan server kamu'}
                    </p>
                    <Switch
                        name={'show_all_servers'}
                        defaultChecked={showOnlyAdmin}
                        onChange={() => setShowOnlyAdmin((s) => !s)}
                    />
                </div>
            )}
            {!servers ? (
                <Spinner centered size={'large'} />
            ) : (
                <Pagination data={servers} onPageSelect={setPage}>
                    {({ items }) =>
                        items.length > 0 ? (
                            items.map((server, index) => (
                                <ServerRow key={server.uuid} server={server} css={index > 0 ? tw`mt-2` : undefined} />
                            ))
                        ) : showOnlyAdmin && rootAdmin ? (
                            <p css={tw`text-center text-sm text-neutral-400`}>There are no other servers to display.</p>
                        ) : (
                            <div className={'xd-glass'} css={tw`rounded-xl p-8 text-center`}>
                                <div
                                    css={tw`mx-auto mb-4 w-14 h-14 rounded-2xl flex items-center justify-center text-primary-300 text-2xl`}
                                    style={{ background: 'rgba(139, 92, 246, 0.14)' }}
                                >
                                    <FontAwesomeIcon icon={faServer} />
                                </div>
                                <h3 css={tw`text-lg font-semibold text-white`}>Belum ada server</h3>
                                <p css={tw`text-sm text-neutral-400 mt-1 mb-5`}>
                                    Pilih paket yang pas untuk bot atau aplikasi kamu.
                                </p>
                                <a href={'/plans'} css={tw`no-underline`}>
                                    <Button>Lihat Paket</Button>
                                </a>
                            </div>
                        )
                    }
                </Pagination>
            )}
        </PageContentBlock>
    );
};
