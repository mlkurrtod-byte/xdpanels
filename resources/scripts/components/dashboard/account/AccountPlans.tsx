import React from 'react';
import tw from 'twin.macro';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faArchive,
    faArrowRight,
    faBoxOpen,
    faDatabase,
    faHdd,
    faMemory,
    faMicrochip,
    faNetworkWired,
    faServer,
} from '@fortawesome/free-solid-svg-icons';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { AccountPlans, OwnedServerPlan, ServerLimits, Subscription } from '@/api/account/getSubscriptions';
import { bytesToString, mbToBytes } from '@/lib/formatters';
import StatusBadge from '@/components/dashboard/account/StatusBadge';
import { formatDate } from '@/components/dashboard/account/format';
import { Button } from '@/components/elements/button/index';

// XD Panel: kartu "Paket Saya" di halaman Akun Saya.

const size = (mb: number) => (mb > 0 ? bytesToString(mbToBytes(mb), 1) : 'Unlimited');
const cpu = (percent: number) => (percent > 0 ? `${+(percent / 100).toFixed(2)} vCPU` : 'Unlimited');

const Spec = ({ icon, label, value }: { icon: IconDefinition; label: string; value: string }) => (
    <div css={tw`flex items-center gap-2 min-w-0`}>
        <FontAwesomeIcon icon={icon} css={tw`text-neutral-400 w-4 flex-shrink-0`} />
        <span css={tw`text-xs text-neutral-400`}>{label}</span>
        <span css={tw`text-xs font-medium text-neutral-100 ml-auto truncate`}>{value}</span>
    </div>
);

const Specs = ({ limits }: { limits: ServerLimits }) => (
    <div css={tw`grid grid-cols-2 gap-x-6 gap-y-2`}>
        <Spec icon={faMemory} label={'RAM'} value={size(limits.memory)} />
        <Spec icon={faMicrochip} label={'CPU'} value={cpu(limits.cpu)} />
        <Spec icon={faHdd} label={'Disk'} value={size(limits.disk)} />
        <Spec icon={faDatabase} label={'Databases'} value={String(limits.databases ?? 0)} />
        <Spec icon={faArchive} label={'Backups'} value={String(limits.backups ?? 0)} />
        <Spec icon={faNetworkWired} label={'Ports'} value={String(limits.allocations ?? 0)} />
    </div>
);

const barColor: Record<Subscription['status'], string> = {
    active: 'var(--xd-accent-500, #8b5cf6)',
    expiring: '#f59e0b',
    expired: '#ef4444',
    suspended: '#ef4444',
    reactivating: '#38bdf8',
};

const remainingText = (sub: Subscription) => {
    if (sub.daysLeft === null) return 'No expiry';
    if (sub.daysLeft < 0) return `Expired ${Math.abs(sub.daysLeft)} day${Math.abs(sub.daysLeft) === 1 ? '' : 's'} ago`;
    if (sub.daysLeft === 0) return 'Expires today';
    return `${sub.daysLeft} day${sub.daysLeft === 1 ? '' : 's'} left`;
};

const Period = ({ sub }: { sub: Subscription }) => {
    const start = sub.startsAt?.getTime() ?? 0;
    const end = sub.expiresAt?.getTime() ?? 0;
    const used = sub.expiresAt && end > start ? Math.min(1, Math.max(0, (Date.now() - start) / (end - start))) : 0;
    const danger = sub.status === 'expired' || sub.status === 'suspended';

    return (
        <div>
            <div css={tw`flex items-baseline justify-between gap-2 mb-2`}>
                <span
                    css={[
                        tw`text-sm font-medium`,
                        danger
                            ? tw`text-red-300`
                            : sub.status === 'expiring'
                            ? tw`text-yellow-300`
                            : tw`text-neutral-100`,
                    ]}
                    style={sub.status === 'reactivating' ? { color: '#bae6fd' } : undefined}
                >
                    {remainingText(sub)}
                </span>
                <span css={tw`text-xs text-neutral-400`}>
                    {sub.expiresAt ? `until ${formatDate(sub.expiresAt)}` : `since ${formatDate(sub.startsAt)}`}
                </span>
            </div>
            {sub.expiresAt && (
                <div css={tw`h-1.5 rounded-full overflow-hidden`} style={{ background: 'rgba(255,255,255,0.07)' }}>
                    <div
                        css={tw`h-full rounded-full`}
                        style={{ width: `${Math.max(4, used * 100)}%`, background: barColor[sub.status] }}
                    />
                </div>
            )}
        </div>
    );
};

const red = { text: '#fecaca', background: 'rgba(239, 68, 68, 0.1)', border: 'rgba(239, 68, 68, 0.35)' };
const tone: Record<Subscription['status'], { text: string; background: string; border: string } | null> = {
    active: null,
    expiring: { text: '#fde68a', background: 'rgba(245, 158, 11, 0.1)', border: 'rgba(245, 158, 11, 0.35)' },
    reactivating: { text: '#bae6fd', background: 'rgba(56, 189, 248, 0.1)', border: 'rgba(56, 189, 248, 0.35)' },
    expired: red,
    suspended: red,
};

const notice = (sub: Subscription) => {
    switch (sub.status) {
        case 'reactivating':
            return 'Your plan has been renewed. The server is being reactivated automatically — this usually takes a few minutes.';
        case 'suspended':
            return 'This server was suspended because the plan expired. Contact an administrator to renew — the server is reactivated automatically once renewed.';
        case 'expired':
            return 'This plan has expired. The server will be suspended automatically — contact an administrator to renew.';
        case 'expiring':
            return 'This plan expires soon. Contact an administrator to renew before the expiry date to avoid suspension.';
        default:
            return null;
    }
};

