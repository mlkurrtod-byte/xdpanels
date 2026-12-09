import React from 'react';
import tw from 'twin.macro';

// XD Panel: badge status kecil (langganan, 2FA, peran akun).

export type BadgeTone = 'active' | 'expiring' | 'expired' | 'suspended' | 'reactivating' | 'accent' | null;

const tones: Record<string, { color: string; background: string; dot: string }> = {
    active: { color: '#86efac', background: 'rgba(34, 197, 94, 0.12)', dot: '#22c55e' },
    expiring: { color: '#fcd34d', background: 'rgba(245, 158, 11, 0.12)', dot: '#f59e0b' },
    expired: { color: '#fca5a5', background: 'rgba(239, 68, 68, 0.12)', dot: '#ef4444' },
    suspended: { color: '#fca5a5', background: 'rgba(239, 68, 68, 0.12)', dot: '#ef4444' },
    reactivating: { color: '#7dd3fc', background: 'rgba(56, 189, 248, 0.12)', dot: '#38bdf8' },
    accent: { color: '#c4b5fd', background: 'rgba(139, 92, 246, 0.16)', dot: '#8b5cf6' },
    neutral: { color: '#cfcbdc', background: 'rgba(255, 255, 255, 0.06)', dot: '#857e9b' },
};

interface Props {
    status: BadgeTone;
    children: React.ReactNode;
    className?: string;
}

export default ({ status, children, className }: Props) => {
    const tone = tones[status || 'neutral'];

    return (
        <span
            className={className}
            css={tw`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap flex-shrink-0`}
            style={{ color: tone.color, background: tone.background }}
        >
            <span css={tw`w-1.5 h-1.5 rounded-full`} style={{ background: tone.dot }} />
            {children}
        </span>
    );
};
