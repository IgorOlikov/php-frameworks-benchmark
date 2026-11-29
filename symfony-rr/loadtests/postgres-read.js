import http from 'k6/http';
import { check } from 'k6';

const baseUrl = __ENV.BASE_URL || 'http://app:9501';
const count = Number(__ENV.PRODUCT_COUNT || 200);

export const options = {
    vus: Number(__ENV.VUS || 100),
    duration: __ENV.DURATION || '30s',
    thresholds: { checks: ['rate==1'], http_req_failed: ['rate==0'] },
    summaryTrendStats: ['avg', 'p(95)', 'p(99)', 'count'],
};

export default function () {
    const n = 1 + ((__VU * 17 + __ITER) % count);
    const id = '00000000-0000-4000-8000-' + String(n).padStart(12, '0');
    const response = http.get(baseUrl + '/api/v1/products/' + id, { tags: { name: 'get_product_by_id' } });
    check(response, { 'returned requested product': r => r.status === 200 && r.json('data.id') === id });
}
