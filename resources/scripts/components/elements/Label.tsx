import styled from 'styled-components/macro';
import tw from 'twin.macro';

const Label = styled.label<{ isLight?: boolean }>`
    ${tw`block text-xs font-medium uppercase tracking-wide text-neutral-300 mb-1 sm:mb-2`};
    ${(props) => props.isLight && tw`text-neutral-300`};
`;

export default Label;
