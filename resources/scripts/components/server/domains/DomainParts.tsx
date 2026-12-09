import React from 'react';
import tw from 'twin.macro';
import classNames from 'classnames';
import { DomainStatus } from '@/api/server/xd/domains';

// XDPANEL: komponen kecil untuk halaman Domains.

const STATUS: Record<DomainStatus, { label: string; className: string }> = {
    pending: { label: 'Pending', className: 'bg-yellow-500/20 text-yellow-300 border-yellow-500/30' },
    verified: { label: 'Issuing SSL', className: 'bg-sky-500/20 text-sky-300 border-sky-500/30' },
    active: { label: 'Active', className: 'bg-green-500/20 text-green-300 border-green-500/30' },
    disabled: { label: 'Off', className: 'bg-neutral-500/20 text-neutral-300 border-neutral-500/30' },
};

export const StatusBadge = ({ status }: { status: DomainStatus }) => (
    <span
        className={classNames(
            'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
            STATUS[status].className
        )}
    >
        <span className={'w-1.5 h-1.5 rounded-full bg-current'} />
        {STATUS[status].label}
    </span>
);

interface ToggleProps {
    checked: boolean;
    onChange: (value: boolean) => void;
    disabled?: boolean;
    label: string;
    description?: React.ReactNode;
}

/** Switch terkontrol (aria role="switch"). */
export const Toggle = ({ checked, onChange, disabled, label, description }: ToggleProps) => (
    <label
        className={classNames('flex items-start gap-4', disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer')}
    >
        <button
            type={'button'}
            role={'switch'}
            aria-checked={checked}
            aria-label={label}
            disabled={disabled}
            onClick={() => onChange(!checked)}
            className={classNames(
                'relative mt-0.5 inline-flex h-6 w-11 flex-none items-center rounded-full transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400',
                checked ? 'bg-primary-500' : 'bg-neutral-600'
            )}
        >
            <span
                className={classNames(
                    'inline-block h-5 w-5 rounded-full bg-white shadow transition-transform duration-150',
                    checked ? 'translate-x-5' : 'translate-x-0.5'
                )}
            />
        </button>
        <span className={'min-w-0'}>
            <span className={'block text-sm font-medium text-neutral-100'}>{label}</span>
            {description && <span className={'block text-sm text-neutral-400 mt-0.5'}>{description}</span>}
        </span>
    </label>
);

export const Card = ({
    title,
    children,
    className,
}: {
    title?: string;
    children: React.ReactNode;
    className?: string;
}) => (
    <div
        className={className}
        css={tw`rounded-xl overflow-hidden`}
        style={{ background: 'var(--xd-card, #151520)', border: '1px solid var(--xd-border, #292938)' }}
    >
        {title && (
            <div
                css={tw`px-5 py-3.5 text-sm font-semibold text-neutral-100`}
                style={{ borderBottom: '1px solid var(--xd-border, #292938)' }}
            >
                {title}
            </div>
        )}
        <div css={tw`p-5`}>{children}</div>
    </div>
);
