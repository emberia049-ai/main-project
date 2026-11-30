import type { TestInfo } from '@playwright/test';

/** Worker-scoped fixture emails (see CommerceE2eFixtureService). */
export function e2eSellerEmail(workerIndex = 0): string {
    return workerIndex === 0 ? 'e2e-seller@bighouz.test' : `e2e-seller-w${workerIndex}@bighouz.test`;
}

export function e2eCustomerEmail(workerIndex = 0): string {
    return workerIndex === 0 ? 'e2e-customer@bighouz.test' : `e2e-customer-w${workerIndex}@bighouz.test`;
}

function fixtureWorkerCount(): number {
    return Math.max(1, Math.min(8, Number(process.env.COMMERCE_E2E_WORKERS ?? '2')));
}

/** Maps Playwright parallel slot → seeded commerce:e2e-prepare worker (0..N-1). */
export function workerIndexFrom(testInfo: TestInfo): number {
    return testInfo.parallelIndex % fixtureWorkerCount();
}