import afacadLatinExt from '@fontsource-variable/afacad/files/afacad-latin-ext-wght-normal.woff2?url';
import afacadLatin from '@fontsource-variable/afacad/files/afacad-latin-wght-normal.woff2?url';
import baloo2LatinExt from '@fontsource-variable/baloo-2/files/baloo-2-latin-ext-wght-normal.woff2?url';
import baloo2Latin from '@fontsource-variable/baloo-2/files/baloo-2-latin-wght-normal.woff2?url';
import bitterLatinExt from '@fontsource-variable/bitter/files/bitter-latin-ext-wght-normal.woff2?url';
import bitterLatin from '@fontsource-variable/bitter/files/bitter-latin-wght-normal.woff2?url';
import dosisLatinExt from '@fontsource-variable/dosis/files/dosis-latin-ext-wght-normal.woff2?url';
import dosisLatin from '@fontsource-variable/dosis/files/dosis-latin-wght-normal.woff2?url';
import faustinaLatinExt from '@fontsource-variable/faustina/files/faustina-latin-ext-wght-normal.woff2?url';
import faustinaLatin from '@fontsource-variable/faustina/files/faustina-latin-wght-normal.woff2?url';
import figtreeLatinExt from '@fontsource-variable/figtree/files/figtree-latin-ext-wght-normal.woff2?url';
import figtreeLatin from '@fontsource-variable/figtree/files/figtree-latin-wght-normal.woff2?url';
import interLatinExt from '@fontsource-variable/inter/files/inter-latin-ext-wght-normal.woff2?url';
import interLatin from '@fontsource-variable/inter/files/inter-latin-wght-normal.woff2?url';
import kreonLatinExt from '@fontsource-variable/kreon/files/kreon-latin-ext-wght-normal.woff2?url';
import kreonLatin from '@fontsource-variable/kreon/files/kreon-latin-wght-normal.woff2?url';
import literataLatinExt from '@fontsource-variable/literata/files/literata-latin-ext-wght-normal.woff2?url';
import literataLatin from '@fontsource-variable/literata/files/literata-latin-wght-normal.woff2?url';
import manualeLatinExt from '@fontsource-variable/manuale/files/manuale-latin-ext-wght-normal.woff2?url';
import manualeLatin from '@fontsource-variable/manuale/files/manuale-latin-wght-normal.woff2?url';
import montserratLatinExt from '@fontsource-variable/montserrat/files/montserrat-latin-ext-wght-normal.woff2?url';
import montserratLatin from '@fontsource-variable/montserrat/files/montserrat-latin-wght-normal.woff2?url';
import nunitoLatinExt from '@fontsource-variable/nunito/files/nunito-latin-ext-wght-normal.woff2?url';
import nunitoLatin from '@fontsource-variable/nunito/files/nunito-latin-wght-normal.woff2?url';
import overpassLatinExt from '@fontsource-variable/overpass/files/overpass-latin-ext-wght-normal.woff2?url';
import overpassLatin from '@fontsource-variable/overpass/files/overpass-latin-wght-normal.woff2?url';
import ralewayLatinExt from '@fontsource-variable/raleway/files/raleway-latin-ext-wght-normal.woff2?url';
import ralewayLatin from '@fontsource-variable/raleway/files/raleway-latin-wght-normal.woff2?url';
import recursiveLatinExt from '@fontsource-variable/recursive/files/recursive-latin-ext-wght-normal.woff2?url';
import recursiveLatin from '@fontsource-variable/recursive/files/recursive-latin-wght-normal.woff2?url';
import robotoFlexLatinExt from '@fontsource-variable/roboto-flex/files/roboto-flex-latin-ext-wght-normal.woff2?url';
import robotoFlexLatin from '@fontsource-variable/roboto-flex/files/roboto-flex-latin-wght-normal.woff2?url';
import rokkittLatinExt from '@fontsource-variable/rokkitt/files/rokkitt-latin-ext-wght-normal.woff2?url';
import rokkittLatin from '@fontsource-variable/rokkitt/files/rokkitt-latin-wght-normal.woff2?url';
import sofiaSansLatinExt from '@fontsource-variable/sofia-sans/files/sofia-sans-latin-ext-wght-normal.woff2?url';
import sofiaSansLatin from '@fontsource-variable/sofia-sans/files/sofia-sans-latin-wght-normal.woff2?url';
import sourceSans3LatinExt from '@fontsource-variable/source-sans-3/files/source-sans-3-latin-ext-wght-normal.woff2?url';
import sourceSans3Latin from '@fontsource-variable/source-sans-3/files/source-sans-3-latin-wght-normal.woff2?url';
import vollkornLatinExt from '@fontsource-variable/vollkorn/files/vollkorn-latin-ext-wght-normal.woff2?url';
import vollkornLatin from '@fontsource-variable/vollkorn/files/vollkorn-latin-wght-normal.woff2?url';
import cinzelDecorativeLatin from '@fontsource/cinzel-decorative/files/cinzel-decorative-latin-900-normal.woff2?url';
import cinzelDecorativeLatinExt from '@fontsource/cinzel-decorative/files/cinzel-decorative-latin-ext-900-normal.woff2?url';
import cinzelLatin from '@fontsource/cinzel/files/cinzel-latin-700-normal.woff2?url';
import cinzelLatinExt from '@fontsource/cinzel/files/cinzel-latin-ext-700-normal.woff2?url';

