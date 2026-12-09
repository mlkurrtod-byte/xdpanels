import React, { forwardRef } from 'react';
import { Form } from 'formik';
import styled from 'styled-components/macro';
import { breakpoint } from '@/theme';
import FlashMessageRender from '@/components/FlashMessageRender';
import tw from 'twin.macro';
import { useStoreState } from 'easy-peasy';

type Props = React.DetailedHTMLProps<React.FormHTMLAttributes<HTMLFormElement>, HTMLFormElement> & {
    title?: string;
};

const Container = styled.div`
    ${tw`w-full px-4 py-10`};

    ${breakpoint('sm')`
        ${tw`mx-auto`}
        max-width: 460px;
    `};
`;

const Card = styled.div`
    ${tw`w-full rounded-2xl p-8 relative overflow-hidden`};
    background: linear-gradient(180deg, rgba(25, 21, 38, 0.85), rgba(15, 13, 22, 0.9));
    border: 1px solid var(--xd-border, rgba(255, 255, 255, 0.07));
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(139, 92, 246, 0.08);
    backdrop-filter: blur(10px);

    &::before {
        content: '';
        ${tw`absolute inset-x-0 top-0 h-px`};
        background: linear-gradient(90deg, transparent, rgba(167, 139, 250, 0.8), transparent);
    }
`;

export default forwardRef<HTMLFormElement, Props>(({ title, ...props }, ref) => {
    const brand = useStoreState((state) => state.settings.data!.brand);

    return (
        <div css={tw`min-h-screen flex items-center`}>
            <Container>
                <div css={tw`flex flex-col items-center mb-6 select-none`}>
                    <a
                        href={'/'}
                        css={tw`self-start mb-4 text-sm text-neutral-400 hover:text-white no-underline transition-colors`}
                    >
                        &larr; Kembali ke beranda
                    </a>
                    {brand?.logo && (
                        <img
                            src={brand.logo}
                            alt={brand.name}
                            css={tw`w-40 rounded-2xl`}
                            style={{ boxShadow: '0 0 60px rgba(124, 58, 237, 0.35)' }}
                        />
                    )}
                </div>
                <Card>
                    {title && <h2 css={tw`text-2xl text-center text-white font-semibold mb-1`}>{title}</h2>}
                    {brand?.name && (
                        <p css={tw`text-center text-sm text-neutral-400 mb-6`}>
                            Sign in to your {brand.name} account
                        </p>
                    )}
                    <FlashMessageRender css={tw`mb-4`} />
                    <Form {...props} ref={ref}>
                        <div css={tw`w-full`}>{props.children}</div>
                    </Form>
                </Card>
                <p css={tw`text-center text-neutral-500 text-xs mt-6`}>
                    &copy; {new Date().getFullYear()} {brand?.name} &middot; Powered by{' '}
                    <a
                        rel={'noopener nofollow noreferrer'}
                        href={'https://pterodactyl.io'}
                        target={'_blank'}
                        css={tw`no-underline text-neutral-500 hover:text-neutral-300`}
                    >
                        Pterodactyl&reg;
                    </a>
                </p>
            </Container>
        </div>
    );
});
