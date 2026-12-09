import React from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faServer } from '@fortawesome/free-solid-svg-icons';

// XDPANEL: logo runtime (Node.js, Bun, Python, Go, Lavalink) berdasarkan nama egg server.
// File logo sama dengan website publik: public/xdpanel/runtimes/*.svg (Simple Icons CC0, Lavalink = Font Awesome).
// Logo diwarnai lewat CSS mask supaya bisa pakai warna kontras di atas tile berwarna brand.
// Pemetaan ini harus sama dengan resources/views/xdpanel/site/partials/runtime-mark.blade.php.

type Mark = { file: string; bg: string; ink: string; scale: number };

const MARKS: Record<string, Mark> = {
    nodejs: { file: 'nodedotjs', bg: '#417e38', ink: '#ffffff', scale: 58 },
    bun: { file: 'bun', bg: '#fbf0df', ink: '#14151a', scale: 58 },
    python: { file: 'python', bg: '#3776ab', ink: '#ffd43b', scale: 58 },
    golang: { file: 'go', bg: '#00add8', ink: '#ffffff', scale: 80 },
    go: { file: 'go', bg: '#00add8', ink: '#ffffff', scale: 80 },
    lavalink: { file: 'lavalink', bg: '#dc2626', ink: '#ffffff', scale: 52 },
};

export const runtimeMark = (eggName?: string | null): Mark | undefined =>
    eggName ? MARKS[eggName.toLowerCase().replace(/[^a-z]/g, '')] : undefined;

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
