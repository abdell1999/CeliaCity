// @vitest-environment node
import { expectLocales } from 'locale-flow/check';
import { fileURLToPath } from 'node:url';
import { describe, it } from 'vitest';

const localesDir = fileURLToPath(new URL('.', import.meta.url));

describe('locale catalogs', () => {
    it('keeps ES and EN JSON catalogs in sync with locale-flow/check', async () => {
        await expectLocales({
            dir: localesDir,
            base: 'es',
            vueSyntax: true,
        });
    });
});
