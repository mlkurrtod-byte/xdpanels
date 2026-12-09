// XD Panel: warna & font diambil dari resources/xdpanel/tokens.json (satu sumber).
// Palet bawaan Pterodactyl (gray/neutral, blue/primary/cyan) dipetakan ke token XD
// sehingga semua komponen bawaan ikut berganti tema tanpa diedit satu per satu.
const tokens = require('./resources/xdpanel/tokens.json');

const gray = tokens.color.gray;
const accent = tokens.color.accent;

module.exports = {
    content: [
        './resources/scripts/**/*.{js,ts,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: tokens.font.sans,
                header: tokens.font.sans,
                mono: tokens.font.mono,
            },
            colors: {
                black: tokens.color.black,
                // "primary" and "neutral" are deprecated upstream, prefer "blue" and "gray".
                primary: accent,
                blue: accent,
                cyan: accent,
                accent: accent,
                gray: gray,
                neutral: gray,
            },
            borderRadius: {
                xd: tokens.radius.lg,
            },
            boxShadow: {
                'xd-card': tokens.shadow.card,
                'xd-glow': tokens.shadow.glow,
            },
            fontSize: {
                '2xs': '0.625rem',
            },
            transitionDuration: {
                250: '250ms',
            },
            borderColor: theme => ({
                default: theme('colors.neutral.400', 'currentColor'),
            }),
        },
    },
    plugins: [
        require('@tailwindcss/line-clamp'),
        require('@tailwindcss/forms')({
            strategy: 'class',
        }),
    ]
};
