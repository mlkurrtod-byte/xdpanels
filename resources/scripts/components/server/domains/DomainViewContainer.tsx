import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import classNames from 'classnames';
import { useHistory, useParams } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCheck, faCopy, faExclamationTriangle } from '@fortawesome/free-solid-svg-icons';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import PageHeader from '@/components/elements/PageHeader';
import Spinner from '@/components/elements/Spinner';
import Button from '@/components/elements/Button';
import Can from '@/components/elements/Can';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { Dialog } from '@/components/elements/dialog';
import { ServerContext } from '@/state/server';
import { useFlashKey } from '@/plugins/useFlash';
import { checkDomain, deleteDomain, getDomain, ServerDomain } from '@/api/server/xd/domains';
import { Card, StatusBadge } from '@/components/server/domains/DomainParts';

// XDPANEL: detail custom domain — langkah DNS, verifikasi, status SSL.

const Step = ({ n, label, done, current }: { n: number; label: string; done: boolean; current: boolean }) => (
    <div css={tw`flex items-center gap-2.5 min-w-0`}>
        <span
            className={classNames(
                'w-7 h-7 rounded-full flex-none flex items-center justify-center text-xs font-semibold border',
                done
                    ? 'bg-green-500/20 border-green-500/40 text-green-300'
                    : current
                    ? 'bg-primary-500/20 border-primary-400 text-primary-200'
                    : 'border-neutral-600 text-neutral-400'
            )}
        >
            {done ? <FontAwesomeIcon icon={faCheck} /> : n}
        </span>
        <span className={classNames('text-sm', done || current ? 'text-neutral-100' : 'text-neutral-400')}>
            {label}
        </span>
    </div>
);

const RecordRow = ({ type, name, value }: { type: string; name: string; value: string }) => (
    <div
        css={tw`grid gap-3 py-3 first:pt-0 last:pb-0`}
        className={'grid-cols-1 sm:grid-cols-[4rem_minmax(0,1fr)_minmax(0,1.4fr)]'}
        style={{ borderBottom: '1px solid var(--xd-border, #292938)' }}
    >
        <div>
            <span css={tw`inline-block text-xs font-semibold text-primary-200 rounded px-2 py-0.5 bg-primary-500/20`}>
                {type}
            </span>
        </div>
        {[
            ['Name', name],
            ['Value', value],
        ].map(([label, text]) => (
            <div key={label} css={tw`min-w-0`}>
                <p css={tw`text-xs uppercase tracking-wide text-neutral-500 mb-1`}>{label}</p>
                <CopyOnClick text={text}>
                    <span
                        css={tw`flex items-center gap-2 text-sm font-mono text-neutral-100 rounded-md px-2.5 py-1.5 cursor-pointer`}
                        style={{ background: 'var(--xd-panel, #101019)' }}
                        title={'Click to copy'}
                    >
                        <span css={tw`truncate flex-1`}>{text}</span>
                        <FontAwesomeIcon icon={faCopy} css={tw`text-neutral-500 text-xs flex-none`} />
                    </span>
                </CopyOnClick>
            </div>
        ))}
    </div>
);

const Detail = ({ label, children }: { label: string; children: React.ReactNode }) => (
    <div
        css={tw`flex justify-between gap-4 py-2.5 text-sm`}
        style={{ borderBottom: '1px solid var(--xd-border, #292938)' }}
    >
        <span css={tw`text-neutral-400 flex-none`}>{label}</span>
        <span css={tw`text-neutral-100 text-right min-w-0 break-words`}>{children}</span>
    </div>
);