const PlanCard = ({ item }: { item: OwnedServerPlan }) => {
    const sub = item.subscription!;
    const message = notice(sub);
    const colors = tone[sub.status];

    return (
        <div
            className={'xd-glass'}
            css={tw`rounded-xl p-5 flex flex-col gap-5`}
            style={colors ? { borderColor: colors.border } : undefined}
        >
            <div css={tw`flex items-start justify-between gap-3`}>
                <div css={tw`min-w-0`}>
                    <p css={tw`text-2xs uppercase tracking-wider text-neutral-400`}>Plan</p>
                    <h3 css={tw`text-lg font-semibold text-white truncate`}>{sub.planName}</h3>
                    <p css={tw`text-sm text-neutral-300`}>
                        <span css={tw`font-semibold text-primary-200`}>{sub.priceLabel}</span>
                        <span css={tw`text-neutral-400`}>{sub.periodLabel}</span>
                    </p>
                </div>
                <StatusBadge status={sub.status}>{sub.statusLabel}</StatusBadge>
            </div>

            <Period sub={sub} />

            {message && colors && (
                <p
                    css={tw`text-xs rounded-lg px-3 py-2 leading-relaxed`}
                    style={{ color: colors.text, background: colors.background }}
                >
                    {message}
                </p>
            )}

            <Specs limits={item.server.limits} />

            <Link
                to={`/server/${item.server.identifier}`}
                css={tw`flex items-center gap-3 rounded-lg px-3 py-2.5 no-underline transition-colors duration-150`}
                style={{ background: 'rgba(255,255,255,0.04)' }}
                className={'group hover:bg-neutral-700'}
            >
                <FontAwesomeIcon icon={faServer} css={tw`text-primary-300`} />
                <span css={tw`text-sm text-neutral-100 truncate`}>{item.server.name}</span>
                {item.server.status === 'suspended' && (
                    <span css={tw`text-2xs uppercase tracking-wider text-red-300`}>suspended</span>
                )}
                <FontAwesomeIcon
                    icon={faArrowRight}
                    css={tw`ml-auto text-neutral-400 group-hover:text-white transition-colors duration-150`}
                />
            </Link>
        </div>
    );
};

const NoPlanRow = ({ item }: { item: OwnedServerPlan }) => (
    <Link
        to={`/server/${item.server.identifier}`}
        className={'xd-glass group'}
        css={tw`flex items-center gap-3 rounded-xl px-4 py-3 no-underline`}
    >
        <FontAwesomeIcon icon={faServer} css={tw`text-neutral-400`} />
        <span css={tw`text-sm text-neutral-100 truncate`}>{item.server.name}</span>
        <span css={tw`text-xs text-neutral-400 hidden sm:inline`}>
            {size(item.server.limits.memory)} · {cpu(item.server.limits.cpu)} · {size(item.server.limits.disk)}
        </span>
        <StatusBadge status={null} css={tw`ml-auto`}>
            No plan
        </StatusBadge>
    </Link>
);

export default ({ data, error }: { data?: AccountPlans; error?: string }) => {
    if (error) {
        return (
            <div className={'xd-glass'} css={tw`rounded-xl p-5 text-sm text-red-200`}>
                Failed to load plans: {error}
            </div>
        );
    }

    if (!data) {
        return (
            <div css={tw`grid gap-4 lg:grid-cols-2`}>
                {[0, 1].map((i) => (
                    <div key={i} className={'xd-glass'} css={tw`rounded-xl h-64 animate-pulse`} />
                ))}
            </div>
        );
    }

    const withPlan = data.items.filter((i) => i.subscription);
    const withoutPlan = data.items.filter((i) => !i.subscription);

    if (data.items.length === 0) {
        return (
            <div className={'xd-glass'} css={tw`rounded-xl p-8 text-center`}>
                <div
                    css={tw`w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center text-primary-300 text-xl`}
                    style={{ background: 'rgba(139, 92, 246, 0.14)' }}
                >
                    <FontAwesomeIcon icon={faBoxOpen} />
                </div>
                <h3 css={tw`text-lg font-semibold text-white`}>No plans yet</h3>
                <p css={tw`text-sm text-neutral-400 mt-1 mb-5 max-w-md mx-auto`}>
                    Once you choose a plan, your servers will appear here along with their expiry dates.
                </p>
                <a href={data.plansUrl} css={tw`no-underline`}>
                    <Button>
                        View plans <FontAwesomeIcon icon={faArrowRight} css={tw`ml-2`} />
                    </Button>
                </a>
            </div>
        );
    }

    return (
        <div css={tw`flex flex-col gap-4`}>
            {withPlan.length > 0 && (
                <div css={tw`grid gap-4 lg:grid-cols-2`}>
                    {withPlan.map((item) => (
                        <PlanCard key={item.server.identifier} item={item} />
                    ))}
                </div>
            )}
            {withoutPlan.length > 0 && (
                <div css={tw`flex flex-col gap-2`}>
                    <p css={tw`text-xs text-neutral-400 px-1`}>
                        Servers without a plan — contact an administrator if a server should have one.
                    </p>
                    {withoutPlan.map((item) => (
                        <NoPlanRow key={item.server.identifier} item={item} />
                    ))}
                </div>
            )}
        </div>
    );
};
