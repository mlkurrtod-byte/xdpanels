import http from '@/api/http';

// XDPANEL: custom domain per server. Endpoint: /api/client/xd/servers/{server}/domains

export type DomainStatus = 'pending' | 'verified' | 'active' | 'disabled';

export interface DnsRecord {
    name: string;
    value: string | null;
}

export interface ServerDomain {
    id: number;
    domain: string;
    status: DomainStatus;
    allocationId: number | null;
    target: string | null;
    forceHttps: boolean;
    hsts: boolean;
    dns: { a: DnsRecord; cname: DnsRecord; txt: DnsRecord };
    dnsOk: boolean;
    verified: boolean;
    sslActive: boolean;
    lastCheckedAt: Date | null;
    lastError: string | null;
    createdAt: Date;
}

export interface DomainMeta {
    enabled: boolean;
    limit: number;
    used: number;
    proxyIp: string | null;
    proxyHost: string;
}

export interface DomainInput {
    domain?: string;
    allocationId?: number | null;
    forceHttps?: boolean;
    hsts?: boolean;
}

const toDomain = (d: any): ServerDomain => ({
    id: d.id,
    domain: d.domain,
    status: d.status,
    allocationId: d.allocation_id,
    target: d.target,
    forceHttps: d.force_https,
    hsts: d.hsts,
    dns: d.dns,
    dnsOk: d.dns_ok,
    verified: d.verified,
    sslActive: d.ssl_active,
    lastCheckedAt: d.last_checked_at ? new Date(d.last_checked_at) : null,
    lastError: d.last_error,
    createdAt: new Date(d.created_at),
});

const toPayload = (input: DomainInput) => ({
    ...(input.domain !== undefined ? { domain: input.domain } : {}),
    ...(input.allocationId !== undefined ? { allocation_id: input.allocationId } : {}),
    ...(input.forceHttps !== undefined ? { force_https: input.forceHttps } : {}),
    ...(input.hsts !== undefined ? { hsts: input.hsts } : {}),
});

const base = (uuid: string) => `/api/client/xd/servers/${uuid}/domains`;

export const getDomains = async (uuid: string): Promise<{ domains: ServerDomain[]; meta: DomainMeta }> => {
    const { data } = await http.get(base(uuid));

    return {
        domains: (data.data || []).map(toDomain),
        meta: {
            enabled: data.meta.enabled,
            limit: data.meta.limit,
            used: data.meta.used,
            proxyIp: data.meta.proxy_ip,
            proxyHost: data.meta.proxy_host,
        },
    };
};

export const getDomain = async (uuid: string, id: number): Promise<ServerDomain> => {
    const { data } = await http.get(`${base(uuid)}/${id}`);

    return toDomain(data.data);
};

export const setDomainsEnabled = async (uuid: string, enabled: boolean): Promise<boolean> => {
    const { data } = await http.put(`${base(uuid)}/settings`, { enabled });

    return data.enabled;
};

export const createDomain = async (uuid: string, input: DomainInput): Promise<ServerDomain> => {
    const { data } = await http.post(base(uuid), toPayload(input));

    return toDomain(data.data);
};

export const updateDomain = async (uuid: string, id: number, input: DomainInput): Promise<ServerDomain> => {
    const { data } = await http.patch(`${base(uuid)}/${id}`, toPayload(input));

    return toDomain(data.data);
};

export const checkDomain = async (uuid: string, id: number): Promise<ServerDomain> => {
    const { data } = await http.post(`${base(uuid)}/${id}/check`);

    return toDomain(data.data);
};

export const deleteDomain = async (uuid: string, id: number): Promise<void> => {
    await http.delete(`${base(uuid)}/${id}`);
};
