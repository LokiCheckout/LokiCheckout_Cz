import {Field} from '@loki-checkout/checkout-objects';
import {expect} from '@loki/test';
import type {Locator, Page} from '@playwright/test';

export const labelText = (text: string): RegExp => {
    const escapedText = text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return new RegExp('^\\s*' + escapedText + '\\s*\\*?\\s*$');
};

export async function skipIfThemeIsMissing(page, test, theme: string) {
    if (theme.startsWith('Magento/')) {
        return;
    }

    const response = await page.request.post(
        '/loki_functional_tests/index/configure?token=' + encodeURIComponent(process.env.TEST_TOKEN || ''),
        {form: {config: JSON.stringify({theme})}}
    );
    const data = await response.json().catch(() => ({}));
    const errors: string[] = data.result?.theme?.errors ?? [];
    test.skip(errors.some(error => error.includes('not found')), 'Theme "' + theme + '" is not installed');
}

export async function waitForLokiAjax(page: Page, action: () => Promise<void>) {
    const ajaxDone = page.evaluate(() => new Promise(resolve => {
        document.addEventListener('loki-components.ajax.done', resolve, {once: true});
        setTimeout(resolve, 10000);
    }));

    await action();
    await ajaxDone;
}

export function getShippingAsBillingCheckbox(page: Page): Locator {
    return page.locator('#loki-checkout-billing-address-shipping-as-billing-field');
}

export async function switchCountry(page: Page, addressType: string, country: string) {
    const countryField = new Field(page, addressType + '.country_id');
    await waitForLokiAjax(page, () => countryField.fill(country));
    await expect(countryField.getLocator()).toHaveValue(country);
}

export async function expectCzechFields(page: Page, addressType: string) {
    await expect(new Field(page, addressType + '.street0').getLabelLocator()).toHaveText(labelText('Street Name'));
    await expect(new Field(page, addressType + '.street1').getLabelLocator()).toHaveText(labelText('Housenumber'));
    await expect(new Field(page, addressType + '.street2').getLabelLocator()).toHaveText(labelText('Addition'));
    await expect(new Field(page, addressType + '.region').getLabelLocator()).toHaveText(labelText('Region'));

    const postcodeField = new Field(page, addressType + '.postcode');
    await expect(postcodeField.getLabelLocator()).toHaveText(labelText('Postcode'));
    await expect(postcodeField.getLocator()).toHaveAttribute('placeholder', '123 45');
}

export async function expectNoCzechFields(page: Page, addressType: string) {
    const labels = {street1: 'Housenumber', street2: 'Addition', region: 'Region'};
    for (const [field, label] of Object.entries(labels)) {
        const labelLocator = new Field(page, addressType + '.' + field).getLabelLocator();
        await expect(labelLocator.filter({hasText: labelText(label)})).toHaveCount(0);
    }
    await expect(new Field(page, addressType + '.postcode').getLocator()).not.toHaveAttribute('placeholder', '123 45');
}
