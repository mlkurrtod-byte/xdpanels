import tw from 'twin.macro';
import { createGlobalStyle } from 'styled-components/macro';

// XD Panel: font (Inter) & CSS variables (--xd-*) dimuat di resources/views/xdpanel/head.blade.php
export default createGlobalStyle`
    body {
        ${tw`font-sans text-neutral-200`};
        /* XDPANEL: latar solid, tanpa gradien/ilustrasi */
        background-color: var(--xd-base, #09090f);
        letter-spacing: 0.005em;
        -webkit-font-smoothing: antialiased;
    }

    /* Kartu XDPANEL (nama class lama dipertahankan karena dipakai banyak komponen) */
    .xd-glass {
        background: var(--xd-card, #151520);
        border: 1px solid var(--xd-border, #292938);
        box-shadow: var(--xd-shadow-card);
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
        -webkit-box-shadow: inset 0 0 0 4px #292938;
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
