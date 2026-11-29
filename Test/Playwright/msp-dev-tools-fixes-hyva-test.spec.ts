import {test, HYVA_THEME} from './lib/msp-dev-tools';
import {defineMspDevToolsFixesTests} from './lib/msp-dev-tools-tests';

test.describe('MSP DevTools fixes (Hyva)', function () {
    defineMspDevToolsFixesTests(HYVA_THEME);
});
