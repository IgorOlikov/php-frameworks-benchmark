import http from 'k6/http';
import { check, sleep } from 'k6';

const baseUrl = __ENV.BASE_URL || 'http://app:9501';

export const options = {
    scenarios: {
        catalog_write: {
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
        http_req_duration: ['p(95)<2000'],
    },
    summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max', 'count'],
};

export default function () {
    const response = http.post(
        `${baseUrl}/api/v1/products`,
        JSON.stringify({
            sku: `LOAD-${__VU}-${__ITER}-${Date.now()}`,
            name: 'Load Test Product',
            description: 'Created by k6 write test',
            price_minor: 10000,
            currency: 'RUB',
            active: true,
        }),
        {
            headers: { 'Content-Type': 'application/json' },
            tags: { name: 'products_create' },
        }
    );

    check(response, { 'create product status 201': (r) => r.status === 201 });
    sleep(0.1);
}
