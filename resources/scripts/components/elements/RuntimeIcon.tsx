import React from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faServer } from '@fortawesome/free-solid-svg-icons';

import runtimes from '../../../xdpanel/runtimes.json';

// XDPANEL: logo runtime berdasarkan nama egg server (Node.js, Python, Minecraft, PHP, ...).
// Pemetaan ada di resources/xdpanel/runtimes.json (sama dengan website publik).
// File logo: public/xdpanel/runtimes/*.svg (Simple Icons CC0, Lavalink = Font Awesome).
// Logo diwarnai lewat CSS mask supaya bisa pakai warna kontras di atas tile berwarna brand.

type Mark = { file: string; bg: string; ink: string; scale: number };

const MARKS = runtimes.marks as Record<string, Mark>;
const ALIASES = runtimes.aliases as Record<string, string>;

export const runtimeMark = (eggName?: string | null): Mark | undefined => {
    if (!eggName) return undefined;
    const key = eggName.toLowerCase().replace(/[^a-z0-9]/g, '');

    return MARKS[ALIASES[key] || key];
};

interface Props {
    eggName?: string | null;
    /** Ukuran tile dalam px. */
    size?: number;
    className?: string;
}

export default ({ eggName, size = 44, className }: Props) => {
    const mark = runtimeMark(eggName);
    const radius = Math.round(size * 0.27);

    if (!mark) {
        return (
            <span
                className={className}
                title={eggName || undefined}
                style={{
                    width: size,
                    height: size,
                    borderRadius: radius,
                    flex: 'none',
                    display: 'inline-grid',
                    placeItems: 'center',
                    color: '#c4b5fd',
                    fontSize: size * 0.4,
                    background: 'rgba(139, 92, 246, 0.14)',
                    border: '1px solid rgba(139, 92, 246, 0.35)',
                }}
            >
                <FontAwesomeIcon icon={faServer} />
            </span>
        );
    }

    const url = `url(/xdpanel/runtimes/${mark.file}.svg)`;

    return (
        <span
            className={className}
            title={eggName || undefined}
            role={'img'}
            aria-label={eggName || undefined}
            style={{
                width: size,
                height: size,
                borderRadius: radius,
                flex: 'none',
                display: 'inline-grid',
                placeItems: 'center',
                background: mark.bg,
                boxShadow: 'inset 0 1px 0 rgba(255,255,255,0.18), 0 0 0 1px rgba(255,255,255,0.08)',
            }}
        >
            <span
                style={{
                    width: `${mark.scale}%`,
                    height: `${mark.scale}%`,
                    background: mark.ink,
                    WebkitMaskImage: url,
                    maskImage: url,
                    WebkitMaskRepeat: 'no-repeat',
                    maskRepeat: 'no-repeat',
                    WebkitMaskPosition: 'center',
                    maskPosition: 'center',
                    WebkitMaskSize: 'contain',
                    maskSize: 'contain',
                }}
            />
        </span>
    );
};
