import http from '@/api/http';

// XD Panel: paket & masa berlaku untuk server milik user (GET /api/client/xd/subscriptions).

export type SubscriptionStatus = 'active' | 'expiring' | 'expired' | 'suspended' | 'reactivating';

export interface ServerLimits {
    memory: number;
    cpu: number;
    disk: number;
    databases: number | null;
    backups: number | null;
    allocations: number | null;
}

export interface Subscription {
    planName: string;
    price: number;
    priceLabel: string;
    periodLabel: string;
    billingPeriod: string;
    startsAt: Date | null;
    expiresAt: Date | null;
    daysLeft: number | null;
    status: SubscriptionStatus;
    statusLabel: string;
}

export interface OwnedServerPlan {
    server: {
        identifier: string;
        name: string;
        status: string | null;
        limits: ServerLimits;
    };
    subscription: Subscription | null;
}

export interface AccountPlans {
    items: OwnedServerPlan[];
    expiringDays: number;
    plansUrl: string;
}

const toDate = (value: string | null): Date | null => (value ? new Date(value) : null);

export default async (): Promise<AccountPlans> => {
    const { data } = await http.get('/api/client/xd/subscriptions');

    return {
        items: (data.data || []).map(
            (item: any): OwnedServerPlan => ({
                server: item.server,
                subscription: item.subscription
                    ? {
                          planName: item.subscription.plan_name,
                          price: item.subscription.price,
                          priceLabel: item.subscription.price_label,
                          periodLabel: item.subscription.period_label,
                          billingPeriod: item.subscription.billing_period,
                          startsAt: toDate(item.subscription.starts_at),
                          expiresAt: toDate(item.subscription.expires_at),
                          daysLeft: item.subscription.days_left,
                          status: item.subscription.status,
                          statusLabel: item.subscription.status_label,
                      }
                    : null,
            })
        ),
        expiringDays: data.meta?.expiring_days ?? 7,
        plansUrl: data.meta?.plans_url ?? '/plans',
    };
};
