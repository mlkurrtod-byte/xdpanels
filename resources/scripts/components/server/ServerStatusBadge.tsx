import React from 'react';
import tw from 'twin.macro';
import { ServerContext } from '@/state/server';

// XDPANEL: status server dari data asli (status websocket + status server dari API).

const tones = {
    green: { color: '#86efac', background: 'rgba(34, 197, 94, 0.12)', dot: '#22c55e' },
    amber: { color: '#fcd34d', background: 'rgba(245, 158, 11, 0.12)', dot: '#f59e0b' },
    red: { color: '#fca5a5', background: 'rgba(239, 68, 68, 0.12)', dot: '#ef4444' },
    gray: { color: '#cacad6', background: 'rgba(148, 148, 168, 0.12)', dot: '#6b6b80' },
};

export default ({ className }: { className?: string }) => {
    const status = ServerContext.useStoreState((state) => state.status.value);
    const serverStatus = ServerContext.useStoreState((state) => state.server.data?.status);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data?.isTransferring);
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);

    let label: string;
    let tone: keyof typeof tones;

    if (serverStatus === 'suspended') {
        [label, tone] = ['Suspended', 'red'];
    } else if (isInstalling) {
        [label, tone] = ['Installing', 'amber'];
    } else if (isTransferring) {
        [label, tone] = ['Transferring', 'amber'];
    } else if (status === 'running') {
        [label, tone] = ['Running', 'green'];
    } else if (status === 'starting' || status === 'stopping') {
        [label, tone] = [status === 'starting' ? 'Starting' : 'Stopping', 'amber'];
    } else if (status === 'offline') {
        [label, tone] = ['Offline', 'gray'];
    } else {
        [label, tone] = ['Unknown', 'gray'];
    }

    const t = tones[tone];

    return (
        <span
            className={className}
            css={tw`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap flex-shrink-0`}
            style={{ color: t.color, background: t.background }}
        >
            <span css={tw`w-1.5 h-1.5 rounded-full`} style={{ background: t.dot }} />
            {label}
        </span>
    );
};
