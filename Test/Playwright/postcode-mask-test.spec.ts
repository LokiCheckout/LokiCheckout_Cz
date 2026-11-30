import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import czConfig, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing, switchCountry, waitForLokiAjax} from './helpers/czech';

for (const theme of THEMES) {
    test.describe(`postcode-mask (${theme})`, function () {
        test.beforeEach(async function ({page, context}) {
            await skipIfThemeIsMissing(page, test, theme);
            await setupCheckout(page, context, withTheme(czConfig, theme));
            await switchCountry(page, 'shipping', 'CZ');
        });

        test('should format the Czech postcode as 999 99', async function ({page}) {
            const postcodeField = new Field(page, 'shipping.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('12345AB6');
            await expect(postcodeField.getLocator()).toHaveValue('123 45');
        });

        test('should accept a masked Czech postcode without validation errors', async function ({page}) {
            const postcodeField = new Field(page, 'shipping.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('11000');
            await expect(postcodeField.getLocator()).toHaveValue('110 00');

            await waitForLokiAjax(page, () => postcodeField.getLocator().blur());
            await expect(page.getByText(/Postcode ".*" needs to be in the format/)).toHaveCount(0);
            await expect(postcodeField.getLocator()).toHaveValue('110 00');
        });
    });
}
