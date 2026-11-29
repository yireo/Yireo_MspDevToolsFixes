import {test, LUMA_THEME} from './lib/msp-dev-tools';
import {defineMspDevToolsFixesTests} from './lib/msp-dev-tools-tests';

test.describe('MSP DevTools fixes (Luma)', function () {
    defineMspDevToolsFixesTests(LUMA_THEME);
});
