/**
 * Product details over AJAX: Quick View (eael_product_quickview_popup) and the compare
 * table (eael_product_grid).
 *
 * Both answer with a product's title, price and SKU, so they show a product only when the
 * shop does: published, and not behind a password the visitor has not entered. A variation
 * follows its parent product, and a variation without a parent product is never shown.
 *
 * API-level tests: they post what the Product Grid posts. Products are seeded by
 * utils/seed-woo.php, the compare page by utils/seed.sh.
 */
import { test, expect, APIRequestContext } from "@playwright/test";

const AJAX_URL = "/wp-admin/admin-ajax.php";

// Set by utils/seed-woo.php on the password-protected products.
const EAEL_E2E_PRODUCT_PASSWORD = "eael-e2e-password";

// Widget ID in templates/woo-product-compare.json.
const COMPARE_WIDGET_ID = "ea0e0003";

async function productBySku(request: APIRequestContext, sku: string) {
	const response = await request.get("/wp-json/wc/store/v1/products", { params: { sku } });
	expect(response.ok()).toBeTruthy();
	const products = await response.json();
	expect(products, `product with SKU ${sku} is seeded`).toHaveLength(1);
	return products[0];
}

// For seeded posts the Store API does not list.
async function productIdBySku(request: APIRequestContext, sku: string): Promise<number> {
	const response = await request.get("/wp-json/eael-e2e/v1/product-id", { params: { sku } });
	expect(response.ok()).toBeTruthy();
	const id = (await response.json()).id;
	expect(id, `post with SKU ${sku} is seeded`).toBeGreaterThan(0);
	return id;
}

async function comparePageId(request: APIRequestContext): Promise<number> {
	const response = await request.get("/wp-json/wp/v2/pages", { params: { slug: "woo-product-compare-test" } });
	expect(response.ok()).toBeTruthy();
	const pages = await response.json();
	expect(pages, "compare page is seeded").toHaveLength(1);
	return pages[0].id;
}

async function quickView(request: APIRequestContext, productId: number, pageId: number) {
	const token = await request.post(AJAX_URL, { form: { action: "eael_get_token" } });
	const nonce = (await token.json()).data.nonce;

	const response = await request.post(AJAX_URL, {
		form: {
			action: "eael_product_quickview_popup",
			security: nonce,
			product_id: String(productId),
			page_id: String(pageId),
			widget_id: COMPARE_WIDGET_ID,
		},
	});
	return response.json();
}

async function compareTable(request: APIRequestContext, productId: number, pageId: number): Promise<string> {
	const token = await request.get("/wp-json/eael-e2e/v1/product-compare-nonce");
	const nonce = (await token.json()).nonce;

	const response = await request.post(AJAX_URL, {
		form: {
			action: "eael_product_grid",
			nonce,
			product_id: String(productId),
			page_id: String(pageId),
			widget_id: COMPARE_WIDGET_ID,
		},
	});
	const body = await response.json();
	expect(body.success).toBe(true);
	return body.data.compare_table;
}

// Submits the password form of a protected product, the way a shopper does.
async function enterProductPassword(request: APIRequestContext) {
	await request.post("/wp-login.php?action=postpass", {
		form: { post_password: EAEL_E2E_PRODUCT_PASSWORD },
		maxRedirects: 0,
	});
}

test.describe("Product details AJAX", () => {
	let pageId: number;
	let variationId: number;
	let protectedId: number;
	let protectedVariationId: number;
	let orphanVariationId: number;

	test.beforeEach(async ({ request }) => {
		pageId = await comparePageId(request);
		variationId = (await productBySku(request, "eael-e2e-variable")).variations[0].id;
		protectedId = await productIdBySku(request, "eael-e2e-protected");
		protectedVariationId = await productIdBySku(request, "eael-e2e-protected-variation-small");
		orphanVariationId = await productIdBySku(request, "eael-e2e-variation-without-parent");
	});

	test("Quick View shows a variation of a published product", async ({ request }) => {
		const body = await quickView(request, variationId, pageId);

		expect(body.success).toBe(true);
		expect(body.data).toContain("eael-e2e-variation-small");
	});

	test("Quick View follows the password of the parent product", async ({ request }) => {
		const protectedProduct = await quickView(request, protectedId, pageId);
		expect(protectedProduct.success).toBe(false);

		const variation = await quickView(request, protectedVariationId, pageId);
		expect(variation.success).toBe(false);
		expect(JSON.stringify(variation)).not.toContain("eael-e2e-protected-variation-small");
	});

	test("Quick View shows a protected product once the password was entered", async ({ request }) => {
		await enterProductPassword(request);

		const body = await quickView(request, protectedVariationId, pageId);
		expect(body.success).toBe(true);
		expect(body.data).toContain("eael-e2e-protected-variation-small");
	});

	test("Quick View does not show a variation without a parent product", async ({ request }) => {
		const body = await quickView(request, orphanVariationId, pageId);

		expect(body.success).toBe(false);
		expect(JSON.stringify(body)).not.toContain("eael-e2e-variation-without-parent");
	});

	test("compare table lists a variation of a published product", async ({ request }) => {
		expect(await compareTable(request, variationId, pageId)).toContain("eael-e2e-variation-small");
	});

	test("compare table follows the password of the parent product", async ({ request }) => {
		expect(await compareTable(request, protectedVariationId, pageId)).not.toContain(
			"eael-e2e-protected-variation-small"
		);

		await enterProductPassword(request);
		expect(await compareTable(request, protectedVariationId, pageId)).toContain(
			"eael-e2e-protected-variation-small"
		);
	});

	test("compare table leaves out a variation without a parent product", async ({ request }) => {
		expect(await compareTable(request, orphanVariationId, pageId)).not.toContain(
			"eael-e2e-variation-without-parent"
		);
	});
});
