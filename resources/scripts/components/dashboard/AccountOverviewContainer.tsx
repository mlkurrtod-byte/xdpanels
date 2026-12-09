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
        <PageContentBlock title={'Akun Saya'}>
            {state?.twoFactorRedirect && (
                <MessageBox title={'Wajib 2FA'} type={'error'}>
                    Akun ini wajib memakai verifikasi dua langkah sebelum bisa melanjutkan.
                </MessageBox>
            )}

            <div css={[tw`flex flex-col gap-10 mb-10`, state?.twoFactorRedirect ? tw`mt-4` : tw`mt-10`]}>
                <AccountProfileCard user={user} plans={plans} />

                <section>
                    <SectionTitle
                        title={'Paket saya'}
                        description={'Paket aktif tiap server, masa berlaku, dan spesifikasi yang kamu dapat.'}
                    />
                    <AccountPlansSection data={plans} error={error} />
                </section>

                <section>
                    <SectionTitle
                        title={'Keamanan akun'}
                        description={'Ganti password, email, dan aktifkan verifikasi dua langkah.'}
                    />
                    <div css={tw`grid gap-6 md:grid-cols-2 xl:grid-cols-3 items-start`}>
                        <ContentBox title={'Password'} showFlashes={'account:password'}>
                            <UpdatePasswordForm />
                        </ContentBox>
                        <ContentBox title={'Email'} showFlashes={'account:email'}>
                            <UpdateEmailAddressForm />
                        </ContentBox>
                        <ContentBox title={'Verifikasi dua langkah'} showFlashes={'account:two-step'}>
                            <ConfigureTwoFactorForm />
                        </ContentBox>
                    </div>
                </section>
            </div>
        </PageContentBlock>
    );
};
