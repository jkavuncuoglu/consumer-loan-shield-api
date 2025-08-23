// resources/js/directives/antiBot.ts
import type { Directive } from 'vue';

type CaptchaConfig = {
    enabled: boolean;
    provider: string;
    site_key: string;
    v3_min_score: number;
    actions: Record<string, string>;
    honeypot_enabled: boolean;
    honeypot_field: string;
    min_submit_seconds: number;
};

let cachedConfig: CaptchaConfig | null = null;
let fetching: Promise<CaptchaConfig> | null = null;

async function getConfig(): Promise<CaptchaConfig> {
    if (cachedConfig) return cachedConfig;
    if (!fetching) {
        fetching = fetch('/api/security/captcha-config', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(async (r) => {
                if (!r.ok) throw new Error('Failed to load captcha config');
                return (await r.json()) as CaptchaConfig;
            })
            .finally(() => {
                fetching = null;
            });
    }
    cachedConfig = await fetching!;
    return cachedConfig!;
}

function injectHidden(el: HTMLFormElement, name: string, value: string): void {
    let input = el.querySelector<HTMLInputElement>(`input[name="${CSS.escape(name)}"]`);
    if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        el.appendChild(input);
    }
    input.value = value;
}

const antiBot: Directive<HTMLFormElement, void> = {
    async mounted(el) {
        // Only act on forms
        if (!(el instanceof HTMLFormElement)) return;

        try {
            const cfg = await getConfig();

            // Always add timestamp in ms when the form is mounted
            injectHidden(el, 'ts', String(Date.now()));

            // Add honeypot if enabled
            if (cfg.honeypot_enabled && cfg.honeypot_field) {
                // Use type="text" but hidden from view to catch basic bots
                let hp = el.querySelector<HTMLInputElement>(`input[name="${CSS.escape(cfg.honeypot_field)}"]`);
                if (!hp) {
                    hp = document.createElement('input');
                    hp.type = 'text';
                    hp.name = cfg.honeypot_field;
                    hp.autocomplete = 'off';
                    hp.tabIndex = -1;
                    hp.setAttribute('aria-hidden', 'true');
                    // Visually hide, keep in DOM
                    hp.style.position = 'absolute';
                    hp.style.left = '-10000px';
                    hp.style.width = '1px';
                    hp.style.height = '1px';
                    hp.style.opacity = '0';
                    el.appendChild(hp);
                }
                hp.value = '';
            }

            // Also refresh timestamp whenever a user interacts with the form for the first time
            const setTsOnce = () => {
                injectHidden(el, 'ts', String(Date.now()));
                el.removeEventListener('focusin', setTsOnce);
                el.removeEventListener('pointerdown', setTsOnce);
                el.removeEventListener('keydown', setTsOnce);
            };
            el.addEventListener('focusin', setTsOnce, { once: true });
            el.addEventListener('pointerdown', setTsOnce, { once: true });
            el.addEventListener('keydown', setTsOnce, { once: true });
        } catch {
            // If config fails to load, still set a timestamp to avoid false positives
            injectHidden(el, 'ts', String(Date.now()));
        }
    },
};

export default antiBot;
