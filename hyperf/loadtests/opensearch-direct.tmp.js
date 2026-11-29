import http from 'k6/http';
import { check, fail } from 'k6';

const baseUrl = __ENV.OPENSEARCH_URL || 'http://opensearch:9200';
const index = encodeURIComponent(__ENV.OPENSEARCH_PRODUCT_INDEX || 'products');
const headers = { headers: { 'Content-Type': 'application/json' } };
const query = JSON.stringify({
    size: 20,
    query: {
        multi_match: {
            query: 'Saturation',
            fields: ['name^3', 'description', 'sku^2'],
            type: 'best_fields',
        },
    },
    sort: [{ created_at: { order: 'desc', unmapped_type: 'date' } }],
});

export const options = {
    scenarios: {
        direct: {
            executor: 'constant-vus',
            vus: Number(__ENV.VUS || 50),
            duration: __ENV.DURATION || '30s',
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
    },
    summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max', 'count'],
};

export function setup() {
    const response = http.put(
        `${baseUrl}/${index}/_doc/LOADSEED-DIRECT?refresh=true`,
        JSON.stringify({
            id: 'eb32fb35-f448-4e6b-91d7-82079dd1eeef',
            sku: 'LOADSEED-DIRECT',
            name: 'Saturation Direct Product',
            description: 'Direct OpenSearch network benchmark',
            price_minor: 10000,
            currency: 'RUB',
            active: true,
            created_at: '2026-11-28T00:00:00+00:00',
            updated_at: '2026-11-28T00:00:00+00:00',
        }),
        headers
    );
    if (!check(response, { 'direct seed indexed': (r) => r.status === 200 || r.status === 201 })) {
        fail(`Unable to index direct seed: ${response.status} ${response.body}`);
    }
}

export default function () {
    const response = http.post(`${baseUrl}/${index}/_search`, query, {
        ...headers,
        tags: { name: 'opensearch_direct' },
    });
    check(response, { 'direct status 200': (r) => r.status === 200 });
}
