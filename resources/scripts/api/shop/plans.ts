import http from '@/api/http';

export interface ShopPlan {
    slug: string;
    name: string;
    price: number;
    formatted_price: string;
    period: string;
    featured: boolean;
}

export const getShopPlans = (): Promise<ShopPlan[]> =>
    http.get('/api/client/xd/shop/plans').then((r) => r.data.data);

export const createShopOrder = (planSlug: string, serverName?: string): Promise<{ invoice_url: string }> =>
    http.post(`/api/client/xd/shop/orders/${planSlug}`, { server_name: serverName }).then((r) => r.data);