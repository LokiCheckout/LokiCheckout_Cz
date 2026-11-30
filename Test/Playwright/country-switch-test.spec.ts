import {setupCheckout} from '@loki/setup-checkout';
import {test} from '@loki/test';
import czConfig, {THEMES, withTheme} from './config/config';
import {expectCzechFields, expectNoCzechFields, skipIfThemeIsMissing, switchCountry} from './helpers/czech';

for (const theme of THEMES) {
    test.describe(`country-switch (${theme})`, function () {
        test.beforeEach(async function ({page}) {
            await skipIfThemeIsMissing(page, test, theme);
        });

        test('should show Czech labels and placeholders only for Czechia', async function ({page, context}) {
            await setupCheckout(page, context, withTheme(czConfig, theme));

            for (let round = 0; round < 2; round++) {
                await switchCountry(page, 'shipping', 'CZ');
                await expectCzechFields(page, 'shipping');

                await switchCountry(page, 'shipping', 'US');
                await expectNoCzechFields(page, 'shipping');
            }
        });
    });
}
