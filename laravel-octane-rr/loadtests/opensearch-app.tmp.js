import http from 'k6/http';
import { check } from 'k6';

const baseUrl = __ENV.BASE_URL || 'http://app:9501';
const expectedHits = __ENV.EXPECTED_HITS;
// /api/v1/products (OpenSearch SDK) or /api/v1/native/products (native HTTP client)
const searchPath = __ENV.SEARCH_PATH || '/api/v1/products';

export const options = {
    scenarios: {
        app: {
            executor: 'constant-vus',
            vus: Number(__ENV.VUS || 50),
            duration: __ENV.DURATION || '30s',
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        checks: ['rate==1'],
    },
    summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max', 'count'],
};

export default function () {
    const response = http.get(`${baseUrl}${searchPath}?q=Saturation&limit=20`, {
        tags: { name: 'opensearch_app' },
    });
    check(response, { 'search returned expected results': hasExpectedResults });
}

function hasExpectedResults(response) {
    if (response.status !== 200 || expectedHits === undefined) {
        return response.status === 200;
    }
    try {
        const products = response.json('data');
        return Array.isArray(products) && products.length === Number(expectedHits);
    } catch {
        return false;
    }
}
