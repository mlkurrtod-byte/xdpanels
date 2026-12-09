import styled from 'styled-components/macro';
import tw from 'twin.macro';

// XD Panel: kartu "glass" (lihat resources/xdpanel/tokens.json → surface)
export default styled.div<{ $hoverable?: boolean }>`
    ${tw`flex rounded-xl no-underline text-neutral-200 items-center p-4 border transition-all duration-150 overflow-hidden`};
    background: var(--xd-card, rgba(255, 255, 255, 0.035));
    border-color: var(--xd-border, rgba(255, 255, 255, 0.07));
    backdrop-filter: blur(6px);

    ${(props) =>
        props.$hoverable !== false &&
        `
        &:hover {
            background: var(--xd-card-hover, rgba(255, 255, 255, 0.06));
            border-color: var(--xd-border-strong, rgba(167, 139, 250, 0.35));
            box-shadow: var(--xd-shadow-glow);
        }
    `};

    & .icon {
        ${tw`rounded-xl w-16 flex items-center justify-center p-3 text-primary-300`};
        background: rgba(139, 92, 246, 0.14);
    }
`;
