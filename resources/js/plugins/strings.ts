import type { App } from 'vue';
import * as strings from '../utils/string';

declare module 'vue' {
    interface ComponentCustomProperties {
        $strings: typeof strings;
        // Backwards-compatible alias so `this.capitalize()` works
        capitalize: typeof strings.capitalize;
    }
}

export default {
    install(app: App) {
        app.config.globalProperties.$strings = strings;

        // Provide direct alias for legacy calls: this.capitalize()
        app.config.globalProperties.capitalize = strings.capitalize;
    },
};
