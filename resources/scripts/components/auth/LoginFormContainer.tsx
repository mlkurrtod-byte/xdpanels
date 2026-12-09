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
    ${tw`w-full rounded-xl p-8 relative overflow-hidden`};
    /* XDPANEL: kartu solid, tanpa gradien/blur */
    background: var(--xd-card, #151520);
    border: 1px solid var(--xd-border, #292938);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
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
                    {brand?.logo && <img src={brand.logo} alt={brand.name} css={tw`w-36 rounded-xl`} />}
                </div>
                <Card>
                    {title && <h2 css={tw`text-2xl text-center text-white font-semibold mb-1`}>{title}</h2>}
                    {brand?.name && (
                        <p css={tw`text-center text-sm text-neutral-400 mb-6`}>Sign in to your {brand.name} account</p>
                    )}
                    <FlashMessageRender css={tw`mb-4`} />
                    <Form {...props} ref={ref}>
                        <div css={tw`w-full`}>{props.children}</div>
                    </Form>
                </Card>
                <p css={tw`text-center text-neutral-500 text-xs mt-6`}>
                    &copy; {new Date().getFullYear()} {brand?.name}
                </p>
            </Container>
        </div>
    );
});
