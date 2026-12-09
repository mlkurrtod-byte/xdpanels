import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import { useLocation } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import ContentBox from '@/components/elements/ContentBox';
import PageContentBlock from '@/components/elements/PageContentBlock';
import MessageBox from '@/components/MessageBox';
import UpdatePasswordForm from '@/components/dashboard/forms/UpdatePasswordForm';
import UpdateEmailAddressForm from '@/components/dashboard/forms/UpdateEmailAddressForm';
import ConfigureTwoFactorForm from '@/components/dashboard/forms/ConfigureTwoFactorForm';
import AccountProfileCard from '@/components/dashboard/account/AccountProfileCard';
import AccountPlansSection from '@/components/dashboard/account/AccountPlans';
import getSubscriptions, { AccountPlans } from '@/api/account/getSubscriptions';
import { httpErrorToHuman } from '@/api/http';

// XD Panel: halaman Akun Saya — profil, paket & masa berlaku, lalu keamanan akun.

const SectionTitle = ({ title, description }: { title: string; description: string }) => (
    <div css={tw`mb-4 px-1`}>
        <h2 css={tw`text-xl font-semibold text-neutral-100`}>{title}</h2>
        <p css={tw`text-sm text-neutral-400`}>{description}</p>
    </div>
);

export default () => {
    const { state } = useLocation<undefined | { twoFactorRedirect?: boolean }>();
    const user = useStoreState((s: ApplicationStore) => s.user.data!);
    const [plans, setPlans] = useState<AccountPlans>();
    const [error, setError] = useState<string>();

    useEffect(() => {
        getSubscriptions()
            .then(setPlans)
            .catch((e) => setError(httpErrorToHuman(e)));
    }, []);

    return (
        <PageContentBlock title={'Account'}>
            {state?.twoFactorRedirect && (
                <MessageBox title={'2-Factor Required'} type={'error'}>
                    Your account must have two-factor authentication enabled in order to continue.
                </MessageBox>
            )}

            <div css={[tw`flex flex-col gap-10 mb-10`, state?.twoFactorRedirect ? tw`mt-4` : tw`mt-10`]}>
                <AccountProfileCard user={user} plans={plans} />

                <section>
                    <SectionTitle
                        title={'My plans'}
                        description={'The active plan for each server, its expiry date and included resources.'}
                    />
                    <AccountPlansSection data={plans} error={error} />
                </section>

                <section>
                    <SectionTitle
                        title={'Security'}
                        description={'Change your password and email, and set up two-factor authentication.'}
                    />
                    <div css={tw`grid gap-6 md:grid-cols-2 xl:grid-cols-3 items-start`}>
                        <ContentBox title={'Update Password'} showFlashes={'account:password'}>
                            <UpdatePasswordForm />
                        </ContentBox>
                        <ContentBox title={'Update Email Address'} showFlashes={'account:email'}>
                            <UpdateEmailAddressForm />
                        </ContentBox>
                        <ContentBox title={'Two-Step Verification'} showFlashes={'account:two-step'}>
                            <ConfigureTwoFactorForm />
                        </ContentBox>
                    </div>
                </section>
            </div>
        </PageContentBlock>
    );
};
