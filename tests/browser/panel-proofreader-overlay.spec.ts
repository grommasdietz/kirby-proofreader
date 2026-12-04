import { expect, test, type Page } from "@playwright/test";

const PANEL_EMAIL =
  process.env.KIRBY_USER_EMAIL ?? "admin@kirby-proofreader.test";
const PANEL_PASSWORD = process.env.KIRBY_USER_PASSWORD ?? "playwright";

async function login(page: Page) {
  await page.goto("/panel/login");
  await page.getByLabel("Email").fill(PANEL_EMAIL);
  await page.getByLabel("Password").fill(PANEL_PASSWORD);
  await page.getByRole("button", { name: "Log in" }).click();
  await expect(page).toHaveURL(/\/panel/);
}

test.describe("Proofreader review dialog", () => {
  test("opens the review dialog from the site view", async ({ page }) => {
    await login(page);
    await page.route("**/kirby-proofreader/site/optimize", async (route) => {
      await route.fulfill({
        status: 200,
        contentType: "application/json",
        body: JSON.stringify({
          status: "ok",
          preview: true,
          rules: ["dashes"],
          availableRules: [{ name: "dashes", label: "Dashes" }],
          suggestions: [
            {
              id: "description:dashes:0",
              field: "description",
              fieldLabel: "Description",
              rule: "dashes",
              pathLabel: "Description",
              previewBefore: "Range 2022 - 2026",
              previewAfter: "Range 2022 – 2026",
            },
          ],
          changedFields: ["description"],
          diffs: {
            description: {
              from: "Range 2022 - 2026",
              to: "Range 2022 – 2026",
            },
          },
        }),
      });
    });
    await page.goto("/panel/site");

    await page.locator('[title="Optimize typography"]').first().click();
    await expect(
      page.getByRole("heading", { name: "Review typography suggestions" }),
    ).toBeVisible();
    await expect(page.locator(".proofreader-review-summary")).toHaveText(
      "1 of 1 suggestion in 1 field.",
    );
    await expect(
      page
        .locator(".proofreader-review-field")
        .filter({ hasText: "Description" }),
    ).toBeVisible();
    await expect(
      page
        .locator('.proofreader-review-preview-row[data-side="after"]')
        .locator('.proofreader-review-hidden-char[title="Six-per-em space"]'),
    ).toHaveCount(2);
  });

  test("opens the page review dialog without post-apply field overlays", async ({
    page,
  }) => {
    await login(page);
    await page.goto("/panel/pages/editorial-review");

    const subtitleInput = page.getByLabel("Subtitle");
    const summaryTextarea = page.getByLabel("Summary");

    await expect(subtitleInput).toBeVisible();
    await expect(summaryTextarea).toBeVisible();

    const proofreader = page
      .locator(".k-view-buttons .k-button-group")
      .getByRole("button", { name: "Optimize typography" });
    const { width, height } = await proofreader.evaluate((button) => {
      const { width, height } = button.getBoundingClientRect();
      return { width, height };
    });
    expect(width).toBe(height);
    await expect(proofreader.locator(".k-button-text")).toHaveCount(0);

    await proofreader.click();
    await expect(
      page.getByRole("heading", { name: "Review typography suggestions" }),
    ).toBeVisible();
    const reviewSummary = page.locator(".proofreader-review-summary");
    await expect(reviewSummary).toContainText(
      /of \d+ suggestions? in \d+ fields?\./,
    );
    await expect(
      page.getByRole("button", { name: "Apply all fixes and save title" }),
    ).toBeVisible();

    const titleGroup = page
      .locator(".proofreader-review-field")
      .filter({ hasText: "Title" })
      .first();
    await expect(titleGroup).toBeVisible();
    await expect(titleGroup.locator("input").first()).toBeChecked();
    await expect(
      titleGroup.getByRole("button", { name: "Apply and save" }),
    ).toBeVisible();
    await expect(titleGroup.getByText("1/1")).toBeVisible();

    const milestonesGroup = page
      .locator(".proofreader-review-field")
      .filter({ hasText: "Milestones" })
      .first();
    await expect(milestonesGroup).toBeVisible();
    await expect(milestonesGroup.locator("input").first()).toBeChecked();
    await expect(milestonesGroup.getByText("Entry 1")).toBeVisible();

    await titleGroup.locator("input").first().uncheck();
    await expect(reviewSummary).toContainText(
      /of \d+ suggestions? in \d+ fields?\./,
    );

    await page.setViewportSize({ width: 390, height: 800 });
    const compactDialogBox = await page.locator(".k-dialog").boundingBox();
    expect(compactDialogBox?.width).toBeGreaterThan(360);
    expect(compactDialogBox?.x).toBeGreaterThanOrEqual(0);
    const compactDialogRight =
      (compactDialogBox?.x ?? 0) + (compactDialogBox?.width ?? 0);
    expect(compactDialogRight).toBeLessThanOrEqual(390);
    await page.setViewportSize({ width: 1280, height: 720 });

    const matchedRule = page
      .locator('.proofreader-rule-toggle[data-has-results="true"]')
      .first();
    await expect(
      matchedRule.locator(".proofreader-rule-toggle-icon"),
    ).toHaveAttribute("data-icon", "check");
    await matchedRule.click();
    await expect(matchedRule.locator("input")).not.toBeChecked();
    await expect(
      matchedRule.locator(".proofreader-rule-toggle-icon"),
    ).toHaveAttribute("data-icon", "check");

    const unicodeRule = page
      .locator(".proofreader-rule-toggle")
      .filter({ hasText: "Unicode" });
    await expect(unicodeRule.locator("input")).toBeDisabled();
    await expect(unicodeRule.locator("input")).not.toBeChecked();
    await expect(
      unicodeRule.locator(".proofreader-rule-toggle-icon"),
    ).toHaveAttribute("data-icon", "cancel");
    await expect(
      unicodeRule.locator(".proofreader-rule-toggle-icon"),
    ).toHaveCSS("opacity", "1");

    await expect(page.locator(".proofreader-input-overlay")).toHaveCount(0);
  });

  test("reviews and applies quotations across markup using passage languages", async ({ page }) => {
    await login(page);
    await page.goto("/panel/pages/editorial-review");
    await page.locator('[title="Optimize typography"]').first().click();

    const body = page.locator(".proofreader-review-field").filter({
      has: page.locator(".proofreader-review-field-title", { hasText: "Body" }),
    });
    await expect(body).toBeVisible();
    await expect(body.locator('[data-side="after"]').first()).toContainText("“An inline quote”");
    await expect(body.locator('[data-side="after"]').first()).toContainText("„Ein Zitat“");

    const applied = page.waitForResponse((response) =>
      response.url().endsWith("/kirby-proofreader/pages/editorial-review/optimize") &&
      response.request().postDataJSON()?.preview === false,
    );
    await body.getByRole("button", { name: "Apply", exact: true }).click();
    const result = await (await applied).json();
    expect(result.changedFields).toEqual(["body"]);
    expect(result.diffs.body.to).toContain("“An <em>inline quote</em>”");
    expect(result.diffs.body.to).toContain('<span lang="de">„Ein Zitat“</span>');
    expect(result.diffs.body.to).toContain('href="https://kirby-proofreader.test"');
    await expect(page.locator(".k-writer .ProseMirror").filter({
      hasText: "“An inline quote”",
    })).toHaveCount(1);
  });

  test("refreshes fields immediately and waits for reload", async ({ page }) => {
    await login(page);
    await page.goto("/panel/pages/editorial-review");
    const result = await page.locator('[title="Optimize typography"]').first().evaluate(async (element) => {
      type Component = {
        $parent?: Component;
        $panel: { view: { reload: () => Promise<unknown> } };
        fetchOptimize: () => Promise<unknown>;
        runOptimize: () => Promise<void>;
        loading: boolean;
        success: boolean;
      };
      const root = element as HTMLElement & { __vue__?: Component };
      let component = root.__vue__;
      while (component && typeof component.runOptimize !== "function") {
        component = component.$parent;
      }
      if (!component) throw new Error("Proofreader button component missing");
      const button = component;
      const originalFetch = button.fetchOptimize;
      const originalReload = button.$panel.view.reload;
      let reloads = 0;
      let finishReload: (() => void) | undefined;
      button.fetchOptimize = async () => ({
        res: { ok: true }, json: { status: "ok" },
      });
      button.$panel.view.reload = () => {
        reloads++;
        return new Promise<void>((resolve) => { finishReload = resolve; });
      };
      try {
        const apply = button.runOptimize();
        await Promise.resolve();
        const pending = {
          reloads, loading: button.loading, success: button.success,
        };
        finishReload?.();
        await apply;
        return {
          pending,
          completed: { loading: button.loading, success: button.success },
        };
      } finally {
        button.fetchOptimize = originalFetch;
        button.$panel.view.reload = originalReload;
      }
    });
    expect(result.pending).toEqual({
      reloads: 1, loading: true, success: false,
    });
    expect(result.completed).toEqual({ loading: false, success: true });
  });

  test("labels optional content rules in the review dialog", async ({ page }) => {
    await login(page);
    const rules = ["abbreviations", "primes", "currencies", "symbols"];
    await page.route("**/kirby-proofreader/site/optimize", async (route) => {
      await route.fulfill({
        status: 200,
        contentType: "application/json",
        body: JSON.stringify({
          status: "ok",
          preview: true,
          availableRules: rules.map((name) => ({
            name, builtin: true, label: null,
          })),
          suggestions: rules.map((rule) => ({
            id: `description:${rule}`,
            field: "description",
            fieldLabel: "Description",
            rule,
            pathLabel: "Description",
            previewBefore: "Before",
            previewAfter: "After",
          })),
        }),
      });
    });
    await page.goto("/panel/site");
    await page.locator('[title="Optimize typography"]').first().click();
    for (const label of ["Abbreviations", "Prime marks", "Currencies", "Symbols"]) {
      await expect(page.locator(".proofreader-rule-toggle", { hasText: label })).toBeVisible();
    }
  });
});
