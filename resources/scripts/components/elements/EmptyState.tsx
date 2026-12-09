import React from 'react';
import tw from 'twin.macro';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';

// XDPANEL: tampilan kosong standar (ikon, judul, penjelasan, aksi opsional).

interface Props {
    icon: IconDefinition;
    title: string;
    description?: React.ReactNode;
    children?: React.ReactNode;
}

export default ({ icon, title, description, children }: Props) => (
    <div
        css={tw`rounded-xl px-6 py-10 text-center`}
        style={{ background: 'var(--xd-card, #151520)', border: '1px dashed var(--xd-border, #292938)' }}
    >
        <div
            css={tw`w-12 h-12 rounded-xl mx-auto mb-4 flex items-center justify-center text-lg text-primary-300`}
            style={{ background: 'rgba(139, 92, 246, 0.12)' }}
        >
            <FontAwesomeIcon icon={icon} />
        </div>
        <h3 css={tw`text-base font-semibold text-neutral-100`}>{title}</h3>
        {description && <p css={tw`text-sm text-neutral-400 mt-1 max-w-md mx-auto`}>{description}</p>}
        {children && <div css={tw`mt-5 flex justify-center`}>{children}</div>}
    </div>
);
