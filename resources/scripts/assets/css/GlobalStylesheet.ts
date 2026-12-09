import tw from 'twin.macro';
import { createGlobalStyle } from 'styled-components/macro';

// XD Panel: font (Inter) & CSS variables (--xd-*) dimuat di resources/views/xdpanel/head.blade.php
export default createGlobalStyle`
    body {
        ${tw`font-sans text-neutral-200`};
        background-color: var(--xd-base, #0b0a11);
        background-image:
            radial-gradient(1200px 600px at 85% -10%, rgba(124, 58, 237, 0.14), transparent 60%),
            radial-gradient(900px 500px at -10% 110%, rgba(139, 92, 246, 0.08), transparent 60%);
        background-attachment: fixed;
        letter-spacing: 0.005em;
        -webkit-font-smoothing: antialiased;
    }

    /* Kartu "glass" XD Panel — dipakai ContentBox, TitledGreyBox, dll. */
    .xd-glass {
        background: var(--xd-card, rgba(255, 255, 255, 0.035));
        border: 1px solid var(--xd-border, rgba(255, 255, 255, 0.07));
        box-shadow: var(--xd-shadow-card);
        backdrop-filter: blur(8px);
    }

    ::selection {
        background: rgba(139, 92, 246, 0.45);
        color: #fff;
    }

    h1, h2, h3, h4, h5, h6 {
        ${tw`font-medium tracking-normal font-header`};
    }

    p {
        ${tw`text-neutral-200 leading-snug font-sans`};
    }

    form {
        ${tw`m-0`};
    }

    textarea, select, input, button, button:focus, button:focus-visible {
        ${tw`outline-none`};
    }

    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        margin: 0;
    }

    input[type=number] {
        -moz-appearance: textfield !important;
    }

    /* Scroll Bar Style */
    ::-webkit-scrollbar {
        background: none;
        width: 16px;
        height: 16px;
    }

    ::-webkit-scrollbar-thumb {
        border: solid 0 rgb(0 0 0 / 0%);
        border-right-width: 4px;
        border-left-width: 4px;
        -webkit-border-radius: 9px 4px;
        -webkit-box-shadow: inset 0 0 0 1px rgba(167, 139, 250, 0.35), inset 0 0 0 4px #2a2540;
    }

    ::-webkit-scrollbar-track-piece {
        margin: 4px 0;
    }

    ::-webkit-scrollbar-thumb:horizontal {
        border-right-width: 0;
        border-left-width: 0;
        border-top-width: 4px;
        border-bottom-width: 4px;
        -webkit-border-radius: 4px 9px;
    }

    ::-webkit-scrollbar-corner {
        background: transparent;
    }
`;
