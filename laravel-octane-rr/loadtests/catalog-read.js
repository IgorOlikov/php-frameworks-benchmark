import http from 'k6/http';
import { check, fail, sleep } from 'k6';

const baseUrl = __ENV.BASE_URL || 'http://app:9501';

export const options = {
    scenarios: {
        catalog_read: {
            executor: 'ramping-vus',
            stages: [
                { duration: '5s', target: 5 },
                { duration: '10s', target: 20 },
                { duration: '10s', target: 50 },
                { duration: '5s', target: 0 },
            ],
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<500'],
    },
    summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max', 'count'],
};

function createProduct() {
    const sku = `LOADSEED-${Date.now()}`;
    const response = http.post(
        `${baseUrl}/api/v1/products`,
        JSON.stringify({
            sku,
            name: 'Load Seed Product',
            description: 'Seed for k6 read test',
            price_minor: 10000,
            currency: 'RUB',
            active: true,
        }),
        { headers: { 'Content-Type': 'application/json' } }
    );

    if (!check(response, { 'seed product created': (r) => r.status === 201 })) {
        fail(`Unable to create seed product: ${response.status} ${response.body}`);
    }

    return response.json('data.id');
}

export function setup() {
    return { productId: createProduct() };
}

export default function (data) {
    if (__ITER % 4 === 0) {
        const response = http.get(`${baseUrl}/api/v1/products/${data.productId}`, {
            tags: { name: 'products_get' },
        });
        check(response, { 'get product status 200': (r) => r.status === 200 });
    } else {
        const response = http.get(`${baseUrl}/api/v1/products?q=Load&limit=20`, {
            tags: { name: 'products_search' },
        });
        check(response, { 'search status 200': (r) => r.status === 200 });
    }

    sleep(0.1);
}
