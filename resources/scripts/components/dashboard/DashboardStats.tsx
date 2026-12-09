import React from 'react';
import tw from 'twin.macro';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { faHdd, faMemory, faPauseCircle, faServer } from '@fortawesome/free-solid-svg-icons';
import { Server } from '@/api/server/getServer';
import { PaginatedResult } from '@/api/http';
import { bytesToString, mbToBytes } from '@/lib/formatters';

// XD Panel: ringkasan dashboard customer. Semua angka dihitung dari data server asli (Client API).

interface Props {
    servers?: PaginatedResult<Server>;
    showingOthers: boolean;
}

const StatCard = ({
    icon,
    label,
    value,
    hint,
}: {
    icon: IconDefinition;
    label: string;
    value: string;
    hint?: string;
}) => (
    <div className={'xd-glass'} css={tw`rounded-xl p-4 flex items-center gap-4`}>
        <div
            css={tw`w-11 h-11 rounded-xl flex items-center justify-center text-primary-300 flex-shrink-0`}
            style={{ background: 'rgba(139, 92, 246, 0.14)' }}
        >
            <FontAwesomeIcon icon={icon} />
        </div>
        <div css={tw`min-w-0`}>
            <p css={tw`text-2xs uppercase tracking-wider text-neutral-400`}>{label}</p>
            <p css={tw`text-xl font-semibold text-white truncate`}>{value}</p>
            {hint && <p css={tw`text-xs text-neutral-500 truncate`}>{hint}</p>}
        </div>
    </div>
);

export default ({ servers, showingOthers }: Props) => {
    const items = servers?.items || [];
    const partial = !!servers && servers.pagination.totalPages > 1;
    const suspended = items.filter((s) => s.status === 'suspended').length;
    const installing = items.filter((s) => s.status === 'installing').length;
    const memory = items.reduce((sum, s) => sum + (s.limits.memory || 0), 0);
    const disk = items.reduce((sum, s) => sum + (s.limits.disk || 0), 0);
    const scope = partial ? 'di halaman ini' : showingOthers ? 'server lain' : 'semua server';

    return (
        <div css={tw`grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3`}>
            <StatCard
                icon={faServer}
                label={'Total server'}
                value={servers ? String(servers.pagination.total) : '—'}
                hint={installing ? `${installing} sedang install` : undefined}
            />
            <StatCard
                icon={faPauseCircle}
                label={'Suspended'}
                value={servers ? String(suspended) : '—'}
                hint={servers ? scope : undefined}
            />
            <StatCard
                icon={faMemory}
                label={'RAM dialokasikan'}
                value={servers ? (memory ? bytesToString(mbToBytes(memory)) : '0') : '—'}
                hint={servers ? scope : undefined}
            />
            <StatCard
                icon={faHdd}
                label={'Disk dialokasikan'}
                value={servers ? (disk ? bytesToString(mbToBytes(disk)) : '0') : '—'}
                hint={servers ? scope : undefined}
            />
        </div>
    );
};