interface FontAssetUrls {
    latin: string;
    latinExt: string;
}

const FONT_ASSETS: Record<string, FontAssetUrls> = {
    'var(--font-afacad)': { latin: afacadLatin, latinExt: afacadLatinExt },
    'var(--font-baloo-2)': { latin: baloo2Latin, latinExt: baloo2LatinExt },
    'var(--font-bitter)': { latin: bitterLatin, latinExt: bitterLatinExt },
    'var(--font-cinzel)': { latin: cinzelLatin, latinExt: cinzelLatinExt },
    'var(--font-cinzel-decorative)': { latin: cinzelDecorativeLatin, latinExt: cinzelDecorativeLatinExt },
    'var(--font-dosis)': { latin: dosisLatin, latinExt: dosisLatinExt },
    'var(--font-faustina)': { latin: faustinaLatin, latinExt: faustinaLatinExt },
    'var(--font-figtree)': { latin: figtreeLatin, latinExt: figtreeLatinExt },
    'var(--font-inter)': { latin: interLatin, latinExt: interLatinExt },
    'var(--font-kreon)': { latin: kreonLatin, latinExt: kreonLatinExt },
    'var(--font-literata)': { latin: literataLatin, latinExt: literataLatinExt },
    'var(--font-manuale)': { latin: manualeLatin, latinExt: manualeLatinExt },
    'var(--font-montserrat)': { latin: montserratLatin, latinExt: montserratLatinExt },
    'var(--font-nunito)': { latin: nunitoLatin, latinExt: nunitoLatinExt },
    'var(--font-overpass)': { latin: overpassLatin, latinExt: overpassLatinExt },
    'var(--font-raleway)': { latin: ralewayLatin, latinExt: ralewayLatinExt },
    'var(--font-recursive)': { latin: recursiveLatin, latinExt: recursiveLatinExt },
    'var(--font-roboto-flex)': { latin: robotoFlexLatin, latinExt: robotoFlexLatinExt },
    'var(--font-rokkitt)': { latin: rokkittLatin, latinExt: rokkittLatinExt },
    'var(--font-sofia-sans)': { latin: sofiaSansLatin, latinExt: sofiaSansLatinExt },
    'var(--font-source-sans-3)': { latin: sourceSans3Latin, latinExt: sourceSans3LatinExt },
    'var(--font-vollkorn)': { latin: vollkornLatin, latinExt: vollkornLatinExt },
};

export const PUBLIC_HOME_CRITICAL_FONT_FAMILIES = [
    'var(--font-cinzel)',
    'var(--font-cinzel-decorative)',
    'var(--font-recursive)',
    'var(--font-overpass)',
    'var(--font-figtree)',
    'var(--font-source-sans-3)',
] as const;

export const PUBLIC_HOME_SLOGAN_FONT_FAMILY = 'var(--font-kreon)';

export const PUBLIC_BLOG_NAV_FONT_FAMILY = 'var(--font-recursive)';

export function getFontPreloadUrls(fontFamilies: readonly string[], locale: string): string[] {
    const subsets = locale === 'pl' ? (['latin', 'latinExt'] as const) : (['latin'] as const);

    return [
        ...new Set(
            fontFamilies.flatMap((fontFamily) => {
                const fontAssets = FONT_ASSETS[fontFamily];

                return fontAssets ? subsets.map((subset) => fontAssets[subset]) : [];
            }),
        ),
    ];
}
