import React, { memo } from 'react';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import Spinner from '@/components/elements/Spinner';
import Features from '@feature/Features';
import Console from '@/components/server/console/Console';
import StatGraphs from '@/components/server/console/StatGraphs';
import PowerButtons from '@/components/server/console/PowerButtons';
import ServerDetailsBlock from '@/components/server/console/ServerDetailsBlock';
import { Alert } from '@/components/elements/alert';
import ServerStatusBadge from '@/components/server/ServerStatusBadge';
import RuntimeIcon from '@/components/elements/RuntimeIcon';

export type PowerAction = 'start' | 'stop' | 'restart' | 'kill';

const ServerConsoleContainer = () => {
    const name = ServerContext.useStoreState((state) => state.server.data!.name);
    const description = ServerContext.useStoreState((state) => state.server.data!.description);
    const identifier = ServerContext.useStoreState((state) => state.server.data!.id);
    const node = ServerContext.useStoreState((state) => state.server.data!.node);
    const eggName = ServerContext.useStoreState((state) => state.server.data!.eggName);
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const eggFeatures = ServerContext.useStoreState((state) => state.server.data!.eggFeatures, isEqual);
    const isNodeUnderMaintenance = ServerContext.useStoreState((state) => state.server.data!.isNodeUnderMaintenance);

    return (
        <ServerContentBlock title={'Console'}>
            {(isNodeUnderMaintenance || isInstalling || isTransferring) && (
                <Alert type={'warning'} className={'mb-4'}>
                    {isNodeUnderMaintenance
                        ? 'The node of this server is currently under maintenance and all actions are unavailable.'
                        : isInstalling
                        ? 'This server is currently running its installation process and most actions are unavailable.'
                        : 'This server is currently being transferred to another node and all actions are unavailable.'}
                </Alert>
            )}
            <div className={'xd-glass rounded-xl p-4 sm:p-5 mb-4 flex flex-col md:flex-row md:items-center gap-4'}>
                <div className={'min-w-0 flex-1 flex items-start gap-4'}>
                    <RuntimeIcon eggName={eggName} size={52} />
                    <div className={'min-w-0 flex-1'}>
                        <div className={'flex items-center gap-3 min-w-0'}>
                            <h1 className={'font-header font-semibold text-xl sm:text-2xl text-gray-50 truncate'}>
                                {name}
                            </h1>
                            <ServerStatusBadge />
                        </div>
                        <p className={'mt-1 text-xs text-gray-400 truncate'}>
                            {eggName && <span className={'text-gray-200 font-medium'}>{eggName} &middot; </span>}
                            <span className={'font-mono'}>
                                {identifier} &middot; {node}
                            </span>
                        </p>
                        {description && <p className={'mt-2 text-sm text-gray-300 line-clamp-2'}>{description}</p>}
                    </div>
                </div>
                <Can action={['control.start', 'control.stop', 'control.restart']} matchAny>
                    <PowerButtons className={'flex gap-2 md:w-auto w-full flex-shrink-0'} />
                </Can>
            </div>
            <div className={'grid grid-cols-4 gap-2 sm:gap-4 mb-4'}>
                <div className={'flex col-span-4 lg:col-span-3'}>
                    <Spinner.Suspense>
                        <Console />
                    </Spinner.Suspense>
                </div>
                <ServerDetailsBlock className={'col-span-4 lg:col-span-1 order-last lg:order-none'} />
            </div>
            <div className={'grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4'}>
                <Spinner.Suspense>
                    <StatGraphs />
                </Spinner.Suspense>
            </div>
            <Features enabled={eggFeatures} />
        </ServerContentBlock>
    );
};

export default memo(ServerConsoleContainer, isEqual);
