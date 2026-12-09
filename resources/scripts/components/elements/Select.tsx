import styled, { css } from 'styled-components/macro';
import tw from 'twin.macro';

interface Props {
    hideDropdownArrow?: boolean;
}

const Select = styled.select<Props>`
    ${tw`shadow-none block px-3 py-2 pr-8 rounded-lg border w-full text-sm transition-colors duration-150 ease-linear`};
    min-height: 2.5rem;

    & option {
        background: #1a1726;
        color: #e9e7f1;
    }

    &,
    &:hover:not(:disabled),
    &:focus {
        ${tw`outline-none`};
    }

    -webkit-appearance: none;
    -moz-appearance: none;
    background-size: 1rem;
    background-repeat: no-repeat;
    background-position-x: calc(100% - 0.75rem);
    background-position-y: center;

    &::-ms-expand {
        display: none;
    }

    ${(props) =>
        !props.hideDropdownArrow &&
        css`
            ${tw`border-neutral-600 text-neutral-100`};
            background-color: var(--xd-panel, #13111b);
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='%23AAA4BD' d='M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z'/%3e%3c/svg%3e ");

            &:hover:not(:disabled) {
                ${tw`border-neutral-500`};
            }

            &:focus {
                ${tw`border-primary-400`};
                box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.25);
            }
        `};
`;

export default Select;