export default () => {
    const params = useParams<{ domain: string }>();
    const domainId = Number(params.domain);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:domains:view');
    const history = useHistory();

    const [domain, setDomain] = useState<ServerDomain | null>(null);
    const [checking, setChecking] = useState(false);
    const [confirmDelete, setConfirmDelete] = useState(false);

    const base = `/server/${id}/domains`;

    useEffect(() => {
        clearFlashes();
        getDomain(uuid, domainId)
            .then(setDomain)
            .catch((error) => clearAndAddHttpError(error));
    }, [domainId]);

    const onCheck = () => {
        clearFlashes();
        setChecking(true);
        checkDomain(uuid, domainId)
            .then(setDomain)
            .catch((error) => clearAndAddHttpError(error))
            .then(() => setChecking(false));
    };

    const onDelete = () => {
        clearFlashes();
        deleteDomain(uuid, domainId)
            .then(() => history.push(base))
            .catch((error) => {
                setConfirmDelete(false);
                clearAndAddHttpError(error);
            });
    };

    if (!domain) {
        return (
            <ServerContentBlock title={'Domain'} showFlashKey={'server:domains:view'}>
                <Spinner size={'large'} centered />
            </ServerContentBlock>
        );
    }

    const step = domain.sslActive ? 4 : domain.verified ? 3 : domain.dnsOk ? 2 : 1;
    const pointer = domain.dns.a.value
        ? { type: 'A', name: domain.dns.a.name, value: domain.dns.a.value }
        : { type: 'CNAME', name: domain.dns.cname.name, value: domain.dns.cname.value || '' };

    return (
        <ServerContentBlock title={domain.domain} showFlashKey={'server:domains:view'}>
            <Dialog.Confirm
                open={confirmDelete}
                onClose={() => setConfirmDelete(false)}
                title={`Delete ${domain.domain}?`}
                confirm={'Delete'}
                onConfirmed={onDelete}
            >
                The domain stops working right away. You can add it again later, but you will need to verify it again.
            </Dialog.Confirm>
            <PageHeader
                title={domain.domain}
                meta={<StatusBadge status={domain.status} />}
                description={
                    <button
                        type={'button'}
                        css={tw`text-neutral-400 hover:text-neutral-200`}
                        onClick={() => history.push(base)}
                    >
                        ← All domains
                    </button>
                }
                actions={
                    <>
                        <Can action={'domain.update'}>
                            <Button size={'small'} onClick={onCheck} disabled={checking}>
                                {checking ? 'Checking…' : 'Check DNS'}
                            </Button>
                            <Button
                                size={'small'}
                                isSecondary
                                onClick={() => history.push(`${base}/${domain.id}/edit`)}
                            >
                                Edit
                            </Button>
                        </Can>
                        <Can action={'domain.delete'}>
                            <Button size={'small'} color={'red'} isSecondary onClick={() => setConfirmDelete(true)}>
                                Delete
                            </Button>
                        </Can>
                    </>
                }
            />
            {domain.status === 'disabled' && (
                <div
                    css={tw`rounded-xl px-4 py-3 mb-4 text-sm text-neutral-200 bg-neutral-500/10 border border-neutral-600`}
                >
                    Custom domains are off for this server (or the server is suspended), so this domain is not served.
                    Turn them on from the Domains page.
                </div>
            )}
            <Card className={'mb-4'}>
                <div css={tw`flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6`}>
                    <Step n={1} label={'Add DNS records'} done={step > 1} current={step === 1} />
                    <span css={tw`hidden sm:block flex-1 h-px bg-neutral-700`} />
                    <Step n={2} label={'Verify ownership'} done={step > 2} current={step === 2} />
                    <span css={tw`hidden sm:block flex-1 h-px bg-neutral-700`} />
                    <Step n={3} label={'SSL certificate'} done={step > 3} current={step === 3} />
                </div>
                {domain.lastError && !domain.verified && (
                    <div css={tw`mt-4 flex gap-2.5 text-sm text-yellow-200 rounded-lg px-3 py-2.5 bg-yellow-500/10`}>
                        <FontAwesomeIcon icon={faExclamationTriangle} css={tw`mt-0.5 flex-none`} />
                        <span>{domain.lastError}</span>
                    </div>
                )}
                {domain.verified && !domain.sslActive && (
                    <p className={'mt-4 text-sm text-sky-200'}>
                        Verified. The certificate is being issued, this usually takes a minute or two.
                    </p>
                )}
                {domain.lastCheckedAt && (
                    <p css={tw`mt-3 text-xs text-neutral-500`}>Last checked {domain.lastCheckedAt.toLocaleString()}</p>
                )}
            </Card>
            <div css={tw`grid gap-4 lg:grid-cols-3`}>
                <Card title={'DNS records'} className={'lg:col-span-2'}>
                    <p css={tw`text-sm text-neutral-400 mb-4`}>
                        Add these records at your DNS provider, then press <b css={tw`text-neutral-200`}>Check DNS</b>.
                        Changes can take a few minutes to spread.
                    </p>
                    <div>
                        <RecordRow {...pointer} />
                        <RecordRow type={'TXT'} name={domain.dns.txt.name} value={domain.dns.txt.value || ''} />
                    </div>
                    <p css={tw`text-xs text-neutral-400 mt-4`}>
                        Use DNS only. If your domain is on Cloudflare, turn the proxy off (grey cloud) for this record,
                        otherwise we cannot issue the certificate.
                    </p>
                </Card>
                <Card title={'Details'}>
                    <Detail label={'Target'}>
                        <span css={tw`font-mono`}>{domain.target || '-'}</span>
                    </Detail>
                    <Detail label={'HTTPS'}>
                        {domain.forceHttps ? `Enforced${domain.hsts ? ', HSTS on' : ''}` : 'Optional'}
                    </Detail>
                    <Detail label={'SSL'}>{domain.sslActive ? 'Active' : 'Not issued yet'}</Detail>
                    <Detail label={'Added'}>{domain.createdAt.toLocaleDateString()}</Detail>
                    {domain.sslActive && domain.status === 'active' && (
                        <a
                            href={`${domain.forceHttps ? 'https' : 'http'}://${domain.domain}`}
                            target={'_blank'}
                            rel={'noopener noreferrer'}
                            css={tw`block mt-4 text-sm text-primary-300 hover:text-primary-200 truncate`}
                        >
                            Open {domain.domain} ↗
                        </a>
                    )}
                </Card>
            </div>
        </ServerContentBlock>
    );
};
