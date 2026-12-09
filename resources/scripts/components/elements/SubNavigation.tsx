import styled from 'styled-components/macro';
import tw from 'twin.macro';

// XD Panel: sub-navigasi server/akun bergaya tab "pill" ungu.
const SubNavigation = styled.div`
    ${tw`w-full overflow-x-auto border-b`};
    background: rgba(14, 12, 21, 0.7);
    border-color: var(--xd-border, rgba(255, 255, 255, 0.07));
    backdrop-filter: blur(8px);

    & > div {
        ${tw`flex items-center text-sm mx-auto px-2 py-2`};
        max-width: 1200px;

        & > a,
        & > div {
            ${tw`inline-block py-2 px-4 rounded-lg text-neutral-300 no-underline whitespace-nowrap transition-all duration-150`};

            &:not(:first-of-type) {
                ${tw`ml-1`};
            }

            &:hover {
                ${tw`text-neutral-100`};
                background: rgba(255, 255, 255, 0.04);
            }

            &:active,
            &.active {
                ${tw`text-white`};
                background: linear-gradient(135deg, rgba(124, 58, 237, 0.55), rgba(139, 92, 246, 0.3));
                box-shadow: 0 0 0 1px rgba(167, 139, 250, 0.35), 0 6px 18px rgba(124, 58, 237, 0.25);
            }
        }
    }
`;

export default SubNavigation;
