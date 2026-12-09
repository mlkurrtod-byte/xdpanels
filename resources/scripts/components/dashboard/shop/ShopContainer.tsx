import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import Spinner from '@/components/elements/Spinner';
import { Button } from '@/components/elements/button/index';
import { getShopPlans, ShopPlan } from '@/api/shop/plans';
import { httpErrorToHuman } from '@/api/http';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { addFlash, clearFlashes } = useFlash();
    const [plans, setPlans] = useState<ShopPlan[] | null>(null);
    const [loading, setLoading] = useState<string | null>(null);

    useEffect(() => {
        clearFlashes('shop');
        getShopPlans()
            .then(setPlans)
            .catch((e) => addFlash({ key: 'shop', type: 'error', message: httpErrorToHuman(e) }));
    }, []);

    const order = (plan: ShopPlan) => {
        setLoading(plan.slug);
        clearFlashes('shop');
        import('@/api/shop/plans')
            .then(({ createShopOrder }) => createShopOrder(plan.slug))
            .then((data) => {
                window.location.href = data.invoice_url;
            })
            .catch((e) => {
                addFlash({ key: 'shop', type: 'error', message: httpErrorToHuman(e) });
                setLoading(null);
            });
    };

    if (!plans) {
        return <Spinner centered />;
    }

    return (
        <div css={tw`max-w-4xl mx-auto space-y-4 p-2`}>
            <h2 css={tw`text-2xl font-bold text-neutral-100`}>Shop</h2>
            <p css={tw`text-neutral-400 text-sm`}>Beli paket hosting baru untuk akun Anda. Pembayaran lewat invoice CekPay.</p>
            <div css={tw`grid gap-4 md:grid-cols-2`}>
                {plans.map((plan) => (
                    <div
                        key={plan.slug}
                        css={tw`rounded-xl border border-neutral-700 bg-neutral-900/80 p-5 flex flex-col gap-3`}
                    >
                        <div>
                            <div css={tw`text-lg font-semibold text-neutral-50`}>{plan.name}</div>
                            <div css={tw`text-primary-300 font-bold`}>
                                {plan.formatted_price}
                                <span css={tw`text-sm font-normal text-neutral-400`}>{plan.period}</span>
                            </div>
                        </div>
                        <Button disabled={loading === plan.slug} onClick={() => order(plan)}>
                            {loading === plan.slug ? 'Memproses…' : 'Pesan'}
                        </Button>
                    </div>
                ))}
            </div>
        </div>
    );
};