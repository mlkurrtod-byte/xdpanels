import React from 'react';
import tw from 'twin.macro';

// XDPANEL: header standar tiap halaman (judul, deskripsi, info pemakaian, tombol aksi di kanan).

interface Props {
    title: string;
    description?: React.ReactNode;
    /** Info kecil di samping judul, mis. "1 of 2 used". */
    meta?: React.ReactNode;
    actions?: React.ReactNode;
    className?: string;
}

export default ({ title, description, meta, actions, className }: Props) => (
    <div className={className} css={tw`flex flex-col sm:flex-row sm:items-end gap-4 mb-5`}>
        <div css={tw`min-w-0 flex-1`}>
            <div css={tw`flex flex-wrap items-center gap-x-3 gap-y-1`}>
                <h2 css={tw`text-xl font-semibold text-neutral-50`}>{title}</h2>
                {meta && (
                    <span
                        css={tw`text-xs font-medium text-neutral-300 rounded-full px-2.5 py-1`}
                        style={{ background: 'var(--xd-card, #151520)', border: '1px solid var(--xd-border, #292938)' }}
                    >
                        {meta}
                    </span>
                )}
            </div>
            {description && <p css={tw`text-sm text-neutral-400 mt-1`}>{description}</p>}
        </div>
        {actions && <div css={tw`flex flex-wrap items-center gap-2 sm:justify-end flex-shrink-0`}>{actions}</div>}
    </div>
);
