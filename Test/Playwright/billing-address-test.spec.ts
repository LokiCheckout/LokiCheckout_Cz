import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import {billingConfig, THEMES, withTheme} from './config/config';
import {
    expectCzechFields,
    expectNoCzechFields,
    getShippingAsBillingCheckbox,
    skipIfThemeIsMissing,
    switchCountry,
    waitForLokiAjax,
} from './helpers/czech';

for (const theme of THEMES) {
    test.describe(`billing-address (${theme})`, function () {
        test('should apply Czech fields to the billing address only', async function ({page, context}) {
            await skipIfThemeIsMissing(page, test, theme);
            await setupCheckout(page, context, withTheme(billingConfig, theme));
            await switchCountry(page, 'shipping', 'US');

            const checkbox = getShippingAsBillingCheckbox(page);
            await expect(checkbox).toBeChecked();
            await waitForLokiAjax(page, () => checkbox.uncheck());
            await expect(new Field(page, 'billing.country_id').getLocator()).toBeVisible();

            await switchCountry(page, 'billing', 'CZ');
            await expectCzechFields(page, 'billing');
            await expectNoCzechFields(page, 'shipping');

            const postcodeField = new Field(page, 'billing.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('60200');
            await expect(postcodeField.getLocator()).toHaveValue('602 00');
        });
    });
}
