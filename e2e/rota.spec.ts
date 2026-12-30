import { type APIRequestContext, devices, expect, type Page, test } from '@playwright/test';

const MAILS = 'http://localhost:8301/api/v1';

interface Mail {
    ID: string;
    Subject: string;
    To: { Address: string }[];
}

/** Waits for the queue to send this many mails with this subject. */
async function mails(request: APIRequestContext, subject: string, atLeast: number): Promise<Mail[]> {
    let found: Mail[] = [];
    await expect
        .poll(
            async () => {
                const all = (await (await request.get(`${MAILS}/messages?limit=200`)).json()) as { messages: Mail[] };
                found = all.messages.filter((mail) => mail.Subject === subject);
                return found.length;
            },
            { timeout: 20_000, message: `mails with the subject "${subject}"` },
        )
        .toBeGreaterThanOrEqual(atLeast);
    return found;
}

async function linkIn(request: APIRequestContext, mail: Mail): Promise<string> {
    const { Text } = (await (await request.get(`${MAILS}/message/${mail.ID}`)).json()) as { Text: string };
    const link = Text.match(/http:\/\/localhost:8300\/asks\/\S+?(?=[)\s]|$)/)?.[0];
    if (!link) throw new Error(`There is no link in this mail:\n${Text}`);
    return link;
}

async function logIn(page: Page, name: string) {
    await page.goto('/login');
    await page.getByLabel('Email').fill(`${name}@example.com`);
    await page.getByLabel('Password').fill('password');
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page.getByRole('button', { name: 'Log out' })).toBeVisible();
}

/** The pictures of the README: PICTURES=1 npm run e2e */
async function picture(page: Page, name: string, height: number) {
    if (!process.env.PICTURES) return;
    const size = page.viewportSize()!;
    await page.setViewportSize({ width: size.width, height });
    await page.mouse.move(0, 0);
    await page.waitForTimeout(800); // the loading bar fades out
    await page.screenshot({ path: `docs/${name}.png` });
    await page.setViewportSize(size);
}

test('a shift changes hands, from the rota to a phone and back', async ({ page, browser, request }) => {
    await logIn(page, 'hana');
    // Two weeks ahead nothing has been asked yet.
    await page.getByRole('link', { name: 'Later' }).click();
    await page.waitForURL(/week=/);
    const first = new URL(page.url()).search;
    await page.getByRole('link', { name: 'Later' }).click();
    await page.waitForURL((url) => url.search !== first && url.search !== '');

    const board = page.getByRole('list', { name: "Everybody's week" });
    const mine = board.getByRole('button', { name: /^Hana Sato,/ }).first();
    const when = ((await mine.getAttribute('aria-label')) ?? '').replace('Hana Sato,', '');
    await mine.click();
    await expect(page.getByText(/\d of 7 colleagues can take it/)).toBeVisible();
    await page.getByPlaceholder('Why, if you want to say it').fill('moving house');
    await page.getByRole('button', { name: 'I cannot come' }).click();
    await expect(page.getByText(/colleagues have been asked\. The shift is yours until somebody says yes\./)).toBeVisible();
    await expect(board.getByRole('button', { name: `Hana Sato,${when}, needs cover` })).toBeVisible();

    // The colleagues read it on their phones, without a login.
    const label = await page.locator('article').filter({ hasText: 'moving house' }).getByRole('heading').innerText();
    const asked = await mails(request, `Can you take ${label}?`, 2);
    const phone = await (await browser.newContext({ ...devices['Pixel 7'], baseURL: 'http://localhost:8300' })).newPage();
    await phone.goto(await linkIn(request, asked[0]!));
    await expect(phone.getByText('Hana Sato cannot come: moving house')).toBeVisible();
    await picture(phone, 'phone', 600);
    const other = await (await browser.newContext({ ...devices['Pixel 7'], baseURL: 'http://localhost:8300' })).newPage();
    await other.goto(await linkIn(request, asked[1]!));

    await phone.getByRole('button', { name: "Yes, I'll take it" }).click();
    await expect(phone.getByRole('heading', { name: /^The shift is yours, / })).toBeVisible();
    // The other one still has the two buttons on the screen, and is late.
    await other.getByRole('button', { name: "Yes, I'll take it" }).click();
    await expect(other.getByText(/said yes first\. Thank you anyway!/)).toBeVisible();

    const covered = await mails(request, `Covered: ${label}`, 2);
    expect(covered.map((mail) => mail.To[0]?.Address).sort()).toEqual(['hana@example.com', 'ruth@example.com']);
    await page.reload();
    await expect(board.getByRole('button', { name: `Hana Sato,${when}` })).toHaveCount(0);
    await expect(board.getByRole('button', { name: new RegExp(`^(?!Hana).*${when}`) }).first()).toBeVisible();
});

test('a manager sees why somebody cannot take a shift, and cannot plan against the rules', async ({ page }) => {
    await logIn(page, 'ruth');
    await page.getByRole('link', { name: 'Later' }).click();
    await page.waitForURL(/week=/);
    // Hana's third shift of the week is on Friday from 14:00.
    await page.getByRole('button', { name: /^Hana Sato,/ }).nth(2).click();
    const row = (name: string) => page.getByRole('list', { name: "Everybody's week" }).getByRole('listitem').filter({ hasText: name });
    await expect(row('Grace Obi')).toContainText('would have no rest in between');
    await expect(row('Leo Martin')).toContainText('would have only 9 hours of rest');
    await expect(row('Tomasz Bak')).toContainText('already works Fri 14:00 to 22:00');
    await expect(row('Omar Said')).toContainText('can take it');
    await picture(page, 'rota', 1240);
    await page.getByRole('button', { name: 'Close' }).click();

    await page.getByRole('button', { name: /^Add a shift for Omar Said on Tue/ }).click();
    await page.getByRole('button', { name: 'Early' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Add the shift' }).click();
    await expect(page.getByRole('alert')).toHaveText(/Omar Said (already works|would have only \d+ hours of rest)/);
});

test('on a phone the week is a list of days', async ({ browser }) => {
    const page = await (await browser.newContext({ ...devices['Pixel 7'], baseURL: 'http://localhost:8300' })).newPage();
    await logIn(page, 'maya');
    await expect(page.getByRole('heading', { name: /^Mon \d+( ?Today)?$/ })).toBeVisible();
    // Nothing sticks out to the side.
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(await page.evaluate(() => window.innerWidth));
});
