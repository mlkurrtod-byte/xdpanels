import * as React from 'react';
import { useState } from 'react';
import { Link, NavLink } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCogs, faLayerGroup, faSignOutAlt, faTags } from '@fortawesome/free-solid-svg-icons';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import SearchContainer from '@/components/dashboard/search/SearchContainer';
import tw from 'twin.macro';
import styled from 'styled-components/macro';
import http from '@/api/http';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import Avatar from '@/components/Avatar';

const RightNavigation = styled.div`
    & > a,
    & > button,
    & > .navigation-link {
        ${tw`flex items-center justify-center h-10 w-10 mx-0.5 rounded-lg no-underline text-neutral-300 cursor-pointer transition-all duration-150`};

        &:hover {
            ${tw`text-white`};
            background: rgba(255, 255, 255, 0.06);
        }

        &.active {
            ${tw`text-white`};
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.6), rgba(139, 92, 246, 0.3));
            box-shadow: 0 0 0 1px rgba(167, 139, 250, 0.35), 0 6px 18px rgba(124, 58, 237, 0.3);
        }
    }
`;

export default () => {
    const brand = useStoreState((state: ApplicationStore) => state.settings.data!.brand);
    const name = useStoreState((state: ApplicationStore) => state.settings.data!.name);
    const rootAdmin = useStoreState((state: ApplicationStore) => state.user.data!.rootAdmin);
    const [isLoggingOut, setIsLoggingOut] = useState(false);

    const onTriggerLogout = () => {
        setIsLoggingOut(true);
        http.post('/auth/logout').finally(() => {
            // @ts-expect-error this is valid
            window.location = '/';
        });
    };

    return (
        <div
            className={'w-full overflow-x-auto border-b sticky top-0 z-40'}
            style={{
                background: 'rgba(11, 10, 17, 0.8)',
                borderColor: 'var(--xd-border)',
                backdropFilter: 'blur(12px)',
            }}
        >
            <SpinnerOverlay visible={isLoggingOut} />
            <div className={'mx-auto w-full flex items-center h-16 max-w-[1200px] px-2'}>
                <div id={'logo'} className={'flex-1'}>
                    <Link to={'/dashboard'} className={'inline-flex items-center gap-3 px-2 no-underline group'}>
                        {brand?.logoMark && (
                            <img
                                src={brand.logoMark}
                                alt={''}
                                className={'h-9 w-auto rounded-lg'}
                                style={{ boxShadow: '0 0 18px rgba(139, 92, 246, 0.35)' }}
                            />
                        )}
                        <span className={'hidden sm:flex flex-col leading-tight'}>
                            <span
                                className={
                                    'text-lg font-semibold text-neutral-100 group-hover:text-white transition-colors'
                                }
                            >
                                {brand?.name || name}
                            </span>
                            {brand?.tagline && (
                                <span className={'text-2xs uppercase tracking-wider text-primary-300 hidden sm:block'}>
                                    {brand.tagline}
                                </span>
                            )}
                        </span>
                    </Link>
                </div>
                <RightNavigation className={'flex h-full items-center justify-center'}>
                    <SearchContainer />
                    <Tooltip placement={'bottom'} content={'Dashboard'}>
                        <NavLink to={'/dashboard'} exact>
                            <FontAwesomeIcon icon={faLayerGroup} />
                        </NavLink>
                    </Tooltip>
                    <Tooltip placement={'bottom'} content={'Paket & Harga'}>
                        <a href={'/plans'}>
                            <FontAwesomeIcon icon={faTags} />
                        </a>
                    </Tooltip>
                    {rootAdmin && (
                        <Tooltip placement={'bottom'} content={'Admin'}>
                            <a href={'/admin'} rel={'noreferrer'}>
                                <FontAwesomeIcon icon={faCogs} />
                            </a>
                        </Tooltip>
                    )}
                    <Tooltip placement={'bottom'} content={'Account Settings'}>
                        <NavLink to={'/account'}>
                            <span className={'flex items-center w-5 h-5'}>
                                <Avatar.User />
                            </span>
                        </NavLink>
                    </Tooltip>
                    <Tooltip placement={'bottom'} content={'Sign Out'}>
                        <button onClick={onTriggerLogout}>
                            <FontAwesomeIcon icon={faSignOutAlt} />
                        </button>
                    </Tooltip>
                </RightNavigation>
            </div>
        </div>
    );
};
