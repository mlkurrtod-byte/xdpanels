import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import { Link, useHistory } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faChevronRight, faGlobe } from '@fortawesome/free-solid-svg-icons';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import PageHeader from '@/components/elements/PageHeader';
import EmptyState from '@/components/elements/EmptyState';
import Spinner from '@/components/elements/Spinner';
import Button from '@/components/elements/Button';
import Can from '@/components/elements/Can';
import { ServerContext } from '@/state/server';
import { usePermissions } from '@/plugins/usePermissions';
import { useFlashKey } from '@/plugins/useFlash';
import { DomainMeta, getDomains, ServerDomain, setDomainsEnabled } from '@/api/server/xd/domains';
import { Card, StatusBadge, Toggle } from '@/components/server/domains/DomainParts';

// XDPANEL: daftar custom domain server + saklar ON/OFF (default OFF).

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const [canUpdate] = usePermissions(['domain.update']);
    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:domains');
    const history = useHistory();

    const [domains, setDomains] = useState<ServerDomain[] | null>(null);
    const [meta, setMeta] = useState<DomainMeta | null>(null);
    const [saving, setSaving] = useState(false);

    const base = `/server/${id}/domains`;

    useEffect(() => {
        clearFlashes();
        getDomains(uuid)
            .then(({ domains, meta }) => {
                setDomains(domains);
                setMeta(meta);
            })
            .catch((error) => clearAndAddHttpError(error));
    }, [uuid]);

    const onToggle = (enabled: boolean) => {
        clearFlashes();
        setSaving(true);
        setDomainsEnabled(uuid, enabled)
            .then((value) => {
                setMeta((m) => (m ? { ...m, enabled: value } : m));
                setDomains((list) =>
                    (list || []).map((d) => ({
                        ...d,
                        status: !value ? 'disabled' : d.sslActive ? 'active' : d.verified ? 'verified' : 'pending',
                    }))
                );
            })
            .catch((error) => clearAndAddHttpError(error))
            .then(() => setSaving(false));
    };

    const canAdd = !!meta && meta.enabled && meta.used < meta.limit;

    return (
        <ServerContentBlock title={'Domains'} showFlashKey={'server:domains'}>
            <PageHeader
                title={'Domains'}
                description={'Serve this server on your own domain, with free automatic SSL.'}
                meta={meta ? `${meta.used} of ${meta.limit} used` : undefined}
                actions={
                    canAdd && (
                        <Can action={'domain.create'}>
                            <Button css={tw`w-full sm:w-auto`} onClick={() => history.push(`${base}/new`)}>
                                Add Domain
                            </Button>
                        </Can>
                    )
                }
            />
            {!meta || !domains ? (
                <Spinner size={'large'} centered />
            ) : (
                <>
                    <Card className={'mb-5'}>
                        <Toggle
                            label={meta.enabled ? 'Custom domains are on' : 'Custom domains are off'}
                            description={
                                meta.enabled
                                    ? 'Verified domains below are served through our proxy with HTTPS.'
                                    : 'Turn this on to connect your own domain to a port of this server. Nothing is served while it is off.'
                            }
                            checked={meta.enabled}
                            disabled={saving || !canUpdate}
                            onChange={onToggle}
                        />
                    </Card>
                    {domains.length === 0 ? (
                        <EmptyState
                            icon={faGlobe}
                            title={'No domains yet'}
                            description={
                                meta.enabled
                                    ? 'Add a domain, point its DNS to us and we take care of the SSL certificate.'
                                    : 'Turn on custom domains above to add your first domain.'
                            }
                        >
                            {canAdd && (
                                <Can action={'domain.create'}>
                                    <Button onClick={() => history.push(`${base}/new`)}>Add Domain</Button>
                                </Can>
                            )}
                        </EmptyState>
                    ) : (
                        <div css={tw`space-y-2`}>
                            {domains.map((domain) => (
                                <Link
                                    key={domain.id}
                                    to={`${base}/${domain.id}`}
                                    css={tw`flex items-center gap-4 rounded-xl px-4 py-3.5 no-underline transition-colors duration-150`}
                                    className={'group hover:border-primary-500'}
                                    style={{
                                        background: 'var(--xd-card, #151520)',
                                        border: '1px solid var(--xd-border, #292938)',
                                    }}
                                >
                                    <div
                                        css={tw`w-9 h-9 rounded-lg flex-none flex items-center justify-center text-primary-300`}
                                        style={{ background: 'rgba(139, 92, 246, 0.12)' }}
                                    >
                                        <FontAwesomeIcon icon={faGlobe} />
                                    </div>
                                    <div css={tw`min-w-0 flex-1`}>
                                        <p css={tw`text-sm font-medium text-neutral-100 truncate`}>{domain.domain}</p>
                                        <p css={tw`text-xs text-neutral-400 truncate mt-0.5`}>
                                            {domain.target ? `→ ${domain.target}` : 'No target port'}
                                            {domain.forceHttps ? ' · HTTPS' : ''}
                                        </p>
                                    </div>
                                    <StatusBadge status={domain.status} />
                                    <FontAwesomeIcon
                                        icon={faChevronRight}
                                        css={tw`text-neutral-500 text-xs hidden sm:block`}
                                    />
                                </Link>
                            ))}
                        </div>
                    )}
                    {meta.enabled && meta.used >= meta.limit && (
                        <p css={tw`text-xs text-neutral-400 mt-4`}>
                            You have used all domains included in this server. Remove one to add another.
                        </p>
                    )}
                </>
            )}
        </ServerContentBlock>
    );
};
