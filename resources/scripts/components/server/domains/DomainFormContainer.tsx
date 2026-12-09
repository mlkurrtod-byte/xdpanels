import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import isEqual from 'react-fast-compare';
import { useHistory, useParams } from 'react-router-dom';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import PageHeader from '@/components/elements/PageHeader';
import Spinner from '@/components/elements/Spinner';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Button from '@/components/elements/Button';
import Input from '@/components/elements/Input';
import Label from '@/components/elements/Label';
import Select from '@/components/elements/Select';
import { ServerContext } from '@/state/server';
import { useFlashKey } from '@/plugins/useFlash';
import { createDomain, getDomain, ServerDomain, updateDomain } from '@/api/server/xd/domains';
import { Card, Toggle } from '@/components/server/domains/DomainParts';

// XDPANEL: form tambah / ubah custom domain. Domain tidak bisa diganti setelah dibuat (token verifikasinya terikat).

export default () => {
    const params = useParams<{ domain?: string }>();
    const editId = params.domain ? Number(params.domain) : null;
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const allocations = ServerContext.useStoreState((state) => state.server.data!.allocations, isEqual);
    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:domains:form');
    const history = useHistory();

    const primary = allocations.find((a) => a.isDefault) || allocations[0];
    const [existing, setExisting] = useState<ServerDomain | null>(null);
    const [name, setName] = useState('');
    const [allocationId, setAllocationId] = useState<number | null>(primary?.id ?? null);
    const [forceHttps, setForceHttps] = useState(true);
    const [hsts, setHsts] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const base = `/server/${id}/domains`;

    useEffect(() => {
        clearFlashes();
        if (!editId) return;

        getDomain(uuid, editId)
            .then((domain) => {
                setExisting(domain);
                setName(domain.domain);
                setAllocationId(domain.allocationId);
                setForceHttps(domain.forceHttps);
                setHsts(domain.hsts);
            })
            .catch((error) => clearAndAddHttpError(error));
    }, [editId]);

    const onSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        clearFlashes();
        setSubmitting(true);

        const input = { allocationId, forceHttps, hsts: forceHttps && hsts };
        const request = editId ? updateDomain(uuid, editId, input) : createDomain(uuid, { ...input, domain: name });

        request
            .then((domain) => history.push(`${base}/${domain.id}`))
            .catch((error) => {
                clearAndAddHttpError(error);
                setSubmitting(false);
            });
    };

    const title = editId ? 'Edit domain' : 'Add domain';

    return (
        <ServerContentBlock title={title} showFlashKey={'server:domains:form'}>
            <PageHeader
                title={title}
                description={
                    editId
                        ? 'Change where this domain points and how HTTPS is handled.'
                        : 'Connect a domain you own to one of the ports of this server.'
                }
            />
            {editId && !existing ? (
                <Spinner size={'large'} centered />
            ) : (
                <form onSubmit={onSubmit} css={tw`relative max-w-2xl`}>
                    <SpinnerOverlay visible={submitting} />
                    <Card>
                        <div css={tw`space-y-6`}>
                            <div>
                                <Label htmlFor={'domain-name'}>Domain</Label>
                                <Input
                                    id={'domain-name'}
                                    value={name}
                                    onChange={(e) => setName(e.currentTarget.value)}
                                    placeholder={'app.example.com'}
                                    autoComplete={'off'}
                                    autoCapitalize={'none'}
                                    spellCheck={false}
                                    disabled={!!editId}
                                    required
                                />
                                <p css={tw`text-xs text-neutral-400 mt-1.5`}>
                                    {editId
                                        ? 'The domain itself cannot be changed. Delete it and add a new one instead.'
                                        : 'A domain or subdomain you own, without http:// or paths.'}
                                </p>
                            </div>
                            <div>
                                <Label htmlFor={'domain-target'}>Target port</Label>
                                <Select
                                    id={'domain-target'}
                                    value={allocationId ?? ''}
                                    onChange={(e) => setAllocationId(Number(e.currentTarget.value) || null)}
                                >
                                    {allocations.map((a) => (
                                        <option key={a.id} value={a.id}>
                                            {a.alias || a.ip}:{a.port}
                                            {a.isDefault ? ' (primary)' : ''}
                                            {a.notes ? ` - ${a.notes}` : ''}
                                        </option>
                                    ))}
                                </Select>
                                <p css={tw`text-xs text-neutral-400 mt-1.5`}>
                                    Your app must listen on this port (the <code>PORT</code> variable) on 0.0.0.0.
                                </p>
                            </div>
                            <Toggle
                                label={'Force HTTPS'}
                                description={'Redirect every http:// visit to https://.'}
                                checked={forceHttps}
                                onChange={(value) => {
                                    setForceHttps(value);
                                    if (!value) setHsts(false);
                                }}
                            />
                            <Toggle
                                label={'HSTS'}
                                description={
                                    'Tell browsers to always use HTTPS for one year. Requires Force HTTPS. Only turn this on once HTTPS works.'
                                }
                                checked={forceHttps && hsts}
                                disabled={!forceHttps}
                                onChange={setHsts}
                            />
                        </div>
                    </Card>
                    <div css={tw`flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-4`}>
                        <Button
                            type={'button'}
                            isSecondary
                            onClick={() => history.push(editId ? `${base}/${editId}` : base)}
                        >
                            Cancel
                        </Button>
                        <Button type={'submit'} disabled={submitting || (!editId && !name.trim())}>
                            {editId ? 'Save changes' : 'Add domain'}
                        </Button>
                    </div>
                </form>
            )}
        </ServerContentBlock>
    );
};
