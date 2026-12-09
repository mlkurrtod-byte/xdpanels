import React from 'react';
import tw from 'twin.macro';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCalendarAlt, faEnvelope } from '@fortawesome/free-solid-svg-icons';
import { UserData } from '@/state/user';
import { AccountPlans } from '@/api/account/getSubscriptions';
import StatusBadge from '@/components/dashboard/account/StatusBadge';
import { formatDate } from '@/components/dashboard/account/format';

// XD Panel: kartu profil di atas halaman Akun Saya.

const Stat = ({ label, value, tone }: { label: string; value: string; tone?: 'warn' | 'danger' }) => (
    <div css={tw`rounded-xl px-3 sm:px-4 py-3 min-w-0`} style={{ background: 'rgba(255, 255, 255, 0.04)' }}>
        <p
            css={[
                tw`text-2xl font-semibold leading-tight`,
                tone === 'warn' ? tw`text-yellow-300` : tone === 'danger' ? tw`text-red-300` : tw`text-white`,
            ]}
        >
            {value}
        </p>
        <p css={tw`text-xs text-neutral-400 leading-tight mt-0.5`}>{label}</p>
    </div>
);

export default ({ user, plans }: { user: UserData; plans?: AccountPlans }) => {
    const items = plans?.items || [];
    const subs = items.map((i) => i.subscription).filter(Boolean);
    const active = subs.filter((s) => s!.status === 'active' || s!.status === 'expiring' || s!.status === 'reactivating').length;
    const expiring = subs.filter((s) => s!.status === 'expiring').length;
    const ended = subs.filter((s) => s!.status === 'expired' || s!.status === 'suspended').length;
    const dash = plans ? undefined : '—';

    return (
        <div className={'xd-glass'} css={tw`rounded-2xl p-5 sm:p-6 relative overflow-hidden`}>
            <div
                css={tw`absolute pointer-events-none`}
                style={{
                    inset: '-40% -10% auto auto',
                    width: 360,
                    height: 360,
                    background: 'radial-gradient(circle, rgba(139, 92, 246, 0.22), transparent 65%)',
                }}
            />
            <div css={tw`relative flex flex-col lg:flex-row lg:items-center gap-6`}>
                <div css={tw`flex items-center gap-4 min-w-0 flex-1`}>
                    <div
                        css={tw`w-16 h-16 rounded-2xl flex items-center justify-center text-2xl font-bold text-white flex-shrink-0`}
                        style={{
                            background: 'linear-gradient(135deg, var(--xd-accent-600, #7c3aed), #c026d3)',
                            boxShadow: '0 10px 30px rgba(124, 58, 237, 0.35)',
                        }}
                    >
                        {user.username.charAt(0).toUpperCase()}
                    </div>
                    <div css={tw`min-w-0`}>
                        <h1 css={tw`text-2xl font-semibold text-white truncate`}>{user.username}</h1>
                        <p css={tw`text-sm text-neutral-300 flex items-center gap-2 min-w-0`}>
                            <FontAwesomeIcon icon={faEnvelope} css={tw`text-neutral-400 flex-shrink-0`} />
                            <span css={tw`truncate`}>{user.email}</span>
                        </p>
                        <div css={tw`flex flex-wrap items-center gap-2 mt-2`}>
                            {user.rootAdmin && <StatusBadge status={'accent'}>Administrator</StatusBadge>}
                            {user.useTotp ? (
                                <StatusBadge status={'active'}>2FA aktif</StatusBadge>
                            ) : (
                                <StatusBadge status={'expiring'}>2FA belum aktif</StatusBadge>
                            )}
                            <span css={tw`text-xs text-neutral-400 inline-flex items-center gap-1.5`}>
                                <FontAwesomeIcon icon={faCalendarAlt} />
                                Bergabung {formatDate(user.createdAt)}
                            </span>
                        </div>
                    </div>
                </div>
                <div css={tw`grid grid-cols-3 gap-3 lg:w-96 flex-shrink-0`}>
                    <Stat label={'Server saya'} value={dash ?? String(items.length)} />
                    <Stat label={'Paket aktif'} value={dash ?? String(active)} />
                    {ended > 0 ? (
                        <Stat label={'Kedaluwarsa'} value={String(ended)} tone={'danger'} />
                    ) : (
                        <Stat label={'Segera habis'} value={dash ?? String(expiring)} tone={expiring ? 'warn' : undefined} />
                    )}
                </div>
            </div>
        </div>
    );
};
