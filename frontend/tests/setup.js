import { config } from '@vue/test-utils';
import { i18n } from '@/i18n';

// Every mounted component can translate; tests read the English texts
i18n.global.locale.value = 'en';
config.global.plugins = [i18n];
