import React from 'react';
import styled, { css } from 'styled-components/macro';
import tw from 'twin.macro';
import Spinner from '@/components/elements/Spinner';

// XD Panel: tombol lama (dipakai ±26 komponen bawaan) disamakan dengan gaya XD —
// tanpa huruf kapital, sudut membulat, aksi utama ungu, sekunder transparan bergaris.
interface Props {
    isLoading?: boolean;
    size?: 'xsmall' | 'small' | 'large' | 'xlarge';
    color?: 'green' | 'red' | 'primary' | 'grey';
    isSecondary?: boolean;
}

const primaryFill = css`
    background: linear-gradient(135deg, var(--xd-accent-600, #7c3aed), var(--xd-accent-500, #8b5cf6));
    border-color: transparent;
    color: #fff;
    box-shadow: 0 6px 18px rgba(124, 58, 237, 0.28);
`;

const ButtonStyle = styled.button<Omit<Props, 'isLoading'>>`
    ${tw`relative inline-flex items-center justify-center rounded-lg font-medium text-sm transition-all duration-150 border`};

    ${(props) => ((!props.isSecondary && !props.color) || props.color === 'primary') && !props.isSecondary && primaryFill};
    ${(props) =>
        ((!props.isSecondary && !props.color) || props.color === 'primary') &&
        css`
            &:hover:not(:disabled) {
                filter: brightness(1.12);
            }
        `};

    ${(props) =>
        props.color === 'grey' &&
        css`
            ${tw`border-neutral-600 text-neutral-100`};
            background: rgba(255, 255, 255, 0.06);

            &:hover:not(:disabled) {
                ${tw`border-neutral-500`};
                background: rgba(255, 255, 255, 0.1);
            }
        `};

    ${(props) =>
        props.color === 'green' &&
        css`
            ${tw`border-transparent bg-green-600 text-white`};

            &:hover:not(:disabled) {
                ${tw`bg-green-500`};
            }
        `};

    ${(props) =>
        props.color === 'red' &&
        css`
            ${tw`border-transparent bg-red-600 text-white`};

            &:hover:not(:disabled) {
                ${tw`bg-red-500`};
            }
        `};

    ${(props) => props.size === 'xsmall' && tw`px-2 py-1 text-xs`};
    ${(props) => (!props.size || props.size === 'small') && tw`px-4 py-2`};
    ${(props) => props.size === 'large' && tw`px-5 py-3 text-sm`};
    ${(props) => props.size === 'xlarge' && tw`px-5 py-3 w-full text-base`};

    ${(props) =>
        props.isSecondary &&
        css<Props>`
            ${tw`border-neutral-600 bg-transparent text-neutral-200`};
            box-shadow: none;

            &:hover:not(:disabled) {
                ${tw`border-neutral-500 text-neutral-50`};
                background: rgba(255, 255, 255, 0.05);
                ${(props) => props.color === 'red' && tw`bg-red-600 border-transparent text-white`};
                ${(props) => props.color === 'primary' && primaryFill};
                ${(props) => props.color === 'green' && tw`bg-green-600 border-transparent text-white`};
            }
        `};

    &:focus-visible {
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.35);
    }

    &:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
`;

type ComponentProps = Omit<JSX.IntrinsicElements['button'], 'ref' | keyof Props> & Props;

const Button: React.FC<ComponentProps> = ({ children, isLoading, ...props }) => (
    <ButtonStyle {...props}>
        {isLoading && (
            <div css={tw`flex absolute justify-center items-center w-full h-full left-0 top-0`}>
                <Spinner size={'small'} />
            </div>
        )}
        <span css={isLoading ? tw`text-transparent` : undefined}>{children}</span>
    </ButtonStyle>
);

type LinkProps = Omit<JSX.IntrinsicElements['a'], 'ref' | keyof Props> & Props;

const LinkButton: React.FC<LinkProps> = (props) => <ButtonStyle as={'a'} {...props} />;

export { LinkButton, ButtonStyle };
export default Button;
