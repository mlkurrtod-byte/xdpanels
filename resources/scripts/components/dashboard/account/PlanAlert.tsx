import React from 'react';
import tw from 'twin.macro';
import useSWR from 'swr';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faExclamationTriangle } from '@fortawesome/free-solid-svg-icons';
import getSubscriptions from '@/api/account/getSubscriptions';

// XD Panel: peringatan di dashboard bila ada paket yang segera habis / sudah habis.

export default () => {
    const { data } = useSWR('/api/client/xd/subscriptions', getSubscriptions, { revalidateOnFocus: false });
    const subs = (data?.items || []).map((i) => i.subscription).filter(Boolean);
    const ended = subs.filter((s) => s!.status === 'expired' || s!.status === 'suspended').length;
    const expiring = subs.filter((s) => s!.status === 'expiring').length;

    if (!ended && !expiring) return null;

    const danger = ended > 0;
    const text = danger
        ? `${ended} plan${ended === 1 ? ' has' : 's have'} expired${
              expiring ? ` and ${expiring} expire${expiring === 1 ? 's' : ''} soon` : ''
          }. Affected servers stay suspended until renewed.`
        : `${expiring} plan${expiring === 1 ? '' : 's'} will expire within ${
              data!.expiringDays
          } days. Renew to avoid suspension.`;

    return (
        <div
            css={tw`flex flex-col sm:flex-row sm:items-center gap-3 rounded-xl px-4 py-3 mb-6 border`}
            style={{
                background: danger ? 'rgba(239, 68, 68, 0.08)' : 'rgba(245, 158, 11, 0.08)',
                borderColor: danger ? 'rgba(239, 68, 68, 0.3)' : 'rgba(245, 158, 11, 0.3)',
            }}
        >
            <FontAwesomeIcon icon={faExclamationTriangle} css={danger ? tw`text-red-300` : tw`text-yellow-300`} />
            <p css={[tw`text-sm flex-1`, danger ? tw`text-red-100` : tw`text-yellow-100`]}>{text}</p>
            <Link
                to={'/account'}
                css={tw`text-sm font-medium text-white no-underline whitespace-nowrap hover:underline`}
            >
                View my plans →
            </Link>
        </div>
    );
};
