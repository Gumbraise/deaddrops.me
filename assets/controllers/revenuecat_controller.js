import { Controller } from '@hotwired/stimulus';
import { visit } from '@hotwired/turbo';
import { ErrorCode, Purchases } from '@revenuecat/purchases-js';

/*
 * Sells token packs or the subscription with RevenueCat Web Billing.
 *
 * The packages of the RevenueCat offering are shown with the "package" template. Once paid, RevenueCat notifies
 * the API (webhook): the page waits until /api/me shows the tokens or the subscription, then reloads.
 */
export default class extends Controller {
    static targets = ['packages', 'template', 'consent', 'status', 'manage'];
    static values = {
        apiKey: String,
        appUserId: String,
        offering: String,
        meUrl: String,
        // Tokens of each pack, by product ID
        tokens: Object,
    };

    async connect() {
        if (!this.apiKeyValue) {
            this.say('Payments are not available yet.');
            return;
        }

        try {
            this.purchases = Purchases.isConfigured()
                ? Purchases.getSharedInstance()
                : Purchases.configure({ apiKey: this.apiKeyValue, appUserId: this.appUserIdValue });
            if (Purchases.isConfigured() && this.purchases.getAppUserId() !== this.appUserIdValue) {
                await this.purchases.changeUser(this.appUserIdValue);
            }

            const offerings = await this.purchases.getOfferings();
            const offering = offerings.all[this.offeringValue];
            // Cheapest first
            this.render([...(offering?.availablePackages ?? [])].sort((a, b) => a.webBillingProduct.currentPrice.amountMicros - b.webBillingProduct.currentPrice.amountMicros));

            if (this.hasManageTarget) {
                const { managementURL } = await this.purchases.getCustomerInfo();
                if (managementURL) {
                    this.manageTarget.href = managementURL;
                    this.manageTarget.hidden = false;
                }
            }
        } catch (error) {
            console.error(error);
            this.say('Payments are not available right now. Please try again later.');
        }
    }

    render(packages) {
        this.packagesTarget.replaceChildren(
            ...packages.map((rcPackage) => {
                const product = rcPackage.webBillingProduct;
                const button = this.templateTarget.content.firstElementChild.cloneNode(true);
                const tokens = this.tokensValue[product.identifier];
                button.querySelector('[data-label]').textContent = tokens ? `${tokens} tokens` : product.title;
                button.querySelector('[data-price]').textContent = product.currentPrice.formattedPrice;
                button.addEventListener('click', () => this.buy(rcPackage, button));

                return button;
            }),
        );
    }

    async buy(rcPackage, button) {
        if (this.hasConsentTarget && !this.consentTarget.checked) {
            this.say('Tick the box above to go on.');
            this.consentTarget.focus();
            return;
        }

        button.disabled = true;
        try {
            const before = await this.me();
            await this.purchases.purchase({ rcPackage });
            this.say('Payment received, thank you! Updating your account…');
            await this.waitForAccountUpdate(before);
            visit(window.location.href, { action: 'replace' });
        } catch (error) {
            if (error?.errorCode !== ErrorCode.UserCancelledError) {
                console.error(error);
                this.say(error?.message ?? 'The payment failed. Please try again.');
            }
        } finally {
            button.disabled = false;
        }
    }

    /** The webhook of RevenueCat usually arrives within seconds. */
    async waitForAccountUpdate(before) {
        for (let attempt = 0; attempt < 15; attempt++) {
            await new Promise((resolve) => setTimeout(resolve, 2000));
            const now = await this.me();
            if (now && before && (now.tokenBalance !== before.tokenBalance || now.subscribed !== before.subscribed)) {
                return;
            }
        }
    }

    async me() {
        const response = await fetch(this.meUrlValue, { headers: { Accept: 'application/json' } });

        return response.ok ? response.json() : null;
    }

    say(message) {
        this.statusTarget.textContent = message;
        this.statusTarget.hidden = false;
    }
}
