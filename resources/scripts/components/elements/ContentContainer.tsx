import styled from 'styled-components/macro';
import { breakpoint } from '@/theme';
import tw from 'twin.macro';

// XDPANEL: konten mengisi penuh area di samping sidebar (tanpa max-width di tengah),
// cukup padding kiri/kanan yang konsisten di tiap ukuran layar.
const ContentContainer = styled.div`
    ${tw`w-full px-4`};

    ${breakpoint('sm')`
        ${tw`px-6`};
    `};

    ${breakpoint('xl')`
        ${tw`px-8`};
    `};
`;
ContentContainer.displayName = 'ContentContainer';

export default ContentContainer;
